<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticlePostUsage;
use App\Models\Category;
use App\Models\MarketplaceOffer;
use App\Models\PaymentOrder;
use App\Models\PostingPlan;
use App\Models\PostingSubscription;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArticleTikTokSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_without_a_posting_plan_cannot_publish_articles(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->post(route('user.store-article'), [
            'title' => 'Should not publish',
        ])->assertRedirect(route('plans.index'));

        $this->assertDatabaseMissing('articles', ['title' => 'Should not publish']);
    }

    public function test_admin_can_publish_unlimited_articles_under_the_admin_profile(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('user.create-article'))
            ->assertOk()
            ->assertSee('không giới hạn');

        foreach (['Admin post one', 'Admin post two'] as $title) {
            $this->actingAs($admin)->post(route('user.store-article'), [
                'title' => $title,
            ])->assertRedirect(route('profile'));
        }

        $this->assertDatabaseHas('articles', [
            'title' => 'Admin post one',
            'user_id' => $admin->id,
            'approval_status' => 'approved',
            'status' => true,
        ]);
        $this->assertSame(0, ArticlePostUsage::count());
    }

    public function test_pro_articles_publish_immediately_and_share_tracking_usage(): void
    {
        $category = Category::create(['name' => 'Gadgets', 'status' => true]);
        $url = 'https://www.tiktok.com/view/product/1234567890123456789?region=VN';
        $userA = $this->createProUser('a@example.test');
        $userB = $this->createProUser('b@example.test');

        $this->actingAs($userA)->post(route('user.store-article'), [
            'title' => 'Article A',
            'category_ids' => [$category->id],
            'tiktok_product_urls' => $url,
        ])->assertRedirect(route('profile'));

        $this->assertDatabaseHas('articles', [
            'title' => 'Article A',
            'status' => 1,
            'approval_status' => 'approved',
        ]);
        $this->assertSame(1, MarketplaceOffer::firstOrFail()->approved_usage_count);
        $this->assertFalse(MarketplaceOffer::firstOrFail()->tracking_enabled);

        $this->actingAs($userB)->post(route('user.store-article'), [
            'title' => 'Article B',
            'category_ids' => [$category->id],
            'tiktok_product_urls' => $url,
        ])->assertRedirect(route('profile'));

        $this->assertSame(1, Product::count());
        $this->assertSame(1, MarketplaceOffer::where('marketplace', 'tiktok')->count());
        $this->assertDatabaseHas('articles', [
            'title' => 'Article B',
            'status' => 1,
            'approval_status' => 'approved',
        ]);
        $this->assertSame(2, MarketplaceOffer::firstOrFail()->approved_usage_count);
        $this->assertSame('waiting_for_source', MarketplaceOffer::firstOrFail()->tracking_status);

        $admin = User::factory()->create(['role' => 'admin']);
        $articles = Article::orderBy('title')->get();

        $this->actingAs($admin)->post(route('article.reject', $articles[0]))
            ->assertRedirect();
        $this->assertSame(1, MarketplaceOffer::firstOrFail()->fresh()->approved_usage_count);

        $this->actingAs($admin)->post(route('article.reject', $articles[1]))
            ->assertRedirect();
        $this->assertSame(0, MarketplaceOffer::firstOrFail()->fresh()->approved_usage_count);
        $this->assertNull(Product::firstOrFail()->price);
    }

    public function test_article_detail_shows_attached_product_advantages_and_disadvantages(): void
    {
        $category = Category::create(['name' => 'Danh mục kiểm thử']);
        $product = Product::create([
            'name' => 'Sản phẩm có ưu nhược điểm',
            'description' => 'Mô tả sản phẩm',
            'advantages' => 'Ưu điểm riêng của sản phẩm',
            'disadvantages' => 'Nhược điểm riêng của sản phẩm',
            'category_id' => $category->id,
            'status' => true,
            'approval_status' => 'approved',
        ]);
        $article = Article::create([
            'title' => 'Bài viết có sản phẩm',
            'status' => true,
            'approval_status' => 'approved',
        ]);
        $article->products()->attach($product->id);

        $this->get(route('article.show', $article))
            ->assertOk()
            ->assertSee('Sản phẩm có ưu nhược điểm')
            ->assertSee('Ưu điểm riêng của sản phẩm')
            ->assertSee('Nhược điểm riêng của sản phẩm')
            ->assertDontSee('All-over sequin embellishment');
    }

    public function test_pro_user_cannot_publish_after_using_all_ninety_posts(): void
    {
        $user = $this->createProUser('quota@example.test');
        $subscription = $user->postingSubscriptions()->firstOrFail();
        foreach (range(1, 90) as $number) {
            ArticlePostUsage::create([
                'posting_subscription_id' => $subscription->id,
                'user_id' => $user->id,
                'article_title' => 'Used post '.$number,
                'used_at' => now(),
            ]);
        }

        $this->actingAs($user)->post(route('user.store-article'), [
            'title' => 'Over quota post',
        ])->assertRedirect(route('plans.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('articles', ['title' => 'Over quota post']);
    }

    private function createProUser(string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
        $plan = PostingPlan::where('code', 'pro')->firstOrFail();
        $order = PaymentOrder::create([
            'user_id' => $user->id,
            'posting_plan_id' => $plan->id,
            'plan_code' => $plan->code,
            'plan_name' => $plan->name,
            'amount_vnd' => $plan->price_vnd,
            'duration_unit' => $plan->duration_unit,
            'duration_value' => $plan->duration_value,
            'post_limit' => $plan->post_limit,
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
            'plan_code' => $plan->code,
            'plan_name' => $plan->name,
            'price_paid_vnd' => $plan->price_vnd,
            'duration_unit' => $plan->duration_unit,
            'duration_value' => $plan->duration_value,
            'post_limit' => $plan->post_limit,
            'status' => 'active',
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addDays(30),
        ]);

        return $user;
    }
}
