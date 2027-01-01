<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\Mongo\MongoComment;
use App\Models\Mongo\Review;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class MongoCommentsAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_comments_page_combines_article_comments_and_product_reviews_by_date(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $author = User::factory()->create(['name' => 'Người bình luận']);
        $category = Category::create(['name' => 'Danh mục']);
        $article = Article::create([
            'title' => 'Bài viết nguồn bình luận',
            'status' => true,
            'approval_status' => 'approved',
        ]);
        $product = Product::create([
            'name' => 'Sản phẩm nguồn đánh giá',
            'category_id' => $category->id,
            'status' => true,
            'approval_status' => 'approved',
        ]);

        $comments = Mockery::mock(MongoComment::class);
        $comments->shouldReceive('all')
            ->once()
            ->withNoArgs()
            ->andReturn([[
                '_id' => '507f1f77bcf86cd799439011',
                'post_id' => $article->id,
                'user_id' => $author->id,
                'content' => 'Bình luận bài viết',
                'created_at' => new \DateTimeImmutable('2027-01-01 10:00:00'),
            ]]);
        $this->app->instance(MongoComment::class, $comments);

        $reviews = Mockery::mock(Review::class);
        $reviews->shouldReceive('all')
            ->once()
            ->withNoArgs()
            ->andReturn([[
                '_id' => '507f1f77bcf86cd799439012',
                'product_id' => $product->id,
                'user_id' => $author->id,
                'rating' => 5,
                'content' => 'Đánh giá sản phẩm',
                'created_at' => new \DateTimeImmutable('2027-01-01 11:00:00'),
            ]]);
        $this->app->instance(Review::class, $reviews);

        $this->actingAs($admin)
            ->get(route('admin.mongodb.comments'))
            ->assertOk()
            ->assertSee('Tổng cộng 2')
            ->assertSee('01/01/2027')
            ->assertSee('Bài viết')
            ->assertSee('Bài viết nguồn bình luận')
            ->assertSee('Sản phẩm')
            ->assertSee('Sản phẩm nguồn đánh giá')
            ->assertSee('Bình luận bài viết')
            ->assertSee('Đánh giá sản phẩm');
    }
}
