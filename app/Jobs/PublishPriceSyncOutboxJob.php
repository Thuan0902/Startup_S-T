<?php

namespace App\Jobs;

use App\Models\PriceSyncOutbox;
use App\Services\PriceSyncStore;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class PublishPriceSyncOutboxJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 5;
    public $backoff = [60, 300, 900, 1800];
    public $timeout = 30;
    public $uniqueFor = 3600;

    public function __construct(public int $outboxId)
    {
        $this->onQueue('price-sync');
    }

    public function handle(PriceSyncStore $store): void
    {
        $event = PriceSyncOutbox::find($this->outboxId);
        if (! $event || $event->status === 'processed') {
            return;
        }

        try {
            if ($event->event_type === 'price_history') {
                $store->insertHistory(array_merge($event->payload, ['event_id' => $event->event_id]));
            } elseif ($event->event_type === 'sync_log') {
                $store->insertLog(array_merge($event->payload, ['event_id' => $event->event_id]));
            } else {
                throw new \LogicException('Unknown price sync outbox event type.');
            }

            $event->update([
                'status' => 'processed',
                'processed_at' => now(),
                'last_error' => null,
            ]);
        } catch (\Throwable $exception) {
            $event->increment('attempts');
            $event->update([
                'last_error' => $exception->getMessage(),
                'available_at' => now()->addMinutes(15),
            ]);
            throw $exception;
        }
    }

    public function uniqueId(): string
    {
        return 'price-sync-outbox-'.$this->outboxId;
    }
}
