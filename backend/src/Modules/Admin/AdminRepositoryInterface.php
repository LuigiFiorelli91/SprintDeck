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
     *     liveOnlineParticipants: int,
     *     totalRounds: int,
     *     acceptedRounds: int,
     *     totalVotes: int,
     *     avgParticipantsPerSession: float,
     *     avgVotesPerSession: float,
     *     sessionsLast7Days: int,
     *     votesLast7Days: int,
     *     unreadContacts: int
     *   },
     *   modeBreakdown: array{simplified: int, complete: int},
     *   deckBreakdown: list<array{deckType: string, count: int}>,
     *   emailHealth: array{sent: int, failed: int},
     *   recentSessions: list<array<string, mixed>>,
     *   dailyTrend: list<array{date: string, sessions: int, participants: int, votes: int}>
     * }
     */
    public function getDashboardStats(
        DateTimeImmutable $now,
        int $expirationDays,
        int $offlineTimeoutSeconds = 15,
    ): array;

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
        int $offlineTimeoutSeconds = 15,
    ): array;

    /**
     * @return array<string, mixed>|null
     */
    public function getSessionDetail(
        int $sessionId,
        DateTimeImmutable $now,
        int $expirationDays,
        int $offlineTimeoutSeconds = 15,
    ): ?array;

    public function countExpiredSessions(DateTimeImmutable $now, int $expirationDays): int;

    public function cleanupExpiredSessions(DateTimeImmutable $now, int $expirationDays): int;
}
