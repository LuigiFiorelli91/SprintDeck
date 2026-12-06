<?php

declare(strict_types=1);

namespace SprintDeck\Modules\Admin;

use DateTimeImmutable;

interface AdminRepositoryInterface
{
    /**
     * @return array{
     *   kpis: array{
     *     totalSessions: int,
     *     activeSessions: int,
     *     expiredSessions: int,
     *     totalParticipants: int,
     *     totalVotes: int,
     *     unreadContacts: int
     *   },
     *   dailyTrend: list<array{date: string, sessions: int, participants: int, votes: int}>
     * }
     */
    public function getDashboardStats(DateTimeImmutable $now, int $expirationDays): array;

    /**
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function paginateSessions(
        int $page,
        int $pageSize,
        DateTimeImmutable $now,
        int $expirationDays,
        ?string $mode = null,
        ?string $status = null,
        ?string $search = null,
    ): array;

    public function countExpiredSessions(DateTimeImmutable $now, int $expirationDays): int;

    public function cleanupExpiredSessions(DateTimeImmutable $now, int $expirationDays): int;
}
