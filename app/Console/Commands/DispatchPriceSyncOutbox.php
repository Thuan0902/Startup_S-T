<?php

namespace App\Console\Commands;

use App\Jobs\PublishPriceSyncOutboxJob;
use App\Models\PriceSyncOutbox;
use Illuminate\Console\Command;

class DispatchPriceSyncOutbox extends Command
{
    protected $signature = 'price-sync:dispatch-outbox';
    protected $description = 'Queue pending price sync events for MongoDB persistence';

    public function handle(): int
    {
        PriceSyncOutbox::where('status', 'pending')
            ->where('available_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($events) {
                foreach ($events as $event) {
                    PublishPriceSyncOutboxJob::dispatch($event->id)->onQueue('price-sync');
                }
            });

        return self::SUCCESS;
    }
}
