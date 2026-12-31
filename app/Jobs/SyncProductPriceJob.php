<?php

namespace App\Jobs;

use App\Models\MarketplaceOffer;
use App\Services\ProductPriceService;
use App\Exceptions\ProviderAuthenticationException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\Middleware\RateLimited;

class SyncProductPriceJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $backoff = [60, 300, 900];
    public $timeout = 30;
    public $uniqueFor = 21600;

    public function __construct(public int $offerId, public bool $forceMock = false)
    {
        $this->onQueue('price-sync');
    }

    public function handle(ProductPriceService $service): void
    {
        $offer = MarketplaceOffer::with('product')->find($this->offerId);
        if (! $offer || ! $offer->product || ! $offer->tracking_enabled || $offer->approved_usage_count < 1) {
            return;
        }

        try {
            $service->syncOffer($offer, $this->forceMock);
        } catch (ProviderAuthenticationException $exception) {
            report($exception);
        }
    }

    public function middleware(): array
    {
        return [
            new RateLimited('price-sync'),
            (new \Illuminate\Queue\Middleware\WithoutOverlapping('price-sync-offer-'.$this->offerId))
                ->releaseAfter(60)
                ->expireAfter(180),
        ];
    }

    public function uniqueId(): string
    {
        return 'price-sync-offer-'.$this->offerId;
    }
}
