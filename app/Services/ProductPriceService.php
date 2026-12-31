<?php

namespace App\Services;

use App\Contracts\ProductProviderInterface;
use App\Exceptions\ProviderAuthenticationException;
use App\Models\MarketplaceOffer;
use App\Models\PriceSyncOutbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductPriceService
{
    public function resolveProvider(string $platform): ProductProviderInterface
    {
        $providers = config('price_sync.providers');
        $providerClass = $providers[$platform]['class'] ?? null;

        if (! $providerClass || ! class_exists($providerClass)) {
            throw new \RuntimeException("No provider is configured for platform: {$platform}");
        }

        return app($providerClass);
    }

    public function syncOffer(MarketplaceOffer $offer, bool $forceMock = false): array
    {
        $platform = $forceMock ? 'mock' : strtolower($offer->marketplace);

        try {
            $provider = $this->resolveProvider($platform);
            if (! $forceMock && ! config('price_sync.providers.'.$platform.'.ready', false)) {
                DB::transaction(function () use ($offer, $platform) {
                    $offer->update([
                        'sync_status' => 'waiting_for_source',
                        'tracking_status' => 'waiting_for_source',
                        'last_sync_error' => 'Chưa cấu hình nguồn dữ liệu/API chính thức được cấp quyền.',
                    ]);
                    $this->queueEvent('sync_log', $this->logPayload(
                        $offer,
                        $platform,
                        'waiting_for_source',
                        'Chưa cấu hình nguồn dữ liệu/API chính thức được cấp quyền.'
                    ));
                });

                return ['success' => false, 'status' => 'waiting_for_source'];
            }

            $normalized = $provider->getNormalizedPrice([
                'external_product_id' => $offer->external_product_id,
                'current_price' => $offer->price,
                'base_price' => $offer->price,
                'product_url' => $offer->product_url,
                'affiliate_url' => $offer->affiliate_url,
            ]);

            $newPrice = isset($normalized['current_price'])
                ? (float) $normalized['current_price']
                : null;

            if (! is_finite($newPrice) || $newPrice <= 0) {
                throw new \RuntimeException('Provider returned zero or invalid price.');
            }

            if ($forceMock || ! empty($normalized['sample_data'])) {
                $oldPrice = $offer->price !== null ? (float) $offer->price : null;
                DB::transaction(function () use ($offer, $platform) {
                    $this->queueEvent('sync_log', $this->logPayload(
                        $offer,
                        $platform,
                        'mock_success',
                        'Mock response only; no product price was changed.',
                        true
                    ));
                });

                return [
                    'success' => true,
                    'changed' => false,
                    'sample_data' => true,
                    'old_price' => $oldPrice,
                    'new_price' => $newPrice,
                ];
            }

            $oldPrice = null;
            DB::transaction(function () use ($offer, $normalized, $newPrice, $platform, &$oldPrice) {
                $lockedOffer = MarketplaceOffer::query()->lockForUpdate()->findOrFail($offer->id);
                $oldPrice = $lockedOffer->price !== null ? (float) $lockedOffer->price : null;
                $lockedOffer->update([
                    'price' => $newPrice,
                    'original_price' => isset($normalized['original_price']) ? (float) $normalized['original_price'] : $offer->original_price,
                    'currency' => strtoupper((string) ($normalized['currency'] ?? 'VND')),
                    'product_url' => $normalized['product_url'] ?? $offer->product_url,
                    'affiliate_url' => $normalized['affiliate_url'] ?? $offer->affiliate_url,
                    'last_synced_at' => now(),
                    'last_failed_at' => null,
                    'last_sync_error' => null,
                    'sync_status' => 'success',
                    'sync_attempts' => 0,
                    'mock_data' => false,
                    'tracking_status' => 'active',
                    'next_sync_at' => now()->addHours(6),
                ]);

                $lowestOffer = $lockedOffer->product->marketplaceOffers()
                    ->whereNotNull('price')
                    ->orderBy('price')
                    ->first();

                if ($lowestOffer) {
                    $lockedOffer->product->update(['price' => $lowestOffer->price]);
                }

                if ($oldPrice !== null && abs($oldPrice - $newPrice) >= 0.01) {
                    $this->queueEvent('price_history', [
                        'product_id' => (int) $lockedOffer->product_id,
                        'offer_id' => (int) $lockedOffer->id,
                        'platform' => $platform,
                        'old_price' => $oldPrice,
                        'new_price' => $newPrice,
                        'change_amount' => round($newPrice - $oldPrice, 2),
                        'sample_data' => false,
                    ]);
                }

                $this->queueEvent('sync_log', $this->logPayload($lockedOffer, $platform, 'success'));
            });

            return [
                'success' => true,
                'changed' => $oldPrice !== null && abs($oldPrice - $newPrice) >= 0.01,
                'old_price' => $oldPrice,
                'new_price' => $newPrice,
            ];
        } catch (\Throwable $exception) {
            DB::transaction(function () use ($offer, $platform, $forceMock, $exception) {
                $offer->update([
                    'last_failed_at' => now(),
                    'last_sync_error' => $exception->getMessage(),
                    'sync_status' => $exception instanceof ProviderAuthenticationException ? 'auth_error' : 'failed',
                    'sync_attempts' => ((int) $offer->sync_attempts) + 1,
                    'next_sync_at' => now()->addHours(6),
                ]);
                $this->queueEvent('sync_log', $this->logPayload(
                    $offer,
                    $platform,
                    $exception instanceof ProviderAuthenticationException ? 'auth_error' : 'failed',
                    $exception->getMessage(),
                    $forceMock
                ));
            });

            throw $exception;
        }
    }

    private function queueEvent(string $type, array $payload): void
    {
        PriceSyncOutbox::create([
            'event_id' => (string) Str::uuid(),
            'event_type' => $type,
            'payload' => $payload,
            'status' => 'pending',
            'attempts' => 0,
            'available_at' => now(),
        ]);
    }

    private function logPayload(
        MarketplaceOffer $offer,
        string $platform,
        string $status,
        ?string $errorMessage = null,
        bool $sampleData = false
    ): array {
        $successful = $status === 'success';
        $failed = in_array($status, ['failed', 'auth_error'], true);

        return [
            'product_id' => (int) $offer->product_id,
            'offer_id' => (int) $offer->id,
            'platform' => $platform,
            'total_products' => 1,
            'success_count' => $successful ? 1 : 0,
            'failed_count' => $failed ? 1 : 0,
            'status' => $status,
            'error_message' => $errorMessage,
            'sample_data' => $sampleData,
        ];
    }
}
