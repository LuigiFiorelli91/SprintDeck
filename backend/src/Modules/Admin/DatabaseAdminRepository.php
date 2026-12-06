<?php

declare(strict_types=1);

namespace SprintDeck\Modules\Admin;

use DateInterval;
use DateTimeImmutable;
use PDO;
use SprintDeck\Common\Database;

final readonly class DatabaseAdminRepository implements AdminRepositoryInterface
{
    public function __construct(private Database $database)
    {
    }

    public function getDashboardStats(DateTimeImmutable $now, int $expirationDays): array
    {
        $pdo = $this->database->pdo();
        $cutoff = $now->sub(new DateInterval('P' . $expirationDays . 'D'))->format('Y-m-d H:i:s.u');

        $totalSessions = $this->scalarInt($pdo, 'SELECT COUNT(*) FROM sessions');

        $expStmt = $pdo->prepare('SELECT COUNT(*) FROM sessions WHERE last_activity_at < :cutoff');
        $expStmt->execute(['cutoff' => $cutoff]);
        $expiredSessions = (int) $expStmt->fetchColumn();
        $activeSessions = max(0, $totalSessions - $expiredSessions);

        $totalParticipants = $this->scalarInt($pdo, 'SELECT COUNT(*) FROM participants');
        $totalVotes = $this->scalarInt($pdo, 'SELECT COUNT(*) FROM votes');
        $unreadContacts = $this->scalarInt($pdo, "SELECT COUNT(*) FROM contact_messages WHERE status = 'unread'");

        $since30d = $now->sub(new DateInterval('P30D'))->format('Y-m-d 00:00:00.000000');

        $sessionsByDay = $this->countByDay($pdo, 'sessions', $since30d);
        $participantsByDay = $this->countByDay($pdo, 'participants', $since30d);
        $votesByDay = $this->countByDay($pdo, 'votes', $since30d);

        $dailyTrend = [];
        for ($i = 29; $i >= 0; $i--) {
            $day = $now->sub(new DateInterval('P' . $i . 'D'))->format('Y-m-d');
            $dailyTrend[] = [
                'date' => $day,
                'sessions' => $sessionsByDay[$day] ?? 0,
                'participants' => $participantsByDay[$day] ?? 0,
                'votes' => $votesByDay[$day] ?? 0,
            ];
        }

        return [
            'kpis' => [
                'totalSessions' => $totalSessions,
                'activeSessions' => $activeSessions,
                'expiredSessions' => $expiredSessions,
                'totalParticipants' => $totalParticipants,
                'totalVotes' => $totalVotes,
                'unreadContacts' => $unreadContacts,
            ],
            'dailyTrend' => $dailyTrend,
        ];
    }

    public function paginateSessions(
        int $page,
        int $pageSize,
        DateTimeImmutable $now,
        int $expirationDays,
        ?string $mode = null,
        ?string $status = null,
        ?string $search = null,
    ): array {
        $pdo = $this->database->pdo();
        $cutoff = $now->sub(new DateInterval('P' . $expirationDays . 'D'))->format('Y-m-d H:i:s.u');

        $conditions = [];
        $params = [];

        if ($mode !== null && in_array($mode, ['simplified', 'complete'], true)) {
            $conditions[] = 's.mode = :mode';
            $params['mode'] = $mode;
        }
        if ($status === 'active') {
            $conditions[] = 's.last_activity_at >= :cutoff';
            $params['cutoff'] = $cutoff;
        } elseif ($status === 'expired') {
            $conditions[] = 's.last_activity_at < :cutoff';
            $params['cutoff'] = $cutoff;
        }
        if ($search !== null && trim($search) !== '') {
            $conditions[] = 's.title LIKE :search';
            $params['search'] = '%' . trim($search) . '%';
        }

        $where = $conditions !== [] ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM sessions s {$where}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = ($page - 1) * $pageSize;
        $stmt = $pdo->prepare(
            "SELECT s.id, s.session_token, s.mode, s.title, s.deck_type, s.last_activity_at, s.created_at,
                    (SELECT COUNT(*) FROM participants p WHERE p.session_id = s.id) AS participants_count,
                    (SELECT COUNT(*) FROM rounds r WHERE r.session_id = s.id) AS rounds_count
             FROM sessions s
             {$where}
             ORDER BY s.last_activity_at DESC
             LIMIT :limit OFFSET :offset",
        );
        foreach ($params as $key => $val) {
            $stmt->bindValue(':' . $key, $val, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $pageSize, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $items = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (!is_array($row)) {
                continue;
            }
            $lastActivity = (string) $row['last_activity_at'];
            $items[] = [
                'id' => (int) $row['id'],
                'sessionToken' => (string) $row['session_token'],
                'mode' => (string) $row['mode'],
                'title' => (string) $row['title'],
                'deckType' => (string) $row['deck_type'],
                'participantsCount' => (int) $row['participants_count'],
                'roundsCount' => (int) $row['rounds_count'],
                'isExpired' => $lastActivity < $cutoff,
                'lastActivityAt' => $lastActivity,
                'createdAt' => (string) $row['created_at'],
            ];
        }

        return ['items' => $items, 'total' => $total];
    }

    public function countExpiredSessions(DateTimeImmutable $now, int $expirationDays): int
    {
        $cutoff = $now->sub(new DateInterval('P' . $expirationDays . 'D'))->format('Y-m-d H:i:s.u');
        $stmt = $this->database->pdo()->prepare('SELECT COUNT(*) FROM sessions WHERE last_activity_at < :cutoff');
        $stmt->execute(['cutoff' => $cutoff]);

        return (int) $stmt->fetchColumn();
    }

    public function cleanupExpiredSessions(DateTimeImmutable $now, int $expirationDays): int
    {
        $cutoff = $now->sub(new DateInterval('P' . $expirationDays . 'D'))->format('Y-m-d H:i:s.u');
        $nowStr = $now->format('Y-m-d H:i:s.u');

        return $this->database->transaction(static function (PDO $pdo) use ($cutoff, $nowStr): int {
            $del = $pdo->prepare('DELETE FROM sessions WHERE last_activity_at < :cutoff');
            $del->execute(['cutoff' => $cutoff]);
            $deleted = $del->rowCount();

            // Also purge expired admin sessions and rate limit buckets
            $pdo->prepare('DELETE FROM admin_sessions WHERE expires_at <= :now')->execute(['now' => $nowStr]);
            $pdo->prepare('DELETE FROM rate_limits WHERE window_reset_at <= :now')->execute(['now' => $nowStr]);

            return $deleted;
        });
    }

    /**
     * @return array<string, int>
     */
    private function countByDay(PDO $pdo, string $table, string $since): array
    {
        // Table name is strictly internal allowlist
        $allowed = ['sessions', 'participants', 'votes'];
        if (!in_array($table, $allowed, true)) {
            return [];
        }

        $stmt = $pdo->prepare(
            "SELECT DATE(created_at) AS day, COUNT(*) AS cnt
             FROM {$table}
             WHERE created_at >= :since
             GROUP BY DATE(created_at)",
        );
        $stmt->execute(['since' => $since]);

        $map = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (is_array($row) && is_string($row['day'] ?? null)) {
                $map[$row['day']] = (int) $row['cnt'];
            }
        }

        return $map;
    }

    private function scalarInt(PDO $pdo, string $sql): int
    {
        $stmt = $pdo->query($sql);

        return $stmt !== false ? (int) $stmt->fetchColumn() : 0;
    }
}
