<?php

namespace App\Providers;

use App\Contracts\ProductProviderInterface;
use App\Exceptions\ProviderAuthenticationException;
use RuntimeException;

class LazadaProvider implements ProductProviderInterface
{
    public function platform(): string
    {
        return 'lazada';
    }

    public function getNormalizedPrice(array $product): array
    {
        $configured = config('price_sync.providers.lazada');
        if (! $configured['enabled'] || empty($configured['access_token'])) {
            throw new ProviderAuthenticationException('Lazada API is not configured.');
        }

        throw new RuntimeException('Lazada API integration is ready for credentials but endpoint implementation is pending official authorization.');
    }
}
