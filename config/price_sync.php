<?php

return [
    'rate_limit_per_minute' => env('PRICE_SYNC_RATE_PER_MINUTE', 60),
    'mock' => [
        'enabled' => env('PRICE_SYNC_MOCK_ENABLED', true),
        'mode' => env('PRICE_SYNC_MOCK_MODE', 'deterministic'),
    ],
    'providers' => [
        'mock' => [
            'enabled' => env('PRICE_SYNC_MOCK_ENABLED', true),
            'class' => App\Providers\MockProductProvider::class,
        ],
        'shopee' => [
            'enabled' => env('SHOPEE_API_ENABLED', false),
            'access_token' => env('SHOPEE_ACCESS_TOKEN'),
            'app_id' => env('SHOPEE_APP_ID'),
            'app_secret' => env('SHOPEE_APP_SECRET'),
            'class' => App\Providers\ShopeeProvider::class,
        ],
        'lazada' => [
            'enabled' => env('LAZADA_API_ENABLED', false),
            'access_token' => env('LAZADA_ACCESS_TOKEN'),
            'app_key' => env('LAZADA_APP_KEY'),
            'app_secret' => env('LAZADA_APP_SECRET'),
            'class' => App\Providers\LazadaProvider::class,
        ],
        'tiktok' => [
            'enabled' => env('TIKTOK_SHOP_API_ENABLED', false),
            'ready' => false,
            'access_token' => env('TIKTOK_SHOP_ACCESS_TOKEN'),
            'app_key' => env('TIKTOK_SHOP_APP_KEY'),
            'app_secret' => env('TIKTOK_SHOP_APP_SECRET'),
            'class' => App\Providers\TikTokShopProvider::class,
        ],
    ],
];
