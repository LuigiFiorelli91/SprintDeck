<?php

declare(strict_types=1);

namespace SprintDeck\Modules\Admin;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use SprintDeck\Common\ClockInterface;
use SprintDeck\Common\Exception\AppException;
use SprintDeck\Common\JsonResponder;
use SprintDeck\Config\AppConfig;
use SprintDeck\Modules\Audit\AuditRepository;
use SprintDeck\Modules\Contact\ContactRepositoryInterface;

final readonly class AdminDashboardController
{
    public function __construct(
        private AdminRepositoryInterface $adminRepo,
        private ContactRepositoryInterface $contacts,
        private AppConfig $config,
        private ClockInterface $clock,
        private ?AuditRepository $audit = null,
    ) {
    }

    public function dashboard(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $stats = $this->adminRepo->getDashboardStats(
            $this->clock->now(),
            $this->config->sessionExpirationDays,
            $this->config->offlineTimeoutSeconds,
        );

        return JsonResponder::ok($request, $response, $stats);
    }

    public function sessions(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        [$page, $pageSize] = $this->paginationParams($request);
        $query = $request->getQueryParams();
        $mode = is_string($query['mode'] ?? null) ? trim($query['mode']) : null;
        $status = is_string($query['status'] ?? null) ? trim($query['status']) : null;
        $search = is_string($query['q'] ?? null) ? trim($query['q']) : null;

        $result = $this->adminRepo->paginateSessions(
            $page,
            $pageSize,
            $this->clock->now(),
            $this->config->sessionExpirationDays,
            $mode,
            $status,
            $search,
            $this->config->offlineTimeoutSeconds,
        );

        return $this->paginatedResponse($request, $response, $result['items'], $result['total'], $page, $pageSize);
    }

    /**
     * @param array<string, string> $args
     */
    public function sessionDetail(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $id = $this->requirePositiveInt($args['id'] ?? '', 'id');
        $detail = $this->adminRepo->getSessionDetail(
            $id,
            $this->clock->now(),
            $this->config->sessionExpirationDays,
            $this->config->offlineTimeoutSeconds,
        );

        if ($detail === null) {
            throw new AppException(404, 'RESOURCE_NOT_FOUND', 'Session not found.');
        }

        return JsonResponder::ok($request, $response, $detail);
    }

    public function cleanupSessions(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $deletedCount = $this->adminRepo->cleanupExpiredSessions($this->clock->now(), $this->config->sessionExpirationDays);
        $this->audit?->record('admin.sessions_cleanup', 'admin', $this->config->adminUsername, null, $this->clientIp($request), [
            'deletedCount' => $deletedCount,
        ]);

        return JsonResponder::ok($request, $response, ['deletedCount' => $deletedCount]);
    }

    public function contacts(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        [$page, $pageSize] = $this->paginationParams($request);
        $query = $request->getQueryParams();
        $status = is_string($query['status'] ?? null) ? trim($query['status']) : null;

        $result = $this->contacts->paginate($page, $pageSize, $status);

        return $this->paginatedResponse($request, $response, $result['items'], $result['total'], $page, $pageSize);
    }

    /**
     * @param array<string, string> $args
     */
    public function updateContactStatus(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $id = $this->requirePositiveInt($args['id'] ?? '', 'id');
        $raw = (string) $request->getBody();
        try {
            $decoded = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new AppException(400, 'BAD_REQUEST', 'Request body must be valid JSON.');
        }

        $status = is_array($decoded) && is_string($decoded['status'] ?? null) ? trim($decoded['status']) : '';
        if (!in_array($status, ['unread', 'read', 'archived'], true)) {
            throw new AppException(422, 'VALIDATION_ERROR', 'Validation failed.', [
                ['field' => 'status', 'reason' => 'Status must be unread, read, or archived.'],
            ]);
        }

        if (!$this->contacts->updateStatus($id, $status)) {
            throw new AppException(404, 'RESOURCE_NOT_FOUND', 'Contact message not found.');
        }

        return JsonResponder::ok($request, $response, ['id' => $id, 'status' => $status]);
    }

    /**
     * @param array<string, string> $args
     */
    public function deleteContact(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $id = $this->requirePositiveInt($args['id'] ?? '', 'id');
        if (!$this->contacts->delete($id)) {
            throw new AppException(404, 'RESOURCE_NOT_FOUND', 'Contact message not found.');
        }

        $this->audit?->record('admin.contact_deleted', 'admin', $this->config->adminUsername, null, $this->clientIp($request), [
            'contactId' => $id,
        ]);

        return JsonResponder::ok($request, $response, ['deleted' => true, 'id' => $id]);
    }

    public function auditLogs(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        [$page, $pageSize] = $this->paginationParams($request);
        $query = $request->getQueryParams();
        $eventType = is_string($query['eventType'] ?? null) ? trim($query['eventType']) : null;

        if ($this->audit === null) {
            return $this->paginatedResponse($request, $response, [], 0, $page, $pageSize);
        }

        $result = $this->audit->paginate($page, $pageSize, $eventType);

        return $this->paginatedResponse($request, $response, $result['items'], $result['total'], $page, $pageSize);
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function paginationParams(ServerRequestInterface $request): array
    {
        $query = $request->getQueryParams();
        $page = is_string($query['page'] ?? null) && ctype_digit($query['page']) ? max(1, (int) $query['page']) : 1;
        $pageSize = is_string($query['pageSize'] ?? null) && ctype_digit($query['pageSize'])
            ? min(100, max(1, (int) $query['pageSize']))
            : 20;

        return [$page, $pageSize];
    }

    /**
     * @param list<array<string, mixed>> $items
     */
    private function paginatedResponse(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $items,
        int $total,
        int $page,
        int $pageSize,
    ): ResponseInterface {
        $totalPages = $total === 0 ? 0 : (int) ceil($total / $pageSize);

        return JsonResponder::ok($request, $response, $items, 200, [
            'page' => $page,
            'pageSize' => $pageSize,
            'totalItems' => $total,
            'totalPages' => $totalPages,
            'hasNext' => $page < $totalPages,
        ]);
    }

    private function requirePositiveInt(string $raw, string $field): int
    {
        if (!ctype_digit($raw) || (int) $raw <= 0) {
            throw new AppException(400, 'BAD_REQUEST', sprintf('Invalid integer for %s.', $field));
        }

        return (int) $raw;
    }

    private function clientIp(ServerRequestInterface $request): string
    {
        $params = $request->getServerParams();
        $ip = $params['REMOTE_ADDR'] ?? '127.0.0.1';

        return is_string($ip) && $ip !== '' ? $ip : '127.0.0.1';
    }
}
