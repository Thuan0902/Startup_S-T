<?php

namespace App\Models\Mongo;

use LogicException;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Client;
use MongoDB\Collection;

abstract class MongoDocument
{
    private const TYPE_MAP = [
        'root' => 'array',
        'document' => 'array',
        'array' => 'array',
    ];

    protected Collection $collection;

    public function __construct(Client $client)
    {
        $database = config('mongodb.database');

        if (!is_string($database) || trim($database) === '') {
            throw new LogicException('The MONGODB_DATABASE environment variable must be configured.');
        }

        $this->collection = $client->selectCollection($database, static::collectionName());
    }

    abstract protected static function collectionName(): string;

    public function insert(array $fields, bool $withUpdatedAt = true): array
    {
        $now = new UTCDateTime((int) floor(microtime(true) * 1000));
        $timestamps = ['created_at' => $now];

        if ($withUpdatedAt) {
            $timestamps['updated_at'] = $now;
        }

        $document = array_merge($fields, $timestamps);
        $result = $this->collection->insertOne($document);
        $document['_id'] = $result->getInsertedId();

        return $this->normalize($document);
    }

    public function findById(string $id): ?array
    {
        $objectId = $this->objectId($id);

        if ($objectId === null) {
            return null;
        }

        $document = $this->collection->findOne(
            ['_id' => $objectId],
            ['typeMap' => self::TYPE_MAP]
        );

        return $document === null ? null : $this->normalize($document);
    }

    public function page(array $filter = [], int $page = 1, int $perPage = 25): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $cursor = $this->collection->find($filter, [
            'sort' => ['created_at' => -1],
            'skip' => ($page - 1) * $perPage,
            'limit' => $perPage,
            'typeMap' => self::TYPE_MAP,
        ]);
        $items = [];

        foreach ($cursor as $document) {
            $items[] = $this->normalize($document);
        }

        return [
            'items' => $items,
            'total' => $this->collection->countDocuments($filter),
            'page' => $page,
            'per_page' => $perPage,
        ];
    }

    public function all(array $filter = []): array
    {
        $cursor = $this->collection->find($filter, [
            'sort' => ['created_at' => -1],
            'typeMap' => self::TYPE_MAP,
        ]);
        $items = [];

        foreach ($cursor as $document) {
            $items[] = $this->normalize($document);
        }

        return $items;
    }

    public function updateById(string $id, array $fields): bool
    {
        $objectId = $this->objectId($id);

        if ($objectId === null) {
            return false;
        }

        $fields['updated_at'] = new UTCDateTime((int) floor(microtime(true) * 1000));
        $result = $this->collection->updateOne(
            ['_id' => $objectId],
            ['$set' => $fields]
        );

        return $result->getMatchedCount() > 0;
    }

    public function deleteById(string $id): bool
    {
        $objectId = $this->objectId($id);

        if ($objectId === null) {
            return false;
        }

        return $this->collection->deleteOne(['_id' => $objectId])->getDeletedCount() > 0;
    }

    protected function aggregate(array $pipeline): array
    {
        $cursor = $this->collection->aggregate($pipeline, ['typeMap' => self::TYPE_MAP]);
        $documents = [];

        foreach ($cursor as $document) {
            $documents[] = $this->normalize($document);
        }

        return $documents;
    }

    private function normalize(array $document): array
    {
        foreach ($document as $key => $value) {
            if ($key === '_id' && $value instanceof ObjectId) {
                $document[$key] = (string) $value;
            } elseif ($value instanceof UTCDateTime) {
                $document[$key] = $value->toDateTime();
            }
        }

        return $document;
    }

    private function objectId(string $id): ?ObjectId
    {
        if (preg_match('/\A[a-f\d]{24}\z/i', $id) !== 1) {
            return null;
        }

        return new ObjectId($id);
    }
}
