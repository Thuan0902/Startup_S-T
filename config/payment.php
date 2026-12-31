<?php

return [
    'vietqr' => [
        'image_endpoint' => env('VIETQR_IMAGE_ENDPOINT', 'https://img.vietqr.io/image'),
        'templates' => ['compact', 'compact2', 'qr_only', 'print'],
    ],
];
