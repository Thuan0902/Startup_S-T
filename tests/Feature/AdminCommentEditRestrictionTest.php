<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Mongo\MongoComment;
use App\Models\Mongo\Review;
use App\Models\Product;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class AdminCommentEditRestrictionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_cannot_edit_other_users_article_comment(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create();
        $article = Article::create([
            'title' => 'Bài viết',
            'status' => true,
            'approval_status' => 'approved',
        ]);
        $commentId = '507f1f77bcf86cd799439011';
        $comments = Mockery::mock(MongoComment::class);
        $comments->shouldReceive('findById')
            ->once()
            ->with($commentId)
            ->andReturn([
                '_id' => $commentId,
                'post_id' => $article->id,
                'user_id' => $owner->id,
                'content' => 'Nội dung cũ',
            ]);
        $this->app->instance(MongoComment::class, $comments);

        $this->actingAs($admin)
            ->put(route('mongo.comments.update', $commentId), ['content' => 'Nội dung mới'])
            ->assertForbidden();
    }

    public function test_admin_cannot_edit_other_users_product_review(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create();
        $category = Category::create(['name' => 'Danh mục']);
        $product = Product::create([
            'name' => 'Sản phẩm',
            'category_id' => $category->id,
            'status' => true,
            'approval_status' => 'approved',
        ]);
        $reviewId = '507f1f77bcf86cd799439012';
        $reviews = Mockery::mock(Review::class);
        $reviews->shouldReceive('findById')
            ->once()
            ->with($reviewId)
            ->andReturn([
                '_id' => $reviewId,
                'product_id' => $product->id,
                'user_id' => $owner->id,
                'rating' => 5,
                'content' => 'Nội dung cũ',
            ]);
        $this->app->instance(Review::class, $reviews);

        $this->actingAs($admin)
            ->put(route('mongo.reviews.update', $reviewId), [
                'rating' => 4,
                'content' => 'Nội dung mới',
            ])
            ->assertForbidden();
    }
}
