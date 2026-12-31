<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\Mongo\MongoComment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_loads_recent_comments_from_mongo_comment(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $author = User::factory()->create(['name' => 'Nguyễn Văn Bình', 'email' => 'binh@example.com']);
        $article = Article::create([
            'title' => 'Bài viết kiểm thử MongoDB',
            'status' => true,
            'approval_status' => 'approved',
            'user_id' => $author->id,
        ]);

        $mongoComments = Mockery::mock(MongoComment::class);
        $mongoComments->shouldReceive('page')
            ->once()
            ->with([], 1, 10)
            ->andReturn([
                'items' => [
                    [
                        '_id' => '507f1f77bcf86cd799439011',
                        'post_id' => $article->id,
                        'user_id' => $author->id,
                        'content' => 'Bình luận mới từ MongoDB',
                        'created_at' => new \DateTimeImmutable('2026-12-31 10:00:00'),
                    ],
                ],
                'total' => 1,
                'page' => 1,
                'per_page' => 10,
            ]);
        $this->app->instance(MongoComment::class, $mongoComments);

        $this->actingAs($admin)
            ->get(route('admin'))
            ->assertOk()
            ->assertSee('Nguyễn Văn Bình')
            ->assertSee('Bình luận mới từ MongoDB')
            ->assertSee('Bài viết kiểm thử MongoDB')
            ->assertSee('MongoDB');
    }

    public function test_admin_dashboard_handles_mongodb_failure_gracefully(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $mongoComments = Mockery::mock(MongoComment::class);
        $mongoComments->shouldReceive('page')
            ->once()
            ->andThrow(new \RuntimeException('MongoDB connection refused'));
        $this->app->instance(MongoComment::class, $mongoComments);

        $this->actingAs($admin)
            ->get(route('admin'))
            ->assertOk()
            ->assertSee('Không thể kết nối MongoDB để tải bình luận.');
    }

    public function test_reject_product_sets_approval_status_rejected_and_status_zero(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Danh mục kiểm thử']);
        $product = Product::create([
            'name' => 'Sản phẩm cần từ chối',
            'category_id' => $category->id,
            'status' => true,
            'approval_status' => 'approved',
            'user_id' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->post(route('products.reject', $product))
            ->assertRedirect();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'approval_status' => 'rejected',
            'status' => 0,
        ]);
    }
}
