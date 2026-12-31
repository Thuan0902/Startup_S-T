<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\PostingPlan;
use App\Models\PostingSubscription;
use App\Models\PaymentOrder;
use App\Models\MarketplaceOffer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_pro_user_product_submission_is_published_without_admin_review(): void
    {
        $user = User::factory()->create();
        $this->createActiveSubscription($user, 'pro');
        $category = Category::create(['name' => 'Danh mục sản phẩm']);

        $this->actingAs($user)
            ->post(route('user.store-product'), [
                'name' => 'Sản phẩm đăng trực tiếp',
                'category_id' => $category->id,
                'shopee_link' => 'https://shopee.vn/product/123/456',
                'shopee_price' => 125000,
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHas('success', 'Sản phẩm đã được đăng công khai.');

        $this->assertDatabaseHas('products', [
            'name' => 'Sản phẩm đăng trực tiếp',
            'user_id' => $user->id,
            'status' => true,
            'approval_status' => 'approved',
        ]);
    }

    public function test_plus_user_can_create_product_and_article(): void
    {
        $user = User::factory()->create();
        $this->createActiveSubscription($user, 'plus');
        $category = Category::create(['name' => 'Danh mục Plus']);

        $this->actingAs($user)
            ->get(route('user.create-product'))
            ->assertOk();

        $this->actingAs($user)
            ->post(route('user.store-product'), [
                'name' => 'Sản phẩm Plus',
                'category_id' => $category->id,
                'shopee_link' => 'https://shopee.vn/product/plus',
                'shopee_price' => 100000,
            ])
            ->assertRedirect(route('profile'));

        $this->actingAs($user)
            ->post(route('user.store-article'), ['title' => 'Bài viết Plus'])
            ->assertRedirect(route('profile'));

        $this->assertDatabaseHas('products', [
            'name' => 'Sản phẩm Plus',
            'user_id' => $user->id,
            'approval_status' => 'approved',
        ]);
        $this->assertDatabaseHas('articles', [
            'title' => 'Bài viết Plus',
            'user_id' => $user->id,
            'approval_status' => 'approved',
        ]);
    }

    public function test_content_creator_with_vip_can_create_product_and_article_without_subscription(): void
    {
        $user = User::factory()->create([
            'role' => 'content_creator',
            'is_vip' => true,
            'vip_expires_at' => now()->addMonth(),
        ]);
        $category = Category::create(['name' => 'Danh mục sáng tạo']);

        $this->actingAs($user)
            ->get(route('user.create-product'))
            ->assertOk();

        $this->actingAs($user)
            ->post(route('user.store-product'), [
                'name' => 'Sản phẩm sáng tạo',
                'category_id' => $category->id,
                'shopee_link' => 'https://shopee.vn/product/creator',
                'shopee_price' => 150000,
            ])
            ->assertRedirect(route('profile'));

        $this->actingAs($user)
            ->post(route('user.store-article'), ['title' => 'Bài viết sáng tạo'])
            ->assertRedirect(route('profile'));

        $this->assertDatabaseHas('products', [
            'name' => 'Sản phẩm sáng tạo',
            'user_id' => $user->id,
            'approval_status' => 'approved',
        ]);
        $this->assertDatabaseHas('articles', [
            'title' => 'Bài viết sáng tạo',
            'user_id' => $user->id,
            'approval_status' => 'approved',
        ]);
    }

    public function test_owner_editing_a_pending_product_publishes_it_immediately(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['name' => 'Danh mục sản phẩm']);
        $product = Product::create([
            'name' => 'Sản phẩm đang chờ cũ',
            'category_id' => $category->id,
            'user_id' => $user->id,
            'status' => false,
            'approval_status' => 'pending',
        ]);

        $this->actingAs($user)
            ->put(route('user.products.update', $product), [
                'name' => 'Sản phẩm đã chỉnh sửa',
                'category_id' => $category->id,
            ])
            ->assertRedirect(route('profile'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Sản phẩm đã chỉnh sửa',
            'status' => true,
            'approval_status' => 'approved',
        ]);
    }

    public function test_owner_can_edit_product_price_and_marketplace_link(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['name' => 'Danh mục sản phẩm']);
        $product = Product::create([
            'name' => 'Sản phẩm có giá',
            'category_id' => $category->id,
            'user_id' => $user->id,
            'status' => true,
            'approval_status' => 'approved',
            'price' => 200000,
        ]);
        MarketplaceOffer::create([
            'product_id' => $product->id,
            'marketplace' => 'shopee',
            'external_product_id' => hash('sha256', 'https://shopee.vn/old'),
            'product_url' => 'https://shopee.vn/old',
            'affiliate_url' => 'https://shopee.vn/old',
            'price' => 200000,
            'currency' => 'VND',
        ]);

        $this->actingAs($user)
            ->put(route('user.products.update', $product), [
                'name' => 'Sản phẩm có giá',
                'category_id' => $category->id,
                'shopee_link' => 'https://shopee.vn/new',
                'shopee_price' => 175000,
            ])
            ->assertRedirect(route('profile'));

        $this->assertDatabaseHas('marketplace_offers', [
            'product_id' => $product->id,
            'marketplace' => 'shopee',
            'external_product_id' => hash('sha256', 'https://shopee.vn/new'),
            'affiliate_url' => 'https://shopee.vn/new',
            'price' => 175000,
        ]);
        $this->assertDatabaseMissing('marketplace_offers', [
            'product_id' => $product->id,
            'external_product_id' => hash('sha256', 'https://shopee.vn/old'),
        ]);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'price' => 175000,
        ]);
    }

    public function test_product_card_shows_fallback_marketplace_and_price_without_offer_rows(): void
    {
        $category = Category::create(['name' => 'Danh mục sản phẩm']);
        $product = Product::create([
            'name' => 'Sản phẩm không có offer',
            'description' => 'Sản phẩm kiểm thử fallback',
            'category_id' => $category->id,
            'status' => true,
            'approval_status' => 'approved',
            'price' => 225000,
            'affiliate_link' => 'https://shopee.vn/product/fallback',
        ]);

        $this->get(route('team'))
            ->assertOk()
            ->assertSee('Sản phẩm không có offer')
            ->assertSee('Giá tốt nhất')
            ->assertSee('Shopee')
            ->assertSee('225.000đ', false)
            ->assertSee('Shopee · 225.000đ', false);
    }

    public function test_store_product_extracts_tiktok_external_product_id(): void
    {
        $user = User::factory()->create();
        $this->createActiveSubscription($user, 'pro');
        $category = Category::create(['name' => 'Danh mục TikTok']);

        $this->actingAs($user)
            ->post(route('user.store-product'), [
                'name' => 'Sản phẩm TikTok mới',
                'category_id' => $category->id,
                'tiktok_link' => 'https://shop.tiktok.com/view/product/1729512345678901234?region=VN',
                'tiktok_price' => 199000,
            ])
            ->assertRedirect(route('profile'));

        $product = Product::where('name', 'Sản phẩm TikTok mới')->firstOrFail();

        $this->assertDatabaseHas('marketplace_offers', [
            'product_id' => $product->id,
            'marketplace' => 'tiktok',
            'external_product_id' => '1729512345678901234',
            'price' => 199000,
        ]);
    }

    public function test_store_product_rejects_invalid_or_duplicate_tiktok_link(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $this->createActiveSubscription($owner, 'pro');
        $category = Category::create(['name' => 'Danh mục TikTok']);

        $existingProduct = Product::create([
            'name' => 'Sản phẩm đã tồn tại',
            'category_id' => $category->id,
            'status' => true,
            'approval_status' => 'approved',
            'user_id' => $otherUser->id,
        ]);
        $existingOffer = MarketplaceOffer::create([
            'product_id' => $existingProduct->id,
            'marketplace' => 'tiktok',
            'external_product_id' => '1729888888888888888',
            'product_url' => 'https://shop.tiktok.com/view/product/1729888888888888888',
            'affiliate_url' => 'https://shop.tiktok.com/view/product/1729888888888888888',
            'price' => 250000,
            'currency' => 'VND',
        ]);

        $this->actingAs($owner)
            ->from(route('user.create-product'))
            ->post(route('user.store-product'), [
                'name' => 'Link rút gọn không hợp lệ',
                'category_id' => $category->id,
                'tiktok_link' => 'https://vt.tiktok.com/ZS999999/',
                'tiktok_price' => 100000,
            ])
            ->assertRedirect(route('user.create-product'))
            ->assertSessionHasErrors('tiktok_link');

        $this->assertDatabaseMissing('products', ['name' => 'Link rút gọn không hợp lệ']);

        $this->actingAs($owner)
            ->from(route('user.create-product'))
            ->post(route('user.store-product'), [
                'name' => 'Sản phẩm trùng TikTok ID',
                'category_id' => $category->id,
                'tiktok_link' => 'https://www.tiktok.com/view/product/1729888888888888888',
                'tiktok_price' => 150000,
            ])
            ->assertRedirect(route('user.create-product'))
            ->assertSessionHasErrors('tiktok_link');

        $this->assertDatabaseMissing('products', ['name' => 'Sản phẩm trùng TikTok ID']);
        $this->assertDatabaseHas('marketplace_offers', [
            'id' => $existingOffer->id,
            'product_id' => $existingProduct->id,
        ]);
    }

    private function createActiveSubscription(User $user, string $code): void
    {
        $plan = PostingPlan::where('code', $code)->firstOrFail();
        $order = PaymentOrder::create([
            'user_id' => $user->id,
            'posting_plan_id' => $plan->id,
            'plan_code' => $code,
            'plan_name' => $plan->name,
            'amount_vnd' => $plan->price_vnd,
            'duration_unit' => $plan->duration_unit,
            'duration_value' => $plan->duration_value,
            'post_limit' => $code === 'plus' ? null : $plan->post_limit,
            'currency' => 'VND',
            'provider' => 'vietqr_manual',
            'order_id' => (string) \Illuminate\Support\Str::uuid(),
            'request_id' => (string) \Illuminate\Support\Str::uuid(),
            'status' => 'paid',
            'paid_at' => now(),
        ]);
        PostingSubscription::create([
            'user_id' => $user->id,
            'posting_plan_id' => $plan->id,
            'payment_order_id' => $order->id,
            'plan_code' => $code,
            'plan_name' => $plan->name,
            'price_paid_vnd' => $plan->price_vnd,
            'duration_unit' => $plan->duration_unit,
            'duration_value' => $plan->duration_value,
            'post_limit' => $code === 'plus' ? null : $plan->post_limit,
            'status' => 'active',
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addMonth(),
        ]);
    }
}
