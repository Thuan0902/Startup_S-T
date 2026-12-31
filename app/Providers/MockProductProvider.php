<?php

namespace App\Providers;

use App\Contracts\ProductProviderInterface;
use RuntimeException;

class MockProductProvider implements ProductProviderInterface
{
    public function platform(): string
    {
        return 'mock';
    }

    public function getNormalizedPrice(array $product): array
    {
        $mode = config('price_sync.mock.mode', 'deterministic');

        if ($mode === 'missing') {
            throw new RuntimeException('Mock product was not found on the platform.');
        }

        $seed = (int) ($product['external_product_id'] ?? 1);
        $basePrice = (float) ($product['base_price'] ?? $product['current_price'] ?? 100000);
        $offset = match ($mode) {
            'change' => 5000,
            'invalid' => throw new RuntimeException('Mock provider returned an invalid price.'),
            'error' => throw new RuntimeException('Mock temporary provider error'),
            default => 0,
        };

        $price = $mode === 'unchanged'
            ? $basePrice
            : max(1, $basePrice + (($seed % 3) - 1) * 1000 + $offset);

        if ($price <= 0) {
            throw new RuntimeException('Mock provider returned an invalid price.');
        }

        return [
            'external_product_id' => (string) ($product['external_product_id'] ?? ''),
            'current_price' => round($price, 2),
            'original_price' => round($price * 1.1, 2),
            'currency' => 'VND',
            'product_url' => $product['product_url'] ?? null,
            'affiliate_url' => $product['affiliate_url'] ?? null,
            'sample_data' => true,
        ];
    }
}
