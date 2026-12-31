<?php

namespace App\Models\Mongo;

class UserActivity extends MongoDocument
{
    protected static function collectionName(): string
    {
        return 'user_activities';
    }

    public function record(int $userId, string $activity, ?int $productId = null, ?int $postId = null): array
    {
        $document = [
            'user_id' => $userId,
            'activity' => $activity,
        ];

        if ($productId !== null) {
            $document['product_id'] = $productId;
        }

        if ($postId !== null) {
            $document['post_id'] = $postId;
        }

        return $this->insert($document, false);
    }

    public function forUser(int $userId, int $page = 1, int $perPage = 25): array
    {
        return $this->page(['user_id' => $userId], $page, $perPage);
    }

    public function statistics(array $filter = []): array
    {
        $pipeline = [];

        if ($filter !== []) {
            $pipeline[] = ['$match' => $filter];
        }

        $pipeline[] = ['$group' => [
            '_id' => '$activity',
            'total' => ['$sum' => 1],
        ]];
        $pipeline[] = ['$sort' => ['total' => -1]];

        return $this->aggregate($pipeline);
    }
}
