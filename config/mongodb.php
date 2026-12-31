<?php

return [
    'uri' => env('MONGODB_URI', 'mongodb://127.0.0.1:27017'),
    'database' => env('MONGODB_DATABASE', 'web_affiliate'),
    'options' => [
        'appName' => env('APP_NAME', 'WebAff'),
    ],
];
