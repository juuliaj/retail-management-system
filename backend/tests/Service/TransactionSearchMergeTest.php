<?php

namespace App\Tests\Service;

use App\Entity\RetailTransaction;
use App\Entity\TransactionPlacement;
use App\Service\MongoStore;
use App\Service\TransactionSearch;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

final class TransactionSearchMergeTest extends TestCase
{
    public function testAllStoreSearchDeduplicatesByTransactionId(): void
    {
        $postgresRow = new RetailTransaction('shared-id', ['amount' => 10]);
        $placement = new TransactionPlacement('shared-id', 'shared');
        $repository = $this->createMock(\Doctrine\ORM\EntityRepository::class);
        $repository->method('findAll')->willReturn([$postgresRow]);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')->with(RetailTransaction::class)->willReturn($repository);
        $entityManager->method('find')->with(TransactionPlacement::class, 'shared-id')->willReturn($placement);
        $mongoStore = $this->createMock(MongoStore::class);
        $mongoStore->method('findAll')->willReturn([[
            'transactionId' => 'shared-id',
            'placement' => 'shared',
            'version' => 1,
            'payload' => ['amount' => 10],
        ]]);

        $results = (new TransactionSearch($entityManager, $mongoStore))->search('all', '');

        self::assertCount(1, $results);
        self::assertSame('both', $results[0]['source']);
    }

    public function testSearchMatchesEveryTermAcrossFieldsWithoutCaseSensitivity(): void
    {
        $transaction = new RetailTransaction('transaction-id', [
            'City' => 'New York',
            'Region' => 'Northeast',
        ]);
        $placement = new TransactionPlacement('transaction-id', 'postgres_only');
        $repository = $this->createMock(\Doctrine\ORM\EntityRepository::class);
        $repository->method('findAll')->willReturn([$transaction]);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')->with(RetailTransaction::class)->willReturn($repository);
        $entityManager->method('find')->with(TransactionPlacement::class, 'transaction-id')->willReturn($placement);

        $results = (new TransactionSearch($entityManager, $this->createMock(MongoStore::class)))
            ->search('postgres', 'northeast new');

        self::assertCount(1, $results);
        self::assertSame('transaction-id', $results[0]['id']);
    }
}
