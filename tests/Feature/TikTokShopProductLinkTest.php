<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\MarketplaceOffer;
use App\Models\Product;
use App\Models\User;
use App\Services\ArticleProductTrackingService;
use App\Services\TikTokShopProductLinkService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TikTokShopProductLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_same_tiktok_product_is_shared_by_multiple_articles_and_waits_for_official_source(): void
    {
        $category = Category::create(['name' => 'Electronics', 'status' => true]);
        $user = User::factory()->create();
        $service = app(TikTokShopProductLinkService::class);
        $link = 'https://www.tiktok.com/view/product/1234567890123456789?region=VN';
        $parsed = $service->parseLinks($link);

        $firstArticle = $this->createArticle($user, 'First post');
        $secondArticle = $this->createArticle($user, 'Second post');

        $service->attachToArticle($firstArticle, $parsed, $category->id, $user->id);
        $service->attachToArticle($secondArticle, $parsed, $category->id, $user->id);

        $this->assertSame(1, Product::count());
        $this->assertSame(1, MarketplaceOffer::where('marketplace', 'tiktok')->count());
        $this->assertSame(2, \Illuminate\Support\Facades\DB::table('article_product')->count());

        $product = Product::firstOrFail();
        $this->assertTrue((bool) $product->status);
        $this->assertSame('approved', $product->approval_status);
        $firstArticle->update(['status' => 1, 'approval_status' => 'approved']);
        app(ArticleProductTrackingService::class)->reconcileProduct($product->load('marketplaceOffers'));

        $offer = $product->marketplaceOffers()->firstOrFail();
        $this->assertSame(1, $offer->approved_usage_count);
        $this->assertFalse($offer->tracking_enabled);
        $this->assertSame('waiting_for_source', $offer->tracking_status);
        $this->assertNull($offer->price);

        $secondArticle->update(['status' => 1, 'approval_status' => 'approved']);
        app(ArticleProductTrackingService::class)->reconcileProduct($product->fresh('marketplaceOffers'));
        $this->assertSame(2, $offer->fresh()->approved_usage_count);

        $firstArticle->update(['status' => 0, 'approval_status' => 'rejected']);
        app(ArticleProductTrackingService::class)->reconcileProduct($product->fresh('marketplaceOffers'));
        $this->assertSame(1, $offer->fresh()->approved_usage_count);

        $secondArticle->update(['status' => 0, 'approval_status' => 'rejected']);
        app(ArticleProductTrackingService::class)->reconcileProduct($product->fresh('marketplaceOffers'));
        $this->assertSame(0, $offer->fresh()->approved_usage_count);
    }

    public function test_it_rejects_non_tiktok_domains_and_short_urls(): void
    {
        $service = app(TikTokShopProductLinkService::class);

        try {
            $service->parseLink('https://example.com/product/123456789');
            $this->fail('Expected URL validation failure.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('tiktok_product_urls', $exception->errors());
        }

        $this->expectException(ValidationException::class);
        $service->parseLink('https://vt.tiktok.com/shortcode');
    }

    private function createArticle(User $user, string $title): Article
    {
        return Article::create([
            'title' => $title,
            'status' => 0,
            'approval_status' => 'pending',
            'user_id' => $user->id,
        ]);
    }
}
