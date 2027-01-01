<?php

namespace App\Models\Mongo;

class MongoComment extends MongoDocument
{
    protected static function collectionName(): string
    {
        return 'comments';
    }

    public function forPost(int $postId, int $page = 1, int $perPage = 50): array
    {
        return $this->page(['post_id' => $postId], $page, $perPage);
    }

    public function deleteTree(string $commentId): bool
    {
        $cursor = $this->collection->find(
            ['parent_id' => $commentId],
            ['projection' => ['_id' => 1]]
        );

        foreach ($cursor as $reply) {
            $this->deleteTree((string) $reply['_id']);
        }

        return $this->deleteById($commentId);
    }
}
