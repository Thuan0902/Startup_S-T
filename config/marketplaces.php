<?php

return [
    // Add only marketplaces for which you have API/feed permission.
    'allowed' => array_filter(explode(',', env('MARKETPLACE_ALLOWED', 'tiktok,shopee,lazada,tiki,other'))),
    // Endpoint must return the normalized payload documented in MARKETPLACE_SYNC.md.
    'catalog_endpoint' => env('MARKETPLACE_CATALOG_ENDPOINT'),
    'api_token' => env('MARKETPLACE_API_TOKEN'),
];
