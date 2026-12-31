<?php

namespace App\Services;

use App\Models\MarketplaceOffer;
use App\Models\MarketplaceReview;
use App\Models\Product;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MarketplaceCatalogImporter
{
    /**
     * Imports a normalized payload supplied by an authorised marketplace API/feed.
     * It deliberately does not scrape marketplace HTML or call undocumented endpoints.
     */
    public function import(Product $product, array $payload): int
    {
        $offers = Arr::get($payload, 'offers', []);
        if (! is_array($offers) || $offers === []) {
            throw ValidationException::withMessages(['offers' => 'Payload phải có ít nhất một offer.']);
        }

        return DB::transaction(function () use ($product, $offers) {
            $count = 0;
            foreach ($offers as $offerData) {
                $marketplace = strtolower((string) Arr::get($offerData, 'marketplace'));
                $externalId = (string) Arr::get($offerData, 'external_product_id');

                if (! in_array($marketplace, config('marketplaces.allowed', []), true) || $externalId === '') {
                    throw ValidationException::withMessages([
                        'offers' => 'Mỗi offer cần marketplace được cho phép và external_product_id.',
                    ]);
                }

                $offer = MarketplaceOffer::updateOrCreate(
                    ['marketplace' => $marketplace, 'external_product_id' => $externalId],
                    [
                        'product_id' => $product->id,
                        'title' => Arr::get($offerData, 'title'),
                        'product_url' => Arr::get($offerData, 'product_url'),
                        'affiliate_url' => Arr::get($offerData, 'affiliate_url'),
                        'price' => Arr::get($offerData, 'price'),
                        'original_price' => Arr::get($offerData, 'original_price'),
                        'currency' => strtoupper((string) Arr::get($offerData, 'currency', 'VND')),
                        'rating_average' => Arr::get($offerData, 'rating_average'),
                        'reviews_count' => Arr::get($offerData, 'reviews_count'),
                        'inventory' => Arr::get($offerData, 'inventory'),
                        'last_synced_at' => now(),
                        'last_failed_at' => null,
                        'last_sync_error' => null,
                    ]
                );

                foreach (Arr::get($offerData, 'reviews', []) as $reviewData) {
                    $reviewId = (string) Arr::get($reviewData, 'external_review_id');
                    if ($reviewId === '') {
                        continue;
                    }

                    MarketplaceReview::updateOrCreate(
                        ['marketplace_offer_id' => $offer->id, 'external_review_id' => $reviewId],
                        [
                            'author_name' => Arr::get($reviewData, 'author_name'),
                            'rating' => Arr::get($reviewData, 'rating'),
                            'content' => Arr::get($reviewData, 'content'),
                            'reviewed_at' => Arr::get($reviewData, 'reviewed_at'),
                            'source_payload' => $reviewData,
                            'synced_at' => now(),
                        ]
                    );
                }
                $count++;
            }

            // Preserve the old product card behaviour by exposing the lowest current price.
            $lowestOffer = $product->marketplaceOffers()->whereNotNull('price')->orderBy('price')->first();
            if ($lowestOffer) {
                $product->update(['price' => $lowestOffer->price]);
            }

            return $count;
        });
    }
}
