<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'replication_jobs')]
class ReplicationJob
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(name: 'transaction_id', length: 64)]
    private string $transactionId;

    #[ORM\Column(name: 'target_version')]
    private int $targetVersion;

    #[ORM\Column(length: 20)]
    private string $status = 'pending';

    #[ORM\Column]
    private int $attempts = 0;

    #[ORM\Column(name: 'last_error', type: 'text', nullable: true)]
    private ?string $lastError = null;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $updatedAt;

    public function __construct(string $transactionId, int $targetVersion)
    {
        $this->transactionId = $transactionId;
        $this->targetVersion = $targetVersion;
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = $this->createdAt;
    }

    public function getId(): ?int { return $this->id; }
    public function getTransactionId(): string { return $this->transactionId; }
    public function getTargetVersion(): int { return $this->targetVersion; }
    public function getStatus(): string { return $this->status; }
    public function getAttempts(): int { return $this->attempts; }
    public function getLastError(): ?string { return $this->lastError; }
    public function getUpdatedAt(): \DateTimeImmutable { return $this->updatedAt; }

    public function complete(): void
    {
        $this->status = 'synced';
        $this->lastError = null;
        $this->updatedAt = new \DateTimeImmutable();
        ++$this->attempts;
    }

    public function fail(string $error): void
    {
        $this->status = 'failed';
        $this->lastError = $error;
        $this->updatedAt = new \DateTimeImmutable();
        ++$this->attempts;
    }
}
