<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'retail_transactions')]
class RetailTransaction
{
    #[ORM\Id]
    #[ORM\Column(name: 'transaction_id', length: 64)]
    private string $transactionId;

    #[ORM\Column(type: 'json', options: ['jsonb' => true])]
    private array $payload;

    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $updatedAt;

    public function __construct(string $transactionId, array $payload)
    {
        $this->transactionId = $transactionId;
        $this->payload = $payload;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getTransactionId(): string { return $this->transactionId; }
    public function getPayload(): array { return $this->payload; }

    public function replacePayload(array $payload): void
    {
        $this->payload = $payload;
        $this->updatedAt = new \DateTimeImmutable();
    }
}
