<?php

namespace App\Services;

use MongoDB\BSON\UTCDateTime;
use MongoDB\Client;
use Illuminate\Support\Str;

class PriceSyncStore
{
    private \MongoDB\Database $database;

    public function __construct(Client $client)
    {
        $databaseName = config('mongodb.database');
        $this->database = $client->selectDatabase($databaseName);
    }

    public function insertHistory(array $data): void
    {
        $eventId = (string) ($data['event_id'] ?? Str::uuid());
        $data['event_id'] = $eventId;
        $data['recorded_at'] = new UTCDateTime((int) floor(microtime(true) * 1000));
        $this->database->selectCollection('price_histories')->updateOne(
            ['event_id' => $eventId],
            ['$setOnInsert' => $data],
            ['upsert' => true]
        );
    }

    public function insertLog(array $data): void
    {
        $eventId = (string) ($data['event_id'] ?? Str::uuid());
        $data['event_id'] = $eventId;
        $now = new UTCDateTime((int) floor(microtime(true) * 1000));
        $data['started_at'] ??= $now;
        $data['finished_at'] = $now;
        $this->database->selectCollection('price_sync_logs')->updateOne(
            ['event_id' => $eventId],
            ['$setOnInsert' => $data],
            ['upsert' => true]
        );
    }

    public function startRun(array $data): string
    {
        $now = new UTCDateTime((int) floor(microtime(true) * 1000));
        $data['started_at'] = $now;
        $data['status'] = 'running';
        $result = $this->database->selectCollection('price_sync_runs')->insertOne($data);

        return (string) $result->getInsertedId();
    }

    public function finishRun(string $runId, array $data): void
    {
        $this->database->selectCollection('price_sync_runs')->updateOne(
            ['_id' => new \MongoDB\BSON\ObjectId($runId)],
            ['$set' => array_merge($data, [
                'finished_at' => new UTCDateTime((int) floor(microtime(true) * 1000)),
            ])]
        );
    }

    public function dashboardStats(): array
    {
        $runs = $this->database->selectCollection('price_sync_runs');
        $latest = $runs->findOne([], [
            'sort' => ['started_at' => -1],
            'typeMap' => ['root' => 'array', 'document' => 'array', 'array' => 'array'],
        ]);
        $logs = $this->database->selectCollection('price_sync_logs');

        $successful = $logs->countDocuments(['status' => 'success']);
        $failed = $logs->countDocuments(['status' => ['$in' => ['failed', 'auth_error']]]);
        $changes = $this->database->selectCollection('price_histories')->countDocuments();

        return [
            'latest_run' => $latest === null ? null : $this->normalize($latest),
            'successful' => $successful,
            'failed' => $failed,
            'price_changes' => $changes,
        ];
    }

    public function histories(array $filters = [], int $limit = 50): array
    {
        $filter = [];
        if (! empty($filters['platform'])) {
            $filter['platform'] = $filters['platform'];
        }
        if (! empty($filters['product_id'])) {
            $filter['product_id'] = (int) $filters['product_id'];
        }

        $cursor = $this->database->selectCollection('price_histories')->find(
            $filter,
            [
                'sort' => ['recorded_at' => -1],
                'limit' => $limit,
                'typeMap' => ['root' => 'array', 'document' => 'array', 'array' => 'array'],
            ]
        );

        return array_map(fn ($item) => $this->normalize($item), iterator_to_array($cursor));
    }

    public function logs(array $filters = [], int $limit = 50): array
    {
        $filter = [];
        if (! empty($filters['platform'])) {
            $filter['platform'] = $filters['platform'];
        }
        if (! empty($filters['status'])) {
            $filter['status'] = $filters['status'];
        }

        $cursor = $this->database->selectCollection('price_sync_logs')->find(
            $filter,
            [
                'sort' => ['finished_at' => -1],
                'limit' => $limit,
                'typeMap' => ['root' => 'array', 'document' => 'array', 'array' => 'array'],
            ]
        );

        return array_map(fn ($item) => $this->normalize($item), iterator_to_array($cursor));
    }

    public function ensureIndexes(): void
    {
        $this->database->selectCollection('price_histories')->createIndex(
            ['event_id' => 1],
            ['unique' => true, 'sparse' => true]
        );
        $this->database->selectCollection('price_histories')->createIndex(
            ['product_id' => 1, 'platform' => 1, 'recorded_at' => -1]
        );
        $this->database->selectCollection('price_sync_logs')->createIndex(
            ['event_id' => 1],
            ['unique' => true, 'sparse' => true]
        );
        $this->database->selectCollection('price_sync_logs')->createIndex(
            ['platform' => 1, 'finished_at' => -1]
        );
        $this->database->selectCollection('price_sync_runs')->createIndex(
            ['started_at' => -1]
        );
    }

    private function normalize(array $document): array
    {
        foreach ($document as $key => $value) {
            if ($value instanceof \MongoDB\BSON\UTCDateTime) {
                $document[$key] = $value->toDateTime();
            } elseif ($value instanceof \MongoDB\BSON\ObjectId) {
                $document[$key] = (string) $value;
            }
        }

        return $document;
    }
}
