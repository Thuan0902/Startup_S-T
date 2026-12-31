<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MarketplaceOffer;
use App\Models\PriceSyncOutbox;
use App\Models\Product;
use App\Jobs\PublishPriceSyncOutboxJob;
use App\Services\PriceSyncStore;
use App\Services\ProductPriceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Tests\TestCase;

class ProductPriceServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_official_source_keeps_existing_price_unchanged(): void
    {
        config(['price_sync.providers.tiktok.ready' => false]);
        $offer = $this->createOffer(120000);
        Queue::fake();

        $result = (new ProductPriceService())->syncOffer($offer);

        $this->assertSame('waiting_for_source', $result['status']);
        $this->assertSame('120000.00', $offer->fresh()->price);
        $this->assertDatabaseHas('price_sync_outbox', ['event_type' => 'sync_log']);
    }

    public function test_mock_data_does_not_change_real_product_price(): void
    {
        config(['price_sync.mock.mode' => 'change']);
        $offer = $this->createOffer(120000);
        Queue::fake();

        $result = (new ProductPriceService())->syncOffer($offer, true);

        $this->assertTrue($result['sample_data']);
        $this->assertEquals(120000, (float) $offer->fresh()->price);
        $this->assertEquals(120000, (float) $offer->product->fresh()->price);
        $this->assertSame(1, PriceSyncOutbox::where('event_type', 'sync_log')->count());
        $this->assertSame(0, PriceSyncOutbox::where('event_type', 'price_history')->count());
    }

    public function test_publisher_is_idempotent_for_processed_outbox_event(): void
    {
        $event = PriceSyncOutbox::create([
            'event_id' => (string) \Illuminate\Support\Str::uuid(),
            'event_type' => 'sync_log',
            'payload' => ['status' => 'success'],
            'status' => 'pending',
            'attempts' => 0,
            'available_at' => now(),
        ]);
        $store = Mockery::mock(PriceSyncStore::class);
        $store->shouldReceive('insertLog')->once();
        $job = new PublishPriceSyncOutboxJob($event->id);

        $job->handle($store);
        $job->handle($store);

        $this->assertSame('processed', $event->fresh()->status);
    }

    public function test_publisher_retains_event_and_increments_attempts_on_failure(): void
    {
        $event = PriceSyncOutbox::create([
            'event_id' => (string) \Illuminate\Support\Str::uuid(),
            'event_type' => 'sync_log',
            'payload' => ['status' => 'success'],
            'status' => 'pending',
            'attempts' => 0,
            'available_at' => now(),
        ]);
        $store = Mockery::mock(PriceSyncStore::class);
        $store->shouldReceive('insertLog')->once()->andThrow(new \RuntimeException('MongoDB unavailable.'));

        try {
            (new PublishPriceSyncOutboxJob($event->id))->handle($store);
            $this->fail('The publisher should rethrow MongoDB errors so the queue can retry.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('MongoDB unavailable.', $exception->getMessage());
        }

        $event->refresh();
        $this->assertSame('pending', $event->status);
        $this->assertSame(1, $event->attempts);
        $this->assertSame('MongoDB unavailable.', $event->last_error);
        $this->assertTrue($event->available_at->isFuture());
    }

    private function createOffer(float $price): MarketplaceOffer
    {
        $category = Category::create(['name' => 'Price test', 'status' => true]);
        $product = Product::create([
            'name' => 'Test product',
            'price' => $price,
            'category_id' => $category->id,
            'status' => 1,
            'approval_status' => 'approved',
        ]);

        return MarketplaceOffer::create([
            'product_id' => $product->id,
            'marketplace' => 'tiktok',
            'external_product_id' => (string) random_int(10000000, 99999999),
            'price' => $price,
            'currency' => 'VND',
            'sync_status' => 'pending',
            'tracking_enabled' => true,
            'tracking_status' => 'active',
            'approved_usage_count' => 1,
        ]);
    }
}
