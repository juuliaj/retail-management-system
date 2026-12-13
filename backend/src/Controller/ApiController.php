<?php

namespace App\Controller;

use App\Entity\ReplicationJob;
use App\Entity\RetailTransaction;
use App\Entity\TransactionPlacement;
use App\Service\MongoStore;
use App\Service\TransactionSearch;
use App\Service\TransactionWriter;
use Doctrine\ORM\EntityManagerInterface;
use JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;

#[Route('/api')]
final class ApiController
{
    private const TRANSACTION_PAGE_SIZE = 10;
    private const REPLICATION_PAGE_SIZE = 10;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly MongoStore $mongoStore,
        private readonly TransactionSearch $search,
        private readonly TransactionWriter $writer,
    ) {
    }

    #[Route('/health', methods: ['GET'])]
    public function health(): JsonResponse
    {
        return new JsonResponse(['status' => 'ok']);
    }

    #[Route('/dashboard', methods: ['GET'])]
    public function dashboard(): JsonResponse
    {
        $placements = $this->entityManager->getRepository(TransactionPlacement::class)->findAll();
        $groups = ['postgres_only' => 0, 'mongodb_only' => 0, 'shared' => 0];
        $statuses = ['pending' => 0, 'synced' => 0, 'failed' => 0];
        foreach ($placements as $placement) {
            ++$groups[$placement->getStorageGroup()];
            $status = $placement->getReplicationStatus();
            if (isset($statuses[$status])) {
                ++$statuses[$status];
            }
        }

        return new JsonResponse([
            'postgresRecords' => $this->entityManager->getRepository(RetailTransaction::class)->count([]),
            'mongodbRecords' => $this->mongoStore->count(),
            'placements' => $groups,
            'replication' => $statuses,
        ]);
    }

    #[Route('/transactions', methods: ['GET'])]
    public function transactions(Request $request): JsonResponse
    {
        $store = (string) $request->query->get('store', 'all');
        if (!in_array($store, ['all', 'postgres', 'mongodb'], true)) {
            return new JsonResponse(['error' => 'store must be all, postgres, or mongodb'], Response::HTTP_BAD_REQUEST);
        }

        $page = $this->requestedPage($request);
        if ($page === null) {
            return new JsonResponse(['error' => 'page must be a positive integer'], Response::HTTP_BAD_REQUEST);
        }

        $results = $this->search->search($store, trim((string) $request->query->get('q', '')));
        return new JsonResponse([
            'items' => array_slice($results, ($page - 1) * self::TRANSACTION_PAGE_SIZE, self::TRANSACTION_PAGE_SIZE),
            'total' => count($results),
            'page' => $page,
            'perPage' => self::TRANSACTION_PAGE_SIZE,
        ]);
    }

    #[Route('/transactions/{id}', methods: ['GET'])]
    public function transaction(string $id): JsonResponse
    {
        $transaction = $this->search->get($id);
        if ($transaction === null) {
            return new JsonResponse(['error' => 'Transaction not found'], Response::HTTP_NOT_FOUND);
        }

        return new JsonResponse($transaction);
    }

    #[Route('/transactions/{id}', methods: ['PUT'])]
    public function update(string $id, Request $request): JsonResponse
    {
        try {
            $body = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return new JsonResponse(['error' => 'Request body must be valid JSON'], Response::HTTP_BAD_REQUEST);
        }

        if (!is_array($body) || array_is_list($body)) {
            return new JsonResponse(['error' => 'Transaction data must be a JSON object'], Response::HTTP_BAD_REQUEST);
        }

        try {
            $placement = $this->writer->update($id, $body);
        } catch (Throwable $error) {
            return new JsonResponse(['error' => $error->getMessage()], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        if ($placement === null) {
            return new JsonResponse(['error' => 'Transaction not found'], Response::HTTP_NOT_FOUND);
        }

        $result = $this->search->get($id);
        return new JsonResponse($result, $placement->getReplicationStatus() === 'failed' ? Response::HTTP_ACCEPTED : Response::HTTP_OK);
    }

    #[Route('/replication/status', methods: ['GET'])]
    public function replicationStatus(Request $request): JsonResponse
    {
        $page = $this->requestedPage($request);
        if ($page === null) {
            return new JsonResponse(['error' => 'page must be a positive integer'], Response::HTTP_BAD_REQUEST);
        }

        $repository = $this->entityManager->getRepository(ReplicationJob::class);
        $total = $repository->count([]);
        $jobs = $repository->findBy([], ['id' => 'DESC'], self::REPLICATION_PAGE_SIZE, ($page - 1) * self::REPLICATION_PAGE_SIZE);
        $items = array_map(static fn (ReplicationJob $job) => [
            'id' => $job->getId(),
            'transactionId' => $job->getTransactionId(),
            'targetVersion' => $job->getTargetVersion(),
            'status' => $job->getStatus(),
            'attempts' => $job->getAttempts(),
            'lastError' => $job->getLastError(),
            'updatedAt' => $job->getUpdatedAt()->format(DATE_ATOM),
        ], $jobs);

        return new JsonResponse([
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'perPage' => self::REPLICATION_PAGE_SIZE,
        ]);
    }

    private function requestedPage(Request $request): ?int
    {
        $page = filter_var($request->query->get('page', '1'), FILTER_VALIDATE_INT);
        return $page !== false && $page > 0 ? $page : null;
    }
}
