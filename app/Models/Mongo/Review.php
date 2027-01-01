<?php

namespace App\Models\Mongo;

class Review extends MongoDocument
{
    protected static function collectionName(): string
    {
        return 'reviews';
    }

    public function forProduct(int $productId, int $page = 1, int $perPage = 10): array
    {
        return $this->page(['product_id' => $productId], $page, $perPage);
    }

    public function averageForProduct(int $productId): array
    {
        $result = $this->aggregate([
            ['$match' => [
                'product_id' => $productId,
                'rating' => ['$exists' => true],
            ]],
            ['$group' => [
                '_id' => null,
                'average_rating' => ['$avg' => '$rating'],
                'total' => ['$sum' => 1],
            ]],
        ]);

        return [
            'average' => isset($result[0]['average_rating']) ? round((float) $result[0]['average_rating'], 1) : 0.0,
            'count' => (int) ($result[0]['total'] ?? 0),
        ];
    }

    public function overallStatistics(): array
    {
        $result = $this->aggregate([
            ['$match' => ['rating' => ['$exists' => true]]],
            ['$group' => [
                '_id' => null,
                'average_rating' => ['$avg' => '$rating'],
                'total' => ['$sum' => 1],
            ]],
        ]);

        return [
            'average' => isset($result[0]['average_rating']) ? round((float) $result[0]['average_rating'], 1) : 0.0,
            'count' => (int) ($result[0]['total'] ?? 0),
        ];
    }

    public function deleteTree(string $reviewId): bool
    {
        $cursor = $this->collection->find(
            ['parent_id' => $reviewId],
            ['projection' => ['_id' => 1]]
        );

        foreach ($cursor as $reply) {
            $this->deleteTree((string) $reply['_id']);
        }

        return $this->deleteById($reviewId);
    }
}
