<?php

namespace App\Service;

use MongoDB\Client;
use MongoDB\Collection;

class MongoStore
{
    private Collection $collection;

    public function __construct(string $uri, string $databaseName)
    {
        $this->collection = (new Client($uri))->selectCollection($databaseName, 'transactions');
    }

    public function upsert(string $id, array $payload, string $group, int $version): void
    {
        $this->collection->updateOne(
            ['transactionId' => $id],
            ['$set' => [
                'transactionId' => $id,
                'placement' => $group,
                'version' => $version,
                'payload' => $payload,
                'updatedAt' => new \MongoDB\BSON\UTCDateTime(),
            ]],
            ['upsert' => true],
        );
    }

    public function findById(string $id): ?array
    {
        $document = $this->collection->findOne(['transactionId' => $id]);
        if ($document === null) {
            return null;
        }

        $normalized = $this->normalize($document);
        return is_array($normalized) ? $normalized : null;
    }

    /** @return list<array<string, mixed>> */
    public function findAll(): array
    {
        $documents = [];
        foreach ($this->collection->find() as $document) {
            $normalized = $this->normalize($document);
            if (is_array($normalized)) {
                $documents[] = $normalized;
            }
        }

        return $documents;
    }

    public function count(): int
    {
        return $this->collection->countDocuments();
    }

    private function normalize(mixed $value): mixed
    {
        if ($value instanceof \MongoDB\Model\BSONDocument || $value instanceof \MongoDB\Model\BSONArray) {
            $normalized = [];
            foreach ($value as $key => $nested) {
                $normalized[$key] = $this->normalize($nested);
            }
            return $normalized;
        }

        return $value;
    }
}
