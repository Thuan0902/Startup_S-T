<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\Mongo\MongoComment;
use App\Models\Mongo\Review;
use App\Models\Mongo\UserActivity;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class CommentAvatarTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_review_displays_author_avatar(): void
    {
        $author = User::factory()->create([
            'name' => 'Người đánh giá',
            'avatar' => 'avatars/reviewer.jpg',
        ]);
        $category = Category::create(['name' => 'Danh mục']);
        $product = Product::create([
            'name' => 'Sản phẩm có đánh giá',
            'category_id' => $category->id,
            'status' => true,
            'approval_status' => 'approved',
        ]);

        $reviews = Mockery::mock(Review::class);
        $reviews->shouldReceive('forProduct')
            ->once()
            ->andReturn([
                'items' => [[
                    '_id' => '507f1f77bcf86cd799439011',
                    'product_id' => $product->id,
                    'user_id' => $author->id,
                    'rating' => 5,
                    'content' => 'Đánh giá kiểm thử',
                    'created_at' => new \DateTimeImmutable('2027-01-01 10:00:00'),
                ]],
                'total' => 1,
                'page' => 1,
                'per_page' => 10,
            ]);
        $reviews->shouldReceive('averageForProduct')
            ->once()
            ->andReturn(['average' => 5.0, 'count' => 1]);
        $this->app->instance(Review::class, $reviews);

        $activities = Mockery::mock(UserActivity::class);
        $this->app->instance(UserActivity::class, $activities);

        $this->get(route('product.show', $product))
            ->assertOk()
            ->assertSee('Người đánh giá')
            ->assertSee(asset('storage/avatars/reviewer.jpg'), false);
    }

    public function test_article_comment_displays_author_avatar(): void
    {
        $author = User::factory()->create([
            'name' => 'Người bình luận',
            'avatar' => 'avatars/commenter.jpg',
        ]);
        $article = Article::create([
            'title' => 'Bài viết có bình luận',
            'status' => true,
            'approval_status' => 'approved',
        ]);

        $comments = Mockery::mock(MongoComment::class);
        $comments->shouldReceive('forPost')
            ->once()
            ->andReturn([
                'items' => [[
                    '_id' => '507f1f77bcf86cd799439012',
                    'post_id' => $article->id,
                    'user_id' => $author->id,
                    'content' => 'Bình luận kiểm thử',
                    'created_at' => new \DateTimeImmutable('2027-01-01 10:00:00'),
                ]],
                'total' => 1,
                'page' => 1,
                'per_page' => 50,
            ]);
        $this->app->instance(MongoComment::class, $comments);

        $activities = Mockery::mock(UserActivity::class);
        $this->app->instance(UserActivity::class, $activities);

        $this->get(route('mongo.comments.index', $article))
            ->assertOk()
            ->assertSee('Người bình luận')
            ->assertSee(asset('storage/avatars/commenter.jpg'), false);
    }

    public function test_user_can_reply_to_article_comment(): void
    {
        $author = User::factory()->create();
        $replyUser = User::factory()->create();
        $article = Article::create([
            'title' => 'Bài viết trả lời',
            'status' => true,
            'approval_status' => 'approved',
        ]);
        $parentId = '507f1f77bcf86cd799439012';

        $comments = Mockery::mock(MongoComment::class);
        $comments->shouldReceive('findById')
            ->once()
            ->with($parentId)
            ->andReturn([
                '_id' => $parentId,
                'post_id' => $article->id,
                'user_id' => $author->id,
                'content' => 'Câu hỏi',
            ]);
        $comments->shouldReceive('insert')
            ->once()
            ->with(Mockery::on(function ($fields) use ($article, $replyUser, $parentId, $author) {
                return $fields['post_id'] === $article->id
                    && $fields['user_id'] === $replyUser->id
                    && $fields['content'] === 'Câu trả lời'
                    && $fields['parent_id'] === $parentId
                    && $fields['reply_to_user_id'] === $author->id;
            }));
        $this->app->instance(MongoComment::class, $comments);

        $this->actingAs($replyUser)
            ->post(route('mongo.comments.store', $article), [
                'content' => 'Câu trả lời',
                'parent_id' => $parentId,
            ])
            ->assertRedirect(route('article.show', $article).'#comments');
    }

    public function test_user_can_reply_to_product_review(): void
    {
        $author = User::factory()->create();
        $replyUser = User::factory()->create();
        $category = Category::create(['name' => 'Danh mục']);
        $product = Product::create([
            'name' => 'Sản phẩm trả lời',
            'category_id' => $category->id,
            'status' => true,
            'approval_status' => 'approved',
        ]);
        $parentId = '507f1f77bcf86cd799439013';

        $reviews = Mockery::mock(Review::class);
        $reviews->shouldReceive('findById')
            ->once()
            ->with($parentId)
            ->andReturn([
                '_id' => $parentId,
                'product_id' => $product->id,
                'user_id' => $author->id,
                'rating' => 5,
                'content' => 'Câu hỏi',
            ]);
        $reviews->shouldReceive('insert')
            ->once()
            ->with(Mockery::on(function ($fields) use ($product, $replyUser, $parentId, $author) {
                return $fields['product_id'] === $product->id
                    && $fields['user_id'] === $replyUser->id
                    && $fields['content'] === 'Câu trả lời'
                    && $fields['parent_id'] === $parentId
                    && $fields['reply_to_user_id'] === $author->id
                    && ! isset($fields['rating']);
            }));
        $this->app->instance(Review::class, $reviews);

        $this->actingAs($replyUser)
            ->post(route('mongo.reviews.store', $product), [
                'content' => 'Câu trả lời',
                'parent_id' => $parentId,
            ])
            ->assertRedirect(route('product.show', $product));
    }
}
