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
}
