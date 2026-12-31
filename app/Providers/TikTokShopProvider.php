<?php

namespace App\Providers;

use App\Contracts\ProductProviderInterface;
use App\Exceptions\ProviderAuthenticationException;
use RuntimeException;

class TikTokShopProvider implements ProductProviderInterface
{
    public function platform(): string
    {
        return 'tiktok';
    }

    public function getNormalizedPrice(array $product): array
    {
        $configured = config('price_sync.providers.tiktok');
        if (! $configured['enabled'] || empty($configured['access_token'])) {
            throw new ProviderAuthenticationException('TikTok Shop API is not configured.');
        }

        throw new RuntimeException('TikTok Shop API integration is ready for credentials but endpoint implementation is pending official authorization.');
    }
}
