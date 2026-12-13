<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'transaction_placements')]
class TransactionPlacement
{
    #[ORM\Id]
    #[ORM\Column(name: 'transaction_id', length: 64)]
    private string $transactionId;

    #[ORM\Column(name: 'storage_group', length: 20)]
    private string $storageGroup;

    #[ORM\Column]
    private int $version = 1;

    #[ORM\Column(name: 'replication_status', length: 20)]
    private string $replicationStatus = 'not_required';

    #[ORM\Column(name: 'last_error', type: 'text', nullable: true)]
    private ?string $lastError = null;

    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $updatedAt;

    public function __construct(string $transactionId, string $storageGroup)
    {
        $this->transactionId = $transactionId;
        $this->storageGroup = $storageGroup;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getTransactionId(): string { return $this->transactionId; }
    public function getStorageGroup(): string { return $this->storageGroup; }
    public function getVersion(): int { return $this->version; }
    public function getReplicationStatus(): string { return $this->replicationStatus; }
    public function getLastError(): ?string { return $this->lastError; }

    public function nextVersion(): void
    {
        ++$this->version;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function setReplicationStatus(string $status, ?string $error = null): void
    {
        $this->replicationStatus = $status;
        $this->lastError = $error;
        $this->updatedAt = new \DateTimeImmutable();
    }
}
