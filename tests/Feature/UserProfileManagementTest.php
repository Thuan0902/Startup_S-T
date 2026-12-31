<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\MarketplaceOffer;
use App\Models\MarketplaceReview;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserProfileManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_profile_name_bio_and_avatar(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Tác giả mới',
                'bio' => 'Giới thiệu về tác giả',
                'avatar' => UploadedFile::fake()->createWithContent(
                    'avatar.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jXssAAAAASUVORK5CYII=')
                ),
            ])
            ->assertRedirect(route('profile'));

        $user->refresh();
        $this->assertSame('Tác giả mới', $user->name);
        $this->assertSame('Giới thiệu về tác giả', $user->bio);
        $this->assertStringStartsWith('avatars/', $user->avatar);
        Storage::disk('public')->assertExists($user->avatar);
    }

    public function test_article_byline_uses_the_actual_authors_name_and_avatar(): void
    {
        $author = User::factory()->create([
            'name' => 'Tác giả thật',
            'avatar' => 'avatars/tac-gia.jpg',
        ]);
        $article = Article::create([
            'title' => 'Bài viết có tác giả',
            'status' => true,
            'approval_status' => 'approved',
            'user_id' => $author->id,
        ]);

        $this->get(route('article.show', $article))
            ->assertOk()
            ->assertSee('Tác giả thật')
            ->assertSee(asset('storage/avatars/tac-gia.jpg'), false)
            ->assertDontSee('Sophia Filly');
    }

    public function test_blog_showcase_does_not_repeat_the_article_author(): void
    {
        $author = User::factory()->create(['name' => 'Tác giả ở trang chi tiết']);
        Article::create([
            'title' => 'Bài viết trưng bày',
            'status' => true,
            'approval_status' => 'approved',
            'user_id' => $author->id,
        ]);

        $this->get(route('blog'))
            ->assertOk()
            ->assertSee('Bài viết trưng bày')
            ->assertDontSee('Tác giả ở trang chi tiết');
    }

    public function test_own_profile_lists_pending_content_but_hides_other_users_private_content(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $category = Category::create(['name' => 'Danh mục kiểm thử']);

        Article::create([
            'title' => 'Bài viết đang chờ của tôi',
            'status' => false,
            'approval_status' => 'pending',
            'user_id' => $owner->id,
        ]);
        Article::create([
            'title' => 'Bài viết riêng của người khác',
            'status' => false,
            'approval_status' => 'pending',
            'user_id' => $otherUser->id,
        ]);
        Product::create([
            'name' => 'Sản phẩm đang chờ của tôi',
            'category_id' => $category->id,
            'status' => false,
            'approval_status' => 'pending',
            'user_id' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->get(route('profile'))
            ->assertOk()
            ->assertSee('Bài viết đang chờ của tôi')
            ->assertSee('Sản phẩm đang chờ của tôi')
            ->assertDontSee('Bài viết riêng của người khác');

        $this->actingAs($otherUser)
            ->get(route('profile', $owner))
            ->assertOk()
            ->assertDontSee('Bài viết đang chờ của tôi')
            ->assertDontSee('Sản phẩm đang chờ của tôi');
    }

    public function test_users_can_only_edit_and_delete_their_own_content(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $category = Category::create(['name' => 'Danh mục kiểm thử']);
        $product = Product::create([
            'name' => 'Sản phẩm của tác giả',
            'category_id' => $category->id,
            'status' => true,
            'approval_status' => 'approved',
            'user_id' => $owner->id,
        ]);

        $this->actingAs($otherUser)
            ->put(route('user.products.update', $product), [
                'name' => 'Sản phẩm bị sửa trái phép',
                'category_id' => $category->id,
            ])
            ->assertNotFound();

        $this->actingAs($owner)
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

        $this->actingAs($otherUser)
            ->delete(route('user.products.delete', $product))
            ->assertNotFound();

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_users_can_edit_and_delete_only_their_own_articles(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $article = Article::create([
            'title' => 'Bài viết ban đầu',
            'status' => true,
            'approval_status' => 'approved',
            'user_id' => $owner->id,
        ]);

        $this->actingAs($otherUser)
            ->get(route('user.articles.edit', $article))
            ->assertNotFound();

        $this->actingAs($owner)
            ->put(route('user.articles.update', $article), [
                'title' => 'Bài viết đã sửa',
                'description' => 'Nội dung mới',
            ])
            ->assertRedirect(route('profile'));

        $this->assertDatabaseHas('articles', [
            'id' => $article->id,
            'title' => 'Bài viết đã sửa',
            'approval_status' => 'approved',
        ]);

        $this->actingAs($otherUser)
            ->delete(route('user.articles.delete', $article))
            ->assertNotFound();

        $this->actingAs($owner)
            ->delete(route('user.articles.delete', $article))
            ->assertRedirect(route('profile'));

        $this->assertDatabaseMissing('articles', ['id' => $article->id]);
    }

    public function test_update_product_preserves_tiktok_external_id_title_and_reviews(): void
    {
        $owner = User::factory()->create();
        $category = Category::create(['name' => 'Danh mục TikTok']);
        $product = Product::create([
            'name' => 'Sản phẩm TikTok',
            'category_id' => $category->id,
            'status' => true,
            'approval_status' => 'approved',
            'user_id' => $owner->id,
        ]);

        $offer = MarketplaceOffer::create([
            'product_id' => $product->id,
            'marketplace' => 'tiktok',
            'external_product_id' => '1729512345678901234',
            'title' => 'Tên offer đồng bộ',
            'product_url' => 'https://shop.tiktok.com/view/product/1729512345678901234',
            'affiliate_url' => 'https://shop.tiktok.com/view/product/1729512345678901234',
            'price' => 150000,
            'currency' => 'VND',
            'tracking_enabled' => true,
            'tracking_status' => 'active',
        ]);

        $review = MarketplaceReview::create([
            'marketplace_offer_id' => $offer->id,
            'external_review_id' => 'rev-001',
            'author_name' => 'Khách hàng',
            'rating' => 5,
            'content' => 'Dùng rất tốt',
            'synced_at' => now(),
        ]);

        $this->actingAs($owner)
            ->put(route('user.products.update', $product), [
                'name' => 'Sản phẩm TikTok cập nhật',
                'category_id' => $category->id,
                'tiktok_link' => 'https://www.tiktok.com/view/product/1729512345678901234?region=VN',
                'tiktok_price' => 129000,
            ])
            ->assertRedirect(route('profile'));

        $this->assertDatabaseHas('marketplace_offers', [
            'id' => $offer->id,
            'product_id' => $product->id,
            'marketplace' => 'tiktok',
            'external_product_id' => '1729512345678901234',
            'title' => 'Tên offer đồng bộ',
            'price' => 129000,
            'tracking_enabled' => true,
            'tracking_status' => 'active',
        ]);
        $this->assertDatabaseHas('marketplace_reviews', [
            'id' => $review->id,
            'marketplace_offer_id' => $offer->id,
        ]);
        $this->assertSame(129000.0, (float) $product->fresh()->price);
    }

    public function test_update_product_rejects_invalid_tiktok_link_without_deleting_existing_offers_or_reviews(): void
    {
        $owner = User::factory()->create();
        $category = Category::create(['name' => 'Danh mục TikTok']);
        $product = Product::create([
            'name' => 'Sản phẩm TikTok',
            'category_id' => $category->id,
            'status' => true,
            'approval_status' => 'approved',
            'user_id' => $owner->id,
        ]);

        $offer = MarketplaceOffer::create([
            'product_id' => $product->id,
            'marketplace' => 'tiktok',
            'external_product_id' => '1729512345678901234',
            'product_url' => 'https://shop.tiktok.com/view/product/1729512345678901234',
            'affiliate_url' => 'https://shop.tiktok.com/view/product/1729512345678901234',
            'price' => 150000,
            'currency' => 'VND',
        ]);

        $review = MarketplaceReview::create([
            'marketplace_offer_id' => $offer->id,
            'external_review_id' => 'rev-002',
            'rating' => 4,
            'content' => 'Ổn áp',
            'synced_at' => now(),
        ]);

        $this->actingAs($owner)
            ->from(route('user.products.edit', $product))
            ->put(route('user.products.update', $product), [
                'name' => 'Tên không được lưu',
                'category_id' => $category->id,
                'tiktok_link' => 'https://vt.tiktok.com/ZS123456/',
                'tiktok_price' => 100000,
            ])
            ->assertRedirect(route('user.products.edit', $product))
            ->assertSessionHasErrors('tiktok_link');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Sản phẩm TikTok',
        ]);
        $this->assertDatabaseHas('marketplace_offers', [
            'id' => $offer->id,
            'external_product_id' => '1729512345678901234',
        ]);
        $this->assertDatabaseHas('marketplace_reviews', [
            'id' => $review->id,
            'marketplace_offer_id' => $offer->id,
        ]);
    }

    public function test_update_product_rejects_tiktok_link_belonging_to_another_product(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $category = Category::create(['name' => 'Danh mục TikTok']);

        $otherProduct = Product::create([
            'name' => 'Sản phẩm khác',
            'category_id' => $category->id,
            'status' => true,
            'approval_status' => 'approved',
            'user_id' => $otherUser->id,
        ]);
        $otherOffer = MarketplaceOffer::create([
            'product_id' => $otherProduct->id,
            'marketplace' => 'tiktok',
            'external_product_id' => '1729999999999999999',
            'product_url' => 'https://shop.tiktok.com/view/product/1729999999999999999',
            'affiliate_url' => 'https://shop.tiktok.com/view/product/1729999999999999999',
            'price' => 200000,
            'currency' => 'VND',
        ]);

        $product = Product::create([
            'name' => 'Sản phẩm của tôi',
            'category_id' => $category->id,
            'status' => true,
            'approval_status' => 'approved',
            'user_id' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->from(route('user.products.edit', $product))
            ->put(route('user.products.update', $product), [
                'name' => 'Cố tình gắn link trùng',
                'category_id' => $category->id,
                'tiktok_link' => 'https://shop.tiktok.com/view/product/1729999999999999999',
                'tiktok_price' => 99000,
            ])
            ->assertRedirect(route('user.products.edit', $product))
            ->assertSessionHasErrors('tiktok_link');

        $this->assertDatabaseHas('marketplace_offers', [
            'id' => $otherOffer->id,
            'product_id' => $otherProduct->id,
        ]);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Sản phẩm của tôi',
        ]);
    }
}
