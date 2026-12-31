<?php

namespace App\Services;

use App\Models\MarketplaceOffer;
use App\Models\Product;

class ArticleProductTrackingService
{
    public function reconcileProduct(Product $product): void
    {
        $approvedUsageCount = $product->articles()
            ->where('articles.status', 1)
            ->where('articles.approval_status', 'approved')
            ->count();

        foreach ($product->marketplaceOffers as $offer) {
            $sourceReady = (bool) config('price_sync.providers.'.$offer->marketplace.'.ready', false);
            $trackingEnabled = $approvedUsageCount > 0 && $sourceReady && ! $offer->tracking_paused;
            $trackingStatus = $approvedUsageCount === 0
                ? 'pending_review'
                : ($offer->tracking_paused ? 'paused' : ($sourceReady ? 'active' : 'waiting_for_source'));

            $updates = [
                'approved_usage_count' => $approvedUsageCount,
                'tracking_enabled' => $trackingEnabled,
                'tracking_status' => $trackingStatus,
            ];

            if ($trackingEnabled && ! $offer->tracking_enabled) {
                $updates['next_sync_at'] = now();
            } elseif (! $trackingEnabled) {
                $updates['next_sync_at'] = null;
            }

            $offer->update($updates);
        }
    }

    public function reconcileProducts(array $productIds): void
    {
        Product::with('marketplaceOffers')
            ->whereIn('id', array_unique(array_map('intval', $productIds)))
            ->get()
            ->each(fn (Product $product) => $this->reconcileProduct($product));
    }
}
