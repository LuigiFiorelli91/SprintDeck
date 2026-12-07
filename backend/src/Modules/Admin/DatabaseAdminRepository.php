<?php

declare(strict_types=1);

namespace SprintDeck\Modules\Admin;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use SprintDeck\Common\Database;
use SprintDeck\Modules\Deck\DeckConfig;
use SprintDeck\Modules\Stats\RoundStatisticsCalculator;

final readonly class DatabaseAdminRepository implements AdminRepositoryInterface
{
    public function __construct(private Database $database)
    {
    }

    public function getDashboardStats(
        DateTimeImmutable $now,
        int $expirationDays,
        int $offlineTimeoutSeconds = 15,
    ): array {
        $pdo = $this->database->pdo();
        $cutoff = $now->sub(new DateInterval('P' . $expirationDays . 'D'))->format('Y-m-d H:i:s.u');
        $onlineCutoff = $now->sub(new DateInterval('PT' . $offlineTimeoutSeconds . 'S'))->format('Y-m-d H:i:s.u');
        $since7d = $now->sub(new DateInterval('P7D'))->format('Y-m-d H:i:s.u');

        $totalSessions = $this->scalarInt($pdo, 'SELECT COUNT(*) FROM sessions');

        $expStmt = $pdo->prepare('SELECT COUNT(*) FROM sessions WHERE last_activity_at < :cutoff');
        $expStmt->execute(['cutoff' => $cutoff]);
        $expiredSessions = (int) $expStmt->fetchColumn();
        $activeSessions = max(0, $totalSessions - $expiredSessions);

        $totalParticipants = $this->scalarInt($pdo, 'SELECT COUNT(*) FROM participants');
        $onlineStmt = $pdo->prepare('SELECT COUNT(*) FROM participants WHERE is_banned = 0 AND last_seen_at >= :online_cutoff');
        $onlineStmt->execute(['online_cutoff' => $onlineCutoff]);
        $liveOnlineParticipants = (int) $onlineStmt->fetchColumn();

        $totalRounds = $this->scalarInt($pdo, 'SELECT COUNT(*) FROM rounds');
        $acceptedRounds = $this->scalarInt($pdo, "SELECT COUNT(*) FROM rounds WHERE status = 'accepted'");
        $totalVotes = $this->scalarInt($pdo, 'SELECT COUNT(*) FROM votes');
        $unreadContacts = $this->scalarInt($pdo, "SELECT COUNT(*) FROM contact_messages WHERE status = 'unread'");

        $avgParticipantsPerSession = $totalSessions > 0 ? round($totalParticipants / $totalSessions, 1) : 0.0;
        $avgVotesPerSession = $totalSessions > 0 ? round($totalVotes / $totalSessions, 1) : 0.0;

        $s7Stmt = $pdo->prepare('SELECT COUNT(*) FROM sessions WHERE created_at >= :since7d');
        $s7Stmt->execute(['since7d' => $since7d]);
        $sessionsLast7Days = (int) $s7Stmt->fetchColumn();

        $v7Stmt = $pdo->prepare('SELECT COUNT(*) FROM votes WHERE created_at >= :since7d');
        $v7Stmt->execute(['since7d' => $since7d]);
        $votesLast7Days = (int) $v7Stmt->fetchColumn();

        // Mode breakdown
        $modeBreakdown = ['simplified' => 0, 'complete' => 0];
        $modeStmt = $pdo->query('SELECT mode, COUNT(*) AS cnt FROM sessions GROUP BY mode');
        if ($modeStmt !== false) {
            while (($row = $modeStmt->fetch(PDO::FETCH_ASSOC)) !== false) {
                if (is_array($row) && isset($row['mode'])) {
                    $m = (string) $row['mode'];
                    if ($m === 'simplified' || $m === 'complete') {
                        $modeBreakdown[$m] = (int) $row['cnt'];
                    }
                }
            }
        }

        // Deck breakdown
        $deckBreakdown = [];
        $deckStmt = $pdo->query('SELECT deck_type, COUNT(*) AS cnt FROM sessions GROUP BY deck_type ORDER BY cnt DESC');
        if ($deckStmt !== false) {
            while (($row = $deckStmt->fetch(PDO::FETCH_ASSOC)) !== false) {
                if (is_array($row) && is_string($row['deck_type'] ?? null)) {
                    $deckBreakdown[] = [
                        'deckType' => $row['deck_type'],
                        'count' => (int) $row['cnt'],
                    ];
                }
            }
        }

        // Contact email delivery health
        $emailsSent = $this->scalarInt($pdo, 'SELECT COUNT(*) FROM contact_messages WHERE email_sent = 1');
        $emailsFailed = $this->scalarInt($pdo, 'SELECT COUNT(*) FROM contact_messages WHERE email_sent = 0');

        // Recent 5 sessions
        $recent = $this->paginateSessions(1, 5, $now, $expirationDays, null, null, null, $offlineTimeoutSeconds);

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
                'liveOnlineParticipants' => $liveOnlineParticipants,
                'totalRounds' => $totalRounds,
                'acceptedRounds' => $acceptedRounds,
                'totalVotes' => $totalVotes,
                'avgParticipantsPerSession' => $avgParticipantsPerSession,
                'avgVotesPerSession' => $avgVotesPerSession,
                'sessionsLast7Days' => $sessionsLast7Days,
                'votesLast7Days' => $votesLast7Days,
                'unreadContacts' => $unreadContacts,
            ],
            'modeBreakdown' => $modeBreakdown,
            'deckBreakdown' => $deckBreakdown,
            'emailHealth' => [
                'sent' => $emailsSent,
                'failed' => $emailsFailed,
            ],
            'recentSessions' => $recent['items'],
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
        int $offlineTimeoutSeconds = 15,
    ): array {
        $pdo = $this->database->pdo();
        $cutoff = $now->sub(new DateInterval('P' . $expirationDays . 'D'))->format('Y-m-d H:i:s.u');
        $onlineCutoff = $now->sub(new DateInterval('PT' . $offlineTimeoutSeconds . 'S'))->format('Y-m-d H:i:s.u');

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
            "SELECT s.id, s.session_token, s.mode, s.title, s.description, s.deck_type, s.last_activity_at, s.created_at,
                    (SELECT COUNT(*) FROM participants p WHERE p.session_id = s.id) AS participants_count,
                    (SELECT COUNT(*) FROM participants p WHERE p.session_id = s.id AND p.is_banned = 0 AND p.last_seen_at >= :online_cutoff) AS online_participants_count,
                    (SELECT COUNT(*) FROM participants p WHERE p.session_id = s.id AND p.is_banned = 1) AS banned_participants_count,
                    (SELECT COUNT(*) FROM rounds r WHERE r.session_id = s.id) AS rounds_count,
                    (SELECT COUNT(*) FROM rounds r WHERE r.session_id = s.id AND r.status = 'accepted') AS accepted_rounds_count,
                    (SELECT COUNT(*) FROM votes v INNER JOIN rounds r ON r.id = v.round_id WHERE r.session_id = s.id) AS votes_count
             FROM sessions s
             {$where}
             ORDER BY s.last_activity_at DESC
             LIMIT :limit OFFSET :offset",
        );
        foreach ($params as $key => $val) {
            $stmt->bindValue(':' . $key, $val, PDO::PARAM_STR);
        }
        $stmt->bindValue(':online_cutoff', $onlineCutoff, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $pageSize, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $items = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (!is_array($row)) {
                continue;
            }
            $lastActivity = (string) $row['last_activity_at'];
            $desc = $row['description'] !== null ? trim((string) $row['description']) : '';
            $items[] = [
                'id' => (int) $row['id'],
                'sessionToken' => (string) $row['session_token'],
                'mode' => (string) $row['mode'],
                'title' => (string) $row['title'],
                'hasDescription' => $desc !== '',
                'deckType' => (string) $row['deck_type'],
                'participantsCount' => (int) $row['participants_count'],
                'onlineParticipantsCount' => (int) $row['online_participants_count'],
                'bannedParticipantsCount' => (int) $row['banned_participants_count'],
                'roundsCount' => (int) $row['rounds_count'],
                'acceptedRoundsCount' => (int) $row['accepted_rounds_count'],
                'votesCount' => (int) $row['votes_count'],
                'isExpired' => $lastActivity < $cutoff,
                'lastActivityAt' => $lastActivity,
                'createdAt' => (string) $row['created_at'],
                'expiresAt' => $this->computeExpiresAt($lastActivity, $expirationDays),
            ];
        }

        return ['items' => $items, 'total' => $total];
    }

    public function getSessionDetail(
        int $sessionId,
        DateTimeImmutable $now,
        int $expirationDays,
        int $offlineTimeoutSeconds = 15,
    ): ?array {
        $pdo = $this->database->pdo();
        $cutoff = $now->sub(new DateInterval('P' . $expirationDays . 'D'))->format('Y-m-d H:i:s.u');
        $onlineCutoff = $now->sub(new DateInterval('PT' . $offlineTimeoutSeconds . 'S'))->format('Y-m-d H:i:s.u');

        $sessionStmt = $pdo->prepare(
            'SELECT id, session_token, mode, title, description, deck_type, deck_config_json, active_round_id, last_activity_at, created_at
             FROM sessions
             WHERE id = :id
             LIMIT 1',
        );
        $sessionStmt->execute(['id' => $sessionId]);
        $sRow = $sessionStmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($sRow)) {
            return null;
        }

        $deckArr = json_decode((string) $sRow['deck_config_json'], true, 16, JSON_THROW_ON_ERROR);
        $deck = DeckConfig::fromArray(is_array($deckArr) ? $deckArr : []);

        // Participants with IP (direct column + retroactive audit_logs fallback) and votes count
        $partStmt = $pdo->prepare(
            "SELECT p.id, p.display_name, p.role, p.is_banned, p.last_seen_at, p.created_at,
                    COALESCE(
                        p.ip_address,
                        (SELECT al.ip_address
                         FROM audit_logs al
                         WHERE al.session_id = p.session_id
                           AND al.actor_ref = CONCAT('participant:', p.id)
                           AND al.ip_address IS NOT NULL
                         ORDER BY al.created_at DESC
                         LIMIT 1)
                    ) AS resolved_ip,
                    (SELECT COUNT(*) FROM votes v WHERE v.participant_id = p.id) AS votes_count
             FROM participants p
             WHERE p.session_id = :session_id
             ORDER BY p.role = 'moderator' DESC, p.created_at ASC",
        );
        $partStmt->execute(['session_id' => $sessionId]);

        $participants = [];
        $participantNames = [];
        $onlineCount = 0;
        $bannedCount = 0;
        while (($pRow = $partStmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (!is_array($pRow)) {
                continue;
            }
            $pid = (int) $pRow['id'];
            $isBanned = ((int) $pRow['is_banned']) === 1;
            $lastSeen = (string) $pRow['last_seen_at'];
            $isOnline = !$isBanned && $lastSeen >= $onlineCutoff;
            if ($isOnline) {
                $onlineCount++;
            }
            if ($isBanned) {
                $bannedCount++;
            }
            $displayName = (string) $pRow['display_name'];
            $participantNames[$pid] = $displayName;
            $participants[] = [
                'id' => $pid,
                'displayName' => $displayName,
                'role' => (string) $pRow['role'],
                'ipAddress' => $pRow['resolved_ip'] !== null ? (string) $pRow['resolved_ip'] : null,
                'votesCount' => (int) $pRow['votes_count'],
                'isOnline' => $isOnline,
                'isBanned' => $isBanned,
                'lastSeenAt' => $lastSeen,
                'createdAt' => (string) $pRow['created_at'],
            ];
        }

        // Votes grouped by round
        $votesStmt = $pdo->prepare(
            'SELECT v.round_id, v.participant_id, v.card_value, v.updated_at
             FROM votes v
             INNER JOIN rounds r ON r.id = v.round_id
             WHERE r.session_id = :session_id
             ORDER BY v.round_id ASC, v.updated_at ASC',
        );
        $votesStmt->execute(['session_id' => $sessionId]);

        /** @var array<int, list<array{participantId: int, displayName: string, cardValue: string, votedAt: string}>> $votesByRound */
        $votesByRound = [];
        $totalVotes = 0;
        while (($vRow = $votesStmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (!is_array($vRow)) {
                continue;
            }
            $rid = (int) $vRow['round_id'];
            $pid = (int) $vRow['participant_id'];
            $votesByRound[$rid][] = [
                'participantId' => $pid,
                'displayName' => $participantNames[$pid] ?? ('#' . $pid),
                'cardValue' => (string) $vRow['card_value'],
                'votedAt' => (string) $vRow['updated_at'],
            ];
            $totalVotes++;
        }

        // Rounds ordered by position
        $roundsStmt = $pdo->prepare(
            'SELECT id, position, title, description, status, accepted_vote, stats_snapshot_json, created_at, updated_at
             FROM rounds
             WHERE session_id = :session_id
             ORDER BY position ASC',
        );
        $roundsStmt->execute(['session_id' => $sessionId]);

        $rounds = [];
        $acceptedRoundsCount = 0;
        while (($rRow = $roundsStmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (!is_array($rRow)) {
                continue;
            }
            $rid = (int) $rRow['id'];
            $status = (string) $rRow['status'];
            if ($status === 'accepted') {
                $acceptedRoundsCount++;
            }

            $roundVotes = $votesByRound[$rid] ?? [];
            $stats = null;
            if (is_string($rRow['stats_snapshot_json']) && $rRow['stats_snapshot_json'] !== '') {
                $decoded = json_decode($rRow['stats_snapshot_json'], true, 16, JSON_THROW_ON_ERROR);
                if (is_array($decoded)) {
                    $stats = $decoded;
                }
            }
            if ($stats === null && $status !== 'voting' && $roundVotes !== []) {
                $cardValues = array_map(static fn (array $v): string => $v['cardValue'], $roundVotes);
                $stats = RoundStatisticsCalculator::calculate($deck, $cardValues);
            }

            $rounds[] = [
                'id' => $rid,
                'position' => (int) $rRow['position'],
                'title' => (string) $rRow['title'],
                'description' => $rRow['description'] !== null ? (string) $rRow['description'] : null,
                'status' => $status,
                'acceptedVote' => $rRow['accepted_vote'] !== null ? (string) $rRow['accepted_vote'] : null,
                'votesCount' => count($roundVotes),
                'statistics' => $stats,
                'votes' => $roundVotes,
                'createdAt' => (string) $rRow['created_at'],
                'updatedAt' => (string) $rRow['updated_at'],
            ];
        }

        $lastActivity = (string) $sRow['last_activity_at'];

        return [
            'session' => [
                'id' => (int) $sRow['id'],
                'sessionToken' => (string) $sRow['session_token'],
                'mode' => (string) $sRow['mode'],
                'title' => (string) $sRow['title'],
                'description' => $sRow['description'] !== null ? (string) $sRow['description'] : null,
                'deckType' => (string) $sRow['deck_type'],
                'deckConfig' => $deck->toArray(),
                'activeRoundId' => $sRow['active_round_id'] !== null ? (int) $sRow['active_round_id'] : null,
                'participantsCount' => count($participants),
                'onlineParticipantsCount' => $onlineCount,
                'bannedParticipantsCount' => $bannedCount,
                'roundsCount' => count($rounds),
                'acceptedRoundsCount' => $acceptedRoundsCount,
                'votesCount' => $totalVotes,
                'isExpired' => $lastActivity < $cutoff,
                'createdAt' => (string) $sRow['created_at'],
                'lastActivityAt' => $lastActivity,
                'expiresAt' => $this->computeExpiresAt($lastActivity, $expirationDays),
            ],
            'participants' => $participants,
            'rounds' => $rounds,
        ];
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

    private function computeExpiresAt(string $lastActivity, int $expirationDays): string
    {
        $dt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s.u', $lastActivity, new DateTimeZone('UTC'));
        if ($dt === false) {
            $dt = new DateTimeImmutable($lastActivity, new DateTimeZone('UTC'));
        }

        return $dt->add(new DateInterval('P' . $expirationDays . 'D'))->format('Y-m-d H:i:s');
    }

    private function scalarInt(PDO $pdo, string $sql): int
    {
        $stmt = $pdo->query($sql);

        return $stmt !== false ? (int) $stmt->fetchColumn() : 0;
    }
}
