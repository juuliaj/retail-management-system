<?php

namespace App\Service;

use App\Entity\RetailTransaction;
use App\Entity\TransactionPlacement;
use Doctrine\ORM\EntityManagerInterface;

final class TransactionSearch
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly MongoStore $mongoStore,
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function search(string $store, string $query): array
    {
        $results = [];
        if ($store === 'all' || $store === 'postgres') {
            foreach ($this->postgresRows($query) as $row) {
                $results[$row['id']] = $row;
            }
        }

        if ($store === 'all' || $store === 'mongodb') {
            foreach ($this->mongoRows($query) as $row) {
                if (isset($results[$row['id']])) {
                    $results[$row['id']]['source'] = 'both';
                } else {
                    $results[$row['id']] = $row;
                }
            }
        }

        return array_values($results);
    }

    public function get(string $id): ?array
    {
        $placement = $this->entityManager->find(TransactionPlacement::class, $id);
        if ($placement === null) {
            return null;
        }

        $data = null;
        if (Distribution::includesPostgres($placement->getStorageGroup())) {
            $transaction = $this->entityManager->find(RetailTransaction::class, $id);
            $data = $transaction?->getPayload();
        } else {
            $document = $this->mongoStore->findById($id);
            $data = $document['payload'] ?? null;
        }

        if (!is_array($data)) {
            return null;
        }

        return [
            'id' => $id,
            'placement' => $placement->getStorageGroup(),
            'version' => $placement->getVersion(),
            'replicationStatus' => $placement->getReplicationStatus(),
            'lastError' => $placement->getLastError(),
            'data' => $data,
        ];
    }

    /** @return list<array<string, mixed>> */
    private function postgresRows(string $query): array
    {
        $transactions = $this->entityManager->getRepository(RetailTransaction::class)->findAll();
        $results = [];
        foreach ($transactions as $transaction) {
            $placement = $this->entityManager->find(TransactionPlacement::class, $transaction->getTransactionId());
            if ($placement === null || !$this->matches($transaction->getPayload(), $query)) {
                continue;
            }
            $results[] = $this->row(
                $placement,
                $transaction->getPayload(),
                'postgres',
            );
        }

        return $results;
    }

    /** @return list<array<string, mixed>> */
    private function mongoRows(string $query): array
    {
        $results = [];
        foreach ($this->mongoStore->findAll() as $document) {
            $payload = $document['payload'] ?? [];
            $id = (string) ($document['transactionId'] ?? '');
            if ($id === '' || !is_array($payload) || !$this->matches($payload, $query)) {
                continue;
            }
            $placement = $this->entityManager->find(TransactionPlacement::class, $id);
            $results[] = [
                'id' => $id,
                'placement' => $placement?->getStorageGroup() ?? (string) ($document['placement'] ?? Distribution::MONGODB_ONLY),
                'version' => $placement?->getVersion() ?? (int) ($document['version'] ?? 1),
                'replicationStatus' => $placement?->getReplicationStatus() ?? 'synced',
                'lastError' => $placement?->getLastError(),
                'data' => $payload,
                'source' => 'mongodb',
            ];
        }

        return $results;
    }

    private function row(TransactionPlacement $placement, array $payload, string $source): array
    {
        return [
            'id' => $placement->getTransactionId(),
            'placement' => $placement->getStorageGroup(),
            'version' => $placement->getVersion(),
            'replicationStatus' => $placement->getReplicationStatus(),
            'data' => $payload,
            'source' => $source,
        ];
    }

    private function matches(array $payload, string $query): bool
    {
        if ($query === '') {
            return true;
        }

        $content = strtolower(json_encode(
            $payload,
            JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE,
        ) ?: '');
        $terms = preg_split('/\s+/', strtolower(trim($query)), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach ($terms as $term) {
            if (!str_contains($content, $term)) {
                return false;
            }
        }

        return true;
    }
}
