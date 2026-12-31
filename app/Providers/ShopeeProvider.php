<?php

namespace App\Providers;

use App\Contracts\ProductProviderInterface;
use App\Exceptions\ProviderAuthenticationException;
use RuntimeException;

class ShopeeProvider implements ProductProviderInterface
{
    public function platform(): string
    {
        return 'shopee';
    }

    public function getNormalizedPrice(array $product): array
    {
        $configured = config('price_sync.providers.shopee');
        if (! $configured['enabled'] || empty($configured['access_token'])) {
            throw new ProviderAuthenticationException('Shopee API is not configured.');
        }

        throw new RuntimeException('Shopee API integration is ready for credentials but endpoint implementation is pending official authorization.');
    }
}
