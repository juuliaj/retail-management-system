<?php

namespace App\Service;

use App\Entity\ReplicationJob;
use App\Entity\RetailTransaction;
use App\Entity\TransactionPlacement;
use Doctrine\ORM\EntityManagerInterface;
use Throwable;

final class TransactionWriter
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly MongoStore $mongoStore,
    ) {
    }

    public function create(string $id, array $payload, string $group): TransactionPlacement
    {
        $placement = new TransactionPlacement($id, $group);
        $this->entityManager->persist($placement);

        if (Distribution::includesPostgres($group)) {
            $this->entityManager->persist(new RetailTransaction($id, $payload));
        }

        if ($group === Distribution::SHARED) {
            $placement->setReplicationStatus('pending');
            $job = new ReplicationJob($id, $placement->getVersion());
            $this->entityManager->persist($job);
            $this->entityManager->flush();
            $this->runJob($job, $placement);
        } else {
            $this->entityManager->flush();
            if ($group === Distribution::MONGODB_ONLY) {
                try {
                    $this->mongoStore->upsert($id, $payload, $group, $placement->getVersion());
                } catch (Throwable $error) {
                    $placement->setReplicationStatus('failed', $error->getMessage());
                    $this->entityManager->flush();
                }
            }
        }

        return $placement;
    }

    public function update(string $id, array $payload): ?TransactionPlacement
    {
        $placement = $this->entityManager->find(TransactionPlacement::class, $id);
        if ($placement === null) {
            return null;
        }

        $group = $placement->getStorageGroup();
        if (Distribution::includesPostgres($group)) {
            $transaction = $this->entityManager->find(RetailTransaction::class, $id);
            if ($transaction === null) {
                throw new \LogicException("PostgreSQL payload missing for transaction {$id}.");
            }
            $transaction->replacePayload($payload);
        }

        $placement->nextVersion();
        $placement->setReplicationStatus('not_required');

        if ($group === Distribution::SHARED) {
            $placement->setReplicationStatus('pending');
            $job = new ReplicationJob($id, $placement->getVersion());
            $this->entityManager->persist($job);
            $this->entityManager->flush();
            $this->runJob($job, $placement);
        } elseif ($group === Distribution::MONGODB_ONLY) {
            $this->entityManager->flush();
            try {
                $this->mongoStore->upsert($id, $payload, $group, $placement->getVersion());
            } catch (Throwable $error) {
                $placement->setReplicationStatus('failed', $error->getMessage());
                $this->entityManager->flush();
                throw $error;
            }
        } else {
            $this->entityManager->flush();
        }

        return $placement;
    }

    /** @return int number of jobs attempted */
    public function retryFailed(): int
    {
        $jobs = $this->entityManager->getRepository(ReplicationJob::class)
            ->findBy(['status' => ['pending', 'failed']], ['id' => 'ASC']);

        foreach ($jobs as $job) {
            $placement = $this->entityManager->find(TransactionPlacement::class, $job->getTransactionId());
            if ($placement !== null) {
                $this->runJob($job, $placement);
            }
        }

        return count($jobs);
    }

    private function runJob(ReplicationJob $job, TransactionPlacement $placement): void
    {
        $transaction = $this->entityManager->find(RetailTransaction::class, $job->getTransactionId());
        if ($transaction === null) {
            $message = "PostgreSQL payload missing for shared transaction {$job->getTransactionId()}.";
            $job->fail($message);
            $placement->setReplicationStatus('failed', $message);
            $this->entityManager->flush();
            return;
        }

        try {
            $this->mongoStore->upsert(
                $job->getTransactionId(),
                $transaction->getPayload(),
                Distribution::SHARED,
                $placement->getVersion(),
            );
            $job->complete();
            $placement->setReplicationStatus('synced');
        } catch (Throwable $error) {
            $job->fail($error->getMessage());
            $placement->setReplicationStatus('failed', $error->getMessage());
        }

        $this->entityManager->flush();
    }
}
