<?php

namespace App\Console\Commands;

use App\Jobs\SyncProductPriceJob;
use App\Models\MarketplaceOffer;
use App\Services\PriceSyncStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class DispatchPriceSync extends Command
{
    protected $signature = 'price-sync:dispatch {--offer= : Sync one marketplace offer ID} {--platform= : Filter by platform} {--mock : Use MockProductProvider}';
    protected $description = 'Dispatch active marketplace products to the price synchronization queue';

    public function handle(PriceSyncStore $store): int
    {
        $lock = Cache::lock('price-sync-dispatch-lock', 3500);
        if (! $lock->get()) {
            $this->warn('Price synchronization is already running.');
            return self::SUCCESS;
        }

        try {
            $store->ensureIndexes();
            $offers = MarketplaceOffer::query()
                ->where('tracking_enabled', true)
                ->where('approved_usage_count', '>', 0)
                ->when(! $this->option('offer'), function ($query) {
                    $query->where(function ($dueQuery) {
                        $dueQuery->whereNull('next_sync_at')->orWhere('next_sync_at', '<=', now());
                    });
                })
                ->when($this->option('offer'), fn ($query, $id) => $query->whereKey($id))
                ->when($this->option('platform'), fn ($query, $platform) => $query->where('marketplace', strtolower($platform)))
                ->orderBy('id');

            $runId = $store->startRun([
                'platform' => $this->option('platform') ?: 'all',
                'total_products' => $offers->count(),
                'success_count' => 0,
                'failed_count' => 0,
                'status' => 'running',
                'trigger' => $this->option('offer') ? 'manual_product' : 'scheduler',
            ]);

            $offers->chunkById(100, function ($batch) {
                foreach ($batch as $offer) {
                    SyncProductPriceJob::dispatch($offer->id, (bool) $this->option('mock'))
                        ->onQueue('price-sync');
                }
            });

            $this->info("Dispatched {$offers->count()} eligible price sync job(s). Run ID: {$runId}");
            $store->finishRun($runId, [
                'status' => 'dispatched',
                'dispatched_count' => $offers->count(),
            ]);

            return self::SUCCESS;
        } finally {
            $lock->release();
        }
    }
}
