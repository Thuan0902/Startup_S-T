<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Article;
use App\Models\Category;
use App\Models\Product;
use App\Models\MarketplaceOffer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminBootstrapTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_never_grants_admin_role(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'First Registrant',
            'email' => 'first@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertDatabaseHas('users', [
            'email' => 'first@example.test',
            'role' => 'user',
        ]);
    }

    public function test_console_can_bootstrap_only_the_first_admin(): void
    {
        $user = User::create([
            'name' => 'Initial Admin',
            'email' => 'admin@example.test',
            'password' => Hash::make('password123'),
            'role' => 'user',
        ]);

        $this->artisan('admin:bootstrap', ['email' => $user->email])
            ->expectsOutput('The existing account was promoted to administrator.')
            ->assertExitCode(0);

        $this->assertSame('admin', $user->fresh()->role);

        User::create([
            'name' => 'Another User',
            'email' => 'another@example.test',
            'password' => Hash::make('password123'),
            'role' => 'user',
        ]);

        $this->artisan('admin:bootstrap', ['email' => 'another@example.test'])
            ->expectsOutput('Could not bootstrap admin. Verify the account exists and no administrator is already configured.')
            ->assertExitCode(1);

        $this->assertDatabaseHas('users', [
            'email' => 'another@example.test',
            'role' => 'user',
        ]);
    }

    public function test_regular_users_cannot_access_admin_routes(): void
    {
        $user = User::create([
            'name' => 'Regular User',
            'email' => 'user@example.test',
            'password' => Hash::make('password123'),
            'role' => 'user',
        ]);

        $this->actingAs($user)
            ->get(route('category'))
            ->assertRedirect(route('home'));
    }

    public function test_admin_can_create_and_edit_content_as_an_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['role' => 'user']);
        $category = Category::create(['name' => 'Danh mục quản trị']);

        $this->actingAs($admin)->post(route('article.store'), [
            'title' => 'Bài viết do quản trị viên tạo',
            'status' => 1,
        ])->assertRedirect(route('article'));

        $adminArticle = Article::where('title', 'Bài viết do quản trị viên tạo')->firstOrFail();
        $this->assertEquals($admin->id, $adminArticle->user_id);
        $this->assertSame('approved', $adminArticle->approval_status);

        $otherArticle = Article::create([
            'title' => 'Bài viết cần quản lý',
            'user_id' => $owner->id,
            'status' => 1,
            'approval_status' => 'approved',
        ]);
        $this->actingAs($admin)->put(route('article.update', $otherArticle), [
            'title' => 'Bài viết đã được quản trị viên sửa',
            'status' => 1,
        ])->assertRedirect(route('article'));

        $this->assertDatabaseHas('articles', [
            'id' => $otherArticle->id,
            'title' => 'Bài viết đã được quản trị viên sửa',
            'user_id' => $owner->id,
        ]);

        $product = Product::create([
            'name' => 'Sản phẩm cần quản lý',
            'category_id' => $category->id,
            'status' => 0,
            'approval_status' => 'pending',
            'user_id' => $owner->id,
        ]);
        $this->actingAs($admin)->put(route('products.update', $product), [
            'name' => 'Sản phẩm đã được quản trị viên sửa',
            'category_id' => $category->id,
            'status' => 1,
        ])->assertRedirect(route('products'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Sản phẩm đã được quản trị viên sửa',
            'user_id' => $owner->id,
        ]);
    }

    public function test_admin_can_create_products_without_vip_access(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Danh mục quản trị']);

        $this->actingAs($admin)
            ->get(route('profile'))
            ->assertOk()
            ->assertSee('Quản trị viên')
            ->assertSee('Tạo sản phẩm');

        $this->actingAs($admin)
            ->get(route('user.create-product'))
            ->assertOk();

        $this->actingAs($admin)->post(route('user.store-product'), [
            'name' => 'Sản phẩm do quản trị viên tạo',
            'category_id' => $category->id,
            'tiktok_link' => 'https://shop.tiktok.com/view/product/1729512345678901234',
            'tiktok_price' => 100000,
        ])->assertRedirect(route('profile'));

        $this->assertDatabaseHas('products', [
            'name' => 'Sản phẩm do quản trị viên tạo',
            'user_id' => $admin->id,
            'approval_status' => 'approved',
            'status' => true,
        ]);
    }

    public function test_admin_can_update_multiple_marketplace_prices(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Danh mục quản trị']);
        $product = Product::create([
            'name' => 'Sản phẩm nhiều sàn',
            'category_id' => $category->id,
            'status' => true,
            'approval_status' => 'approved',
            'user_id' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->put(route('products.update', $product), [
                'name' => 'Sản phẩm nhiều sàn',
                'category_id' => $category->id,
                'status' => 1,
                'tiktok_link' => 'https://shop.tiktok.com/product/one',
                'tiktok_price' => 300000,
                'shopee_link' => 'https://shopee.vn/product/two',
                'shopee_price' => 250000,
                'lazada_link' => 'https://www.lazada.vn/product/three',
                'lazada_price' => 280000,
                'tiki_link' => 'https://tiki.vn/product/four',
                'tiki_price' => 270000,
                'other_link' => 'https://other.test/product/five',
                'other_marketplace_name' => 'Sàn riêng',
                'other_price' => 260000,
            ])
            ->assertRedirect(route('products'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'price' => 250000,
            'affiliate_link' => 'https://shop.tiktok.com/product/one',
        ]);
        foreach (['tiktok', 'shopee', 'lazada', 'tiki', 'other'] as $marketplace) {
            $this->assertDatabaseHas('marketplace_offers', [
                'product_id' => $product->id,
                'marketplace' => $marketplace,
            ]);
        }
        $this->assertSame(5, MarketplaceOffer::where('product_id', $product->id)->count());
    }

    public function test_free_user_cannot_create_product_even_if_vip_flag_is_set(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
            'is_vip' => true,
            'vip_expires_at' => now()->addMonth(),
        ]);

        $this->actingAs($user)
            ->get(route('user.create-product'))
            ->assertRedirect(route('plans.index'));

        $this->actingAs($user)
            ->post(route('user.store-product'), [
                'name' => 'Free product',
                'category_id' => 1,
                'shopee_link' => 'https://shopee.vn/product/123',
                'shopee_price' => 100000,
            ])
            ->assertRedirect(route('plans.index'));

        $this->assertDatabaseMissing('products', ['name' => 'Free product']);
    }

    public function test_granting_vip_promotes_free_user_to_content_creator(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($admin)
            ->post(route('users.toggle-vip', $user))
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'content_creator',
            'is_vip' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('users.toggle-vip', $user))
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'user',
            'is_vip' => false,
        ]);
    }

    public function test_admin_can_assign_content_creator_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($admin)
            ->put(route('users.update', $user), [
                'name' => $user->name,
                'email' => $user->email,
                'role' => 'content_creator',
            ])
            ->assertRedirect(route('users'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'content_creator',
        ]);
    }
}
