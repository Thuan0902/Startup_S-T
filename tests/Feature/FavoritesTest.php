<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\Favorite;
use App\Models\Occasion;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoritesTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_save_and_remove_a_published_product(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $this->actingAs($user)
            ->post(route('favorites.store'), ['type' => 'product', 'id' => $product->id])
            ->assertRedirect();

        $this->actingAs($user)
            ->post(route('favorites.store'), ['type' => 'product', 'id' => $product->id])
            ->assertRedirect();

        $this->assertSame(1, $user->favorites()->count());
        $this->actingAs($user)
            ->get(route('profile'))
            ->assertOk()
            ->assertSee('Danh sách yêu thích')
            ->assertSee('Sản phẩm kiểm thử');

        $favorite = $user->favorites()->firstOrFail();
        $this->actingAs($user)
            ->delete(route('favorites.destroy', $favorite))
            ->assertRedirect();

        $this->assertSame(0, $user->favorites()->count());
    }

    public function test_private_or_unpublished_items_cannot_be_favorited(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct(['approval_status' => 'pending']);

        $this->actingAs($user)
            ->post(route('favorites.store'), ['type' => 'product', 'id' => $product->id])
            ->assertNotFound();

        $this->assertSame(0, Favorite::count());
    }

    public function test_user_can_favorite_an_approved_article_and_active_occasion(): void
    {
        $user = User::factory()->create();
        $article = Article::create([
            'title' => 'Bài viết công khai',
            'status' => true,
            'approval_status' => 'approved',
        ]);
        $occasion = Occasion::create([
            'name' => 'Ngày lễ',
            'status' => true,
        ]);

        foreach ([
            ['type' => 'article', 'id' => $article->id],
            ['type' => 'occasion', 'id' => $occasion->id],
        ] as $favorite) {
            $this->actingAs($user)
                ->post(route('favorites.store'), $favorite)
                ->assertRedirect();
        }

        $this->assertSame(2, $user->favorites()->count());
    }

    public function test_favorite_removal_is_limited_to_its_owner(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $product = $this->createProduct();
        $favorite = $owner->favorites()->create([
            'favoriteable_type' => Product::class,
            'favoriteable_id' => $product->id,
        ]);

        $this->actingAs($otherUser)
            ->delete(route('favorites.destroy', $favorite))
            ->assertNotFound();

        $this->assertDatabaseHas('favorites', ['id' => $favorite->id]);
    }

    public function test_share_link_displays_public_favorites_without_private_account_data(): void
    {
        $user = User::factory()->create(['email' => 'private@example.test']);
        $occasion = Occasion::create([
            'name' => 'Tết',
            'description' => 'Dịp lễ',
            'status' => true,
        ]);
        $article = Article::create([
            'title' => 'Bài viết được chia sẻ',
            'status' => true,
            'approval_status' => 'approved',
        ]);
        $user->favorites()->create([
            'favoriteable_type' => Occasion::class,
            'favoriteable_id' => $occasion->id,
        ]);
        $user->favorites()->create([
            'favoriteable_type' => Article::class,
            'favoriteable_id' => $article->id,
        ]);

        $this->actingAs($user)
            ->post(route('favorites.share'))
            ->assertRedirect(route('profile'));

        $token = $user->fresh()->favorite_share_token;
        $this->assertNotEmpty($token);
        $this->assertArrayNotHasKey('favorite_share_token', $user->fresh()->toArray());

        $this->get(route('favorites.shared', $token))
            ->assertOk()
            ->assertSee('Tết')
            ->assertSee('Bài viết được chia sẻ')
            ->assertDontSee('private@example.test');
    }

    private function createProduct(array $overrides = []): Product
    {
        $category = Category::create(['name' => 'Danh mục']);

        return Product::create(array_merge([
            'name' => 'Sản phẩm kiểm thử',
            'category_id' => $category->id,
            'status' => true,
            'approval_status' => 'approved',
        ], $overrides));
    }
}
