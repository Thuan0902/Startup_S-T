<?php

require dirname(__DIR__, 2).'/vendor/autoload.php';

$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$database = app(MongoDB\Client::class)->selectDatabase('web_affiliate_tiktok_practice');
$sampleTime = static function (string $value): MongoDB\BSON\UTCDateTime {
    return new MongoDB\BSON\UTCDateTime(new DateTimeImmutable($value));
};

$snapshotCollection = $database->selectCollection('product_rating_snapshots');
$snapshot = [
    'product_id' => 900001,
    'platform' => 'tiktok_shop',
    'external_product_id' => 'SAMPLE_TIKTOK_PRODUCT_ID',
    'product_url' => 'https://example.invalid/tiktok-shop-product',
    'region' => 'VN',
    'rating_average' => 4.8,
    'total_reviews' => 1250,
    'latest_reviews' => [
        [
            'review_id' => 'SAMPLE_REVIEW_01',
            'rating' => 5,
            'content' => '[DỮ LIỆU MẪU] Sản phẩm phù hợp với mô tả.',
            'created_at' => $sampleTime('2026-10-30T08:15:00+07:00'),
        ],
        [
            'review_id' => 'SAMPLE_REVIEW_02',
            'rating' => 5,
            'content' => '[DỮ LIỆU MẪU] Đóng gói cẩn thận, giao hàng nhanh.',
            'created_at' => $sampleTime('2026-10-29T14:20:00+07:00'),
        ],
        [
            'review_id' => 'SAMPLE_REVIEW_03',
            'rating' => 4,
            'content' => '[DỮ LIỆU MẪU] Chất lượng tốt trong tầm giá.',
            'created_at' => $sampleTime('2026-10-28T19:40:00+07:00'),
        ],
        [
            'review_id' => 'SAMPLE_REVIEW_04',
            'rating' => 5,
            'content' => '[DỮ LIỆU MẪU] Màu sắc đúng như hình minh họa.',
            'created_at' => $sampleTime('2026-10-27T10:05:00+07:00'),
        ],
        [
            'review_id' => 'SAMPLE_REVIEW_05',
            'rating' => 3,
            'content' => '[DỮ LIỆU MẪU] Sản phẩm ổn, thời gian giao hàng hơi lâu.',
            'created_at' => $sampleTime('2026-10-26T16:30:00+07:00'),
        ],
    ],
    'last_synced_at' => $sampleTime('2026-10-30T08:30:00+07:00'),
    'sync_status' => 'sample',
    'sample_data' => true,
    'data_source' => 'synthetic_practice_data',
];

if ($snapshotCollection->countDocuments() === 0) {
    $snapshotCollection->insertOne($snapshot);
    echo "Inserted one synthetic sample snapshot.\n";
} else {
    echo "Snapshot collection is not empty; left existing documents unchanged.\n";
}

$logCollection = $database->selectCollection('product_review_sync_logs');
$log = [
    'product_id' => 900001,
    'platform' => 'tiktok_shop',
    'status' => 'sample',
    'message' => 'DỮ LIỆU MẪU — chưa gọi TikHub API.',
    'reviews_count' => 5,
    'synced_at' => $sampleTime('2026-10-30T08:30:00+07:00'),
    'sample_data' => true,
    'data_source' => 'synthetic_practice_data',
];

if ($logCollection->countDocuments() === 0) {
    $logCollection->insertOne($log);
    echo "Inserted one synthetic sample sync log.\n";
} else {
    echo "Sync-log collection is not empty; left existing documents unchanged.\n";
}

echo "Practice database: {$database->getDatabaseName()}\n";
