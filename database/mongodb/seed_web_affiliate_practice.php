<?php

require dirname(__DIR__, 2).'/vendor/autoload.php';

$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$database = app(MongoDB\Client::class)->selectDatabase('web_affiliate_mongodb_practice');
$sampleTime = static function (string $value): MongoDB\BSON\UTCDateTime {
    return new MongoDB\BSON\UTCDateTime(new DateTimeImmutable($value));
};

$samples = [
    'reviews' => [
        [
            'product_id' => 102,
            'user_id' => 3,
            'rating' => 4,
            'content' => '[DỮ LIỆU MẪU] Đường may chắc chắn, đúng với hình.',
            'created_at' => $sampleTime('2026-04-12T09:10:00Z'),
            'updated_at' => $sampleTime('2026-04-12T09:10:00Z'),
        ],
        [
            'product_id' => 103,
            'user_id' => 2,
            'rating' => 5,
            'content' => '[DỮ LIỆU MẪU] Món quà đẹp và được đóng gói cẩn thận.',
            'created_at' => $sampleTime('2026-04-13T10:20:00Z'),
            'updated_at' => $sampleTime('2026-04-13T10:20:00Z'),
        ],
        [
            'product_id' => 104,
            'user_id' => 5,
            'rating' => 3,
            'content' => '[DỮ LIỆU MẪU] Chất lượng ổn, giao hàng hơi chậm.',
            'created_at' => $sampleTime('2026-04-14T11:30:00Z'),
            'updated_at' => $sampleTime('2026-04-14T11:30:00Z'),
        ],
        [
            'product_id' => 105,
            'user_id' => 6,
            'rating' => 4,
            'content' => '[DỮ LIỆU MẪU] Sản phẩm hữu ích trong tầm giá.',
            'created_at' => $sampleTime('2026-04-15T12:40:00Z'),
            'updated_at' => $sampleTime('2026-04-15T12:40:00Z'),
        ],
        [
            'product_id' => 106,
            'user_id' => 7,
            'rating' => 5,
            'content' => '[DỮ LIỆU MẪU] Mẫu mã đẹp và dễ sử dụng.',
            'created_at' => $sampleTime('2026-04-16T08:10:00Z'),
            'updated_at' => $sampleTime('2026-04-16T08:10:00Z'),
        ],
        [
            'product_id' => 107,
            'user_id' => 8,
            'rating' => 2,
            'content' => '[DỮ LIỆU MẪU] Kích thước nhỏ hơn mong đợi.',
            'created_at' => $sampleTime('2026-04-17T09:20:00Z'),
            'updated_at' => $sampleTime('2026-04-17T09:20:00Z'),
        ],
        [
            'product_id' => 108,
            'user_id' => 9,
            'rating' => 4,
            'content' => '[DỮ LIỆU MẪU] Chất liệu phù hợp với giá bán.',
            'created_at' => $sampleTime('2026-04-18T10:30:00Z'),
            'updated_at' => $sampleTime('2026-04-18T10:30:00Z'),
        ],
        [
            'product_id' => 109,
            'user_id' => 10,
            'rating' => 3,
            'content' => '[DỮ LIỆU MẪU] Sản phẩm dùng được, giao hàng bình thường.',
            'created_at' => $sampleTime('2026-04-19T11:40:00Z'),
            'updated_at' => $sampleTime('2026-04-19T11:40:00Z'),
        ],
        [
            'product_id' => 110,
            'user_id' => 11,
            'rating' => 5,
            'content' => '[DỮ LIỆU MẪU] Đúng màu và đóng gói tốt.',
            'created_at' => $sampleTime('2026-04-20T12:50:00Z'),
            'updated_at' => $sampleTime('2026-04-20T12:50:00Z'),
        ],
        [
            'product_id' => 111,
            'user_id' => 12,
            'rating' => 4,
            'content' => '[DỮ LIỆU MẪU] Thiết kế tiện dụng và dễ bảo quản.',
            'created_at' => $sampleTime('2026-04-21T13:00:00Z'),
            'updated_at' => $sampleTime('2026-04-21T13:00:00Z'),
        ],
    ],
    'comments' => [
        [
            'post_id' => 202,
            'user_id' => 1,
            'content' => '[DỮ LIỆU MẪU] Cảm ơn bài viết, phần so sánh rất rõ.',
            'created_at' => $sampleTime('2026-04-12T08:00:00Z'),
            'updated_at' => $sampleTime('2026-04-12T08:00:00Z'),
        ],
        [
            'post_id' => 203,
            'user_id' => 3,
            'content' => '[DỮ LIỆU MẪU] Tôi muốn xem thêm lựa chọn màu sắc.',
            'created_at' => $sampleTime('2026-04-13T09:15:00Z'),
            'updated_at' => $sampleTime('2026-04-13T09:15:00Z'),
        ],
        [
            'post_id' => 204,
            'user_id' => 5,
            'content' => '[DỮ LIỆU MẪU] Gợi ý này phù hợp để mua làm quà.',
            'created_at' => $sampleTime('2026-04-14T10:30:00Z'),
            'updated_at' => $sampleTime('2026-04-14T10:30:00Z'),
        ],
        [
            'post_id' => 205,
            'user_id' => 6,
            'content' => '[DỮ LIỆU MẪU] Mong có thêm thông tin về kích cỡ.',
            'created_at' => $sampleTime('2026-04-15T11:45:00Z'),
            'updated_at' => $sampleTime('2026-04-15T11:45:00Z'),
        ],
        [
            'post_id' => 206,
            'user_id' => 7,
            'content' => '[DỮ LIỆU MẪU] Bài viết có thông tin dễ theo dõi.',
            'created_at' => $sampleTime('2026-04-16T08:15:00Z'),
            'updated_at' => $sampleTime('2026-04-16T08:15:00Z'),
        ],
        [
            'post_id' => 207,
            'user_id' => 8,
            'content' => '[DỮ LIỆU MẪU] Tôi sẽ tham khảo thêm các sản phẩm này.',
            'created_at' => $sampleTime('2026-04-17T09:25:00Z'),
            'updated_at' => $sampleTime('2026-04-17T09:25:00Z'),
        ],
        [
            'post_id' => 208,
            'user_id' => 9,
            'content' => '[DỮ LIỆU MẪU] Phần nêu ưu nhược điểm hữu ích.',
            'created_at' => $sampleTime('2026-04-18T10:35:00Z'),
            'updated_at' => $sampleTime('2026-04-18T10:35:00Z'),
        ],
        [
            'post_id' => 209,
            'user_id' => 10,
            'content' => '[DỮ LIỆU MẪU] Mong có thêm gợi ý trong tầm giá thấp.',
            'created_at' => $sampleTime('2026-04-19T11:45:00Z'),
            'updated_at' => $sampleTime('2026-04-19T11:45:00Z'),
        ],
        [
            'post_id' => 210,
            'user_id' => 11,
            'content' => '[DỮ LIỆU MẪU] Cảm ơn đã chia sẻ kinh nghiệm.',
            'created_at' => $sampleTime('2026-04-20T12:55:00Z'),
            'updated_at' => $sampleTime('2026-04-20T12:55:00Z'),
        ],
        [
            'post_id' => 211,
            'user_id' => 12,
            'content' => '[DỮ LIỆU MẪU] Bài viết giúp tôi chọn được sản phẩm phù hợp.',
            'created_at' => $sampleTime('2026-04-21T13:05:00Z'),
            'updated_at' => $sampleTime('2026-04-21T13:05:00Z'),
        ],
    ],
    'user_activities' => [
        [
            'user_id' => 2,
            'activity' => 'review_create',
            'product_id' => 102,
            'created_at' => $sampleTime('2026-04-12T09:05:00Z'),
        ],
        [
            'user_id' => 5,
            'activity' => 'post_view',
            'post_id' => 203,
            'created_at' => $sampleTime('2026-04-14T10:00:00Z'),
        ],
        [
            'user_id' => 6,
            'activity' => 'product_view',
            'product_id' => 105,
            'created_at' => $sampleTime('2026-04-15T12:30:00Z'),
        ],
        [
            'user_id' => 7,
            'activity' => 'review_create',
            'product_id' => 106,
            'created_at' => $sampleTime('2026-04-16T08:05:00Z'),
        ],
        [
            'user_id' => 8,
            'activity' => 'post_view',
            'post_id' => 207,
            'created_at' => $sampleTime('2026-04-17T09:00:00Z'),
        ],
        [
            'user_id' => 9,
            'activity' => 'comment_create',
            'post_id' => 208,
            'created_at' => $sampleTime('2026-04-18T10:20:00Z'),
        ],
        [
            'user_id' => 10,
            'activity' => 'product_view',
            'product_id' => 109,
            'created_at' => $sampleTime('2026-04-19T11:30:00Z'),
        ],
        [
            'user_id' => 11,
            'activity' => 'post_view',
            'post_id' => 210,
            'created_at' => $sampleTime('2026-04-20T12:40:00Z'),
        ],
        [
            'user_id' => 12,
            'activity' => 'review_create',
            'product_id' => 110,
            'created_at' => $sampleTime('2026-04-21T13:50:00Z'),
        ],
        [
            'user_id' => 13,
            'activity' => 'product_view',
            'product_id' => 111,
            'created_at' => $sampleTime('2026-04-22T14:00:00Z'),
        ],
    ],
];

foreach ($samples as $collectionName => $documents) {
    $collection = $database->selectCollection($collectionName);

    // Đánh dấu các document đã có trong database thực hành, không sửa database ứng dụng.
    $collection->updateMany(
        ['sample_data' => ['$ne' => true]],
        ['$set' => ['sample_data' => true, 'data_source' => 'synthetic_practice_data']]
    );

    $count = $collection->countDocuments();

    foreach ($documents as $index => $document) {
        if ($count >= 10) {
            break;
        }

        $practiceKey = "{$collectionName}-presentation-".($index + 1);
        if ($collection->countDocuments(['practice_key' => $practiceKey]) > 0) {
            continue;
        }

        $collection->insertOne(array_merge($document, [
            'sample_data' => true,
            'data_source' => 'synthetic_practice_data',
            'practice_key' => $practiceKey,
        ]));
        $count++;
    }

    $finalCount = $collection->countDocuments();
    printf("%s: %d documents (all marked as synthetic practice data).\n", $collectionName, $finalCount);
}

echo "Practice database: {$database->getDatabaseName()}\n";
