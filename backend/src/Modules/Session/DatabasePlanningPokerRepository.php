<?php

declare(strict_types=1);

namespace SprintDeck\Modules\Session;

use DateInterval;
use DateTimeImmutable;
use PDO;
use SprintDeck\Common\Database;
use SprintDeck\Common\Exception\AppException;
use SprintDeck\Modules\Deck\DeckConfig;

final readonly class DatabasePlanningPokerRepository implements PlanningPokerRepositoryInterface
{
    public function __construct(private Database $database)
    {
    }

    public function createSession(
        string $sessionToken,
        string $mode,
        string $title,
        ?string $description,
        DeckConfig $deck,
        string $moderatorToken,
        string $moderatorName,
        array $initialRounds,
        DateTimeImmutable $now,
        ?string $moderatorIp = null,
    ): array {
        $nowStr = $now->format('Y-m-d H:i:s.u');
        $deckJson = json_encode($deck->toArray(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        return $this->database->transaction(static function (PDO $pdo) use (
            $sessionToken,
            $mode,
            $title,
            $description,
            $deck,
            $deckJson,
            $moderatorToken,
            $moderatorName,
            $initialRounds,
            $nowStr,
            $moderatorIp,
        ): array {
            $insSession = $pdo->prepare(
                'INSERT INTO sessions (session_token, mode, title, description, deck_type, deck_config_json, last_activity_at)
                 VALUES (:token, :mode, :title, :description, :deck_type, :deck_json, :last_activity_at)',
            );
            $insSession->execute([
                'token' => $sessionToken,
                'mode' => $mode,
                'title' => $title,
                'description' => $description,
                'deck_type' => $deck->type,
                'deck_json' => $deckJson,
                'last_activity_at' => $nowStr,
            ]);
            $sessionId = (int) $pdo->lastInsertId();

            $insMod = $pdo->prepare(
                'INSERT INTO participants (session_id, user_token, display_name, role, ip_address, is_banned, last_seen_at)
                 VALUES (:session_id, :user_token, :display_name, :role, :ip_address, 0, :last_seen_at)',
            );
            $insMod->execute([
                'session_id' => $sessionId,
                'user_token' => $moderatorToken,
                'display_name' => $moderatorName,
                'role' => 'moderator',
                'ip_address' => $moderatorIp,
                'last_seen_at' => $nowStr,
            ]);
            $moderatorId = (int) $pdo->lastInsertId();

            $roundsToInsert = $initialRounds !== []
                ? $initialRounds
                : [['title' => 'Round 1', 'description' => null]];

            $insRound = $pdo->prepare(
                'INSERT INTO rounds (session_id, position, title, description, status)
                 VALUES (:session_id, :position, :title, :description, :status)',
            );

            $activeRoundId = 0;
            foreach ($roundsToInsert as $idx => $r) {
                $insRound->execute([
                    'session_id' => $sessionId,
                    'position' => $idx + 1,
                    'title' => $r['title'],
                    'description' => $r['description'],
                    'status' => 'voting',
                ]);
                if ($idx === 0) {
                    $activeRoundId = (int) $pdo->lastInsertId();
                }
            }

            $upd = $pdo->prepare('UPDATE sessions SET active_round_id = :round_id WHERE id = :id');
            $upd->execute(['round_id' => $activeRoundId, 'id' => $sessionId]);

            return [
                'sessionId' => $sessionId,
                'activeRoundId' => $activeRoundId,
                'moderatorId' => $moderatorId,
            ];
        });
    }

    public function findSessionByToken(string $sessionToken): ?array
    {
        $stmt = $this->database->pdo()->prepare(
            'SELECT id, session_token, mode, title, description, deck_type, deck_config_json, active_round_id, last_activity_at, created_at
             FROM sessions
             WHERE session_token = :token
             LIMIT 1',
        );
        $stmt->execute(['token' => $sessionToken]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            return null;
        }

        $deckArr = json_decode((string) $row['deck_config_json'], true, 16, JSON_THROW_ON_ERROR);
        $deck = DeckConfig::fromArray(is_array($deckArr) ? $deckArr : []);

        return [
            'id' => (int) $row['id'],
            'sessionToken' => (string) $row['session_token'],
            'mode' => (string) $row['mode'],
            'title' => (string) $row['title'],
            'description' => $row['description'] !== null ? (string) $row['description'] : null,
            'deck' => $deck,
            'activeRoundId' => $row['active_round_id'] !== null ? (int) $row['active_round_id'] : null,
            'lastActivityAt' => (string) $row['last_activity_at'],
            'createdAt' => (string) $row['created_at'],
        ];
    }

    public function touchSessionActivity(int $sessionId, DateTimeImmutable $now): void
    {
        $stmt = $this->database->pdo()->prepare(
            'UPDATE sessions SET last_activity_at = :now WHERE id = :id',
        );
        $stmt->execute(['now' => $now->format('Y-m-d H:i:s.u'), 'id' => $sessionId]);
    }

    public function findParticipantByToken(int $sessionId, string $userToken): ?array
    {
        $stmt = $this->database->pdo()->prepare(
            'SELECT id, session_id, user_token, display_name, role, is_banned, last_seen_at
             FROM participants
             WHERE session_id = :session_id AND user_token = :user_token
             LIMIT 1',
        );
        $stmt->execute(['session_id' => $sessionId, 'user_token' => $userToken]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $this->mapParticipant($row) : null;
    }

    public function findParticipantById(int $sessionId, int $participantId): ?array
    {
        $stmt = $this->database->pdo()->prepare(
            'SELECT id, session_id, user_token, display_name, role, is_banned, last_seen_at
             FROM participants
             WHERE session_id = :session_id AND id = :id
             LIMIT 1',
        );
        $stmt->execute(['session_id' => $sessionId, 'id' => $participantId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $this->mapParticipant($row) : null;
    }

    public function upsertParticipant(
        int $sessionId,
        string $userToken,
        string $displayName,
        DateTimeImmutable $now,
        ?string $ipAddress = null,
    ): array {
        $nowStr = $now->format('Y-m-d H:i:s.u');
        $stmt = $this->database->pdo()->prepare(
            'INSERT INTO participants (session_id, user_token, display_name, role, ip_address, is_banned, last_seen_at)
             VALUES (:session_id, :user_token, :display_name, :role, :ip_address, 0, :last_seen_at)
             ON DUPLICATE KEY UPDATE
                display_name = VALUES(display_name),
                ip_address = COALESCE(VALUES(ip_address), ip_address),
                last_seen_at = VALUES(last_seen_at)',
        );
        $stmt->execute([
            'session_id' => $sessionId,
            'user_token' => $userToken,
            'display_name' => $displayName,
            'role' => 'participant',
            'ip_address' => $ipAddress,
            'last_seen_at' => $nowStr,
        ]);

        $participant = $this->findParticipantByToken($sessionId, $userToken);
        if ($participant === null) {
            throw new AppException(500, 'INTERNAL_ERROR', 'Failed to load participant after join.');
        }

        return $participant;
    }

    public function touchParticipant(int $participantId, DateTimeImmutable $now): void
    {
        $stmt = $this->database->pdo()->prepare('UPDATE participants SET last_seen_at = :now WHERE id = :id');
        $stmt->execute(['now' => $now->format('Y-m-d H:i:s.u'), 'id' => $participantId]);
    }

    public function listParticipants(int $sessionId): array
    {
        $stmt = $this->database->pdo()->prepare(
            'SELECT id, session_id, user_token, display_name, role, is_banned, last_seen_at
             FROM participants
             WHERE session_id = :session_id AND is_banned = 0
             ORDER BY role = \'moderator\' DESC, id ASC',
        );
        $stmt->execute(['session_id' => $sessionId]);

        $list = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (is_array($row)) {
                $list[] = $this->mapParticipant($row);
            }
        }

        return $list;
    }

    public function banParticipant(int $sessionId, int $participantId, ?int $activeVotingRoundId): void
    {
        $this->database->transaction(static function (PDO $pdo) use ($sessionId, $participantId, $activeVotingRoundId): void {
            $upd = $pdo->prepare('UPDATE participants SET is_banned = 1 WHERE session_id = :session_id AND id = :id');
            $upd->execute(['session_id' => $sessionId, 'id' => $participantId]);

            if ($activeVotingRoundId !== null) {
                $del = $pdo->prepare('DELETE FROM votes WHERE round_id = :round_id AND participant_id = :pid');
                $del->execute(['round_id' => $activeVotingRoundId, 'pid' => $participantId]);
            }
        });
    }

    public function listRounds(int $sessionId): array
    {
        $stmt = $this->database->pdo()->prepare(
            'SELECT id, session_id, position, title, description, status, accepted_vote, stats_snapshot_json, created_at, updated_at
             FROM rounds
             WHERE session_id = :session_id
             ORDER BY position ASC',
        );
        $stmt->execute(['session_id' => $sessionId]);

        $list = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (is_array($row)) {
                $list[] = $this->mapRound($row);
            }
        }

        return $list;
    }

    public function findRound(int $sessionId, int $roundId): ?array
    {
        $stmt = $this->database->pdo()->prepare(
            'SELECT id, session_id, position, title, description, status, accepted_vote, stats_snapshot_json, created_at, updated_at
             FROM rounds
             WHERE session_id = :session_id AND id = :id
             LIMIT 1',
        );
        $stmt->execute(['session_id' => $sessionId, 'id' => $roundId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $this->mapRound($row) : null;
    }

    public function addRound(int $sessionId, string $title, ?string $description): array
    {
        return $this->database->transaction(function (PDO $pdo) use ($sessionId, $title, $description): array {
            $maxStmt = $pdo->prepare('SELECT COALESCE(MAX(position), 0) FROM rounds WHERE session_id = :session_id FOR UPDATE');
            $maxStmt->execute(['session_id' => $sessionId]);
            $nextPos = (int) $maxStmt->fetchColumn() + 1;

            $ins = $pdo->prepare(
                'INSERT INTO rounds (session_id, position, title, description, status)
                 VALUES (:session_id, :position, :title, :description, :status)',
            );
            $ins->execute([
                'session_id' => $sessionId,
                'position' => $nextPos,
                'title' => $title,
                'description' => $description,
                'status' => 'voting',
            ]);
            $roundId = (int) $pdo->lastInsertId();

            $round = $this->findRound($sessionId, $roundId);
            if ($round === null) {
                throw new AppException(500, 'INTERNAL_ERROR', 'Failed to load created round.');
            }

            return $round;
        });
    }

    public function setActiveRound(int $sessionId, int $roundId, DateTimeImmutable $now): void
    {
        $stmt = $this->database->pdo()->prepare(
            'UPDATE sessions SET active_round_id = :round_id, last_activity_at = :now WHERE id = :id',
        );
        $stmt->execute([
            'round_id' => $roundId,
            'now' => $now->format('Y-m-d H:i:s.u'),
            'id' => $sessionId,
        ]);
    }

    public function listVotesForRound(int $roundId): array
    {
        $stmt = $this->database->pdo()->prepare('SELECT participant_id, card_value FROM votes WHERE round_id = :round_id');
        $stmt->execute(['round_id' => $roundId]);
        $map = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (is_array($row)) {
                $map[(int) $row['participant_id']] = (string) $row['card_value'];
            }
        }

        return $map;
    }

    public function listVotesForSession(int $sessionId): array
    {
        $stmt = $this->database->pdo()->prepare(
            'SELECT v.round_id, v.participant_id, v.card_value
             FROM votes v
             INNER JOIN rounds r ON r.id = v.round_id
             WHERE r.session_id = :session_id',
        );
        $stmt->execute(['session_id' => $sessionId]);
        $map = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (is_array($row)) {
                $map[(int) $row['round_id']][(int) $row['participant_id']] = (string) $row['card_value'];
            }
        }

        return $map;
    }

    public function castVoteAndCheckAutoReveal(
        int $sessionId,
        int $roundId,
        int $participantId,
        string $cardValue,
        DateTimeImmutable $now,
        int $offlineTimeoutSeconds,
    ): array {
        $nowStr = $now->format('Y-m-d H:i:s.u');
        $cutoffStr = $now->sub(new DateInterval('PT' . $offlineTimeoutSeconds . 'S'))->format('Y-m-d H:i:s.u');

        return $this->database->transaction(static function (PDO $pdo) use (
            $sessionId,
            $roundId,
            $participantId,
            $cardValue,
            $nowStr,
            $cutoffStr,
        ): array {
            $lockStmt = $pdo->prepare(
                'SELECT status FROM rounds WHERE id = :id AND session_id = :session_id FOR UPDATE',
            );
            $lockStmt->execute(['id' => $roundId, 'session_id' => $sessionId]);
            $status = $lockStmt->fetchColumn();
            if (!is_string($status)) {
                throw new AppException(404, 'RESOURCE_NOT_FOUND', 'Round not found.');
            }
            if ($status !== 'voting') {
                throw new AppException(409, 'ROUND_NOT_VOTING', 'Voting is closed for this round.');
            }

            $upsertVote = $pdo->prepare(
                'INSERT INTO votes (round_id, participant_id, card_value)
                 VALUES (:round_id, :pid, :card_value)
                 ON DUPLICATE KEY UPDATE card_value = VALUES(card_value)',
            );
            $upsertVote->execute([
                'round_id' => $roundId,
                'pid' => $participantId,
                'card_value' => $cardValue,
            ]);

            $pdo->prepare('UPDATE participants SET last_seen_at = :now WHERE id = :id')
                ->execute(['now' => $nowStr, 'id' => $participantId]);
            $pdo->prepare('UPDATE sessions SET last_activity_at = :now WHERE id = :id')
                ->execute(['now' => $nowStr, 'id' => $sessionId]);

            $autoRevealed = self::evaluateAutoRevealInTx($pdo, $sessionId, $roundId, $cutoffStr);

            return ['autoRevealed' => $autoRevealed];
        });
    }

    public function checkAutoRevealOnPolling(
        int $sessionId,
        int $roundId,
        DateTimeImmutable $now,
        int $offlineTimeoutSeconds,
    ): bool {
        $cutoffStr = $now->sub(new DateInterval('PT' . $offlineTimeoutSeconds . 'S'))->format('Y-m-d H:i:s.u');

        return $this->database->transaction(static function (PDO $pdo) use ($sessionId, $roundId, $cutoffStr): bool {
            $lockStmt = $pdo->prepare('SELECT status FROM rounds WHERE id = :id AND session_id = :session_id FOR UPDATE');
            $lockStmt->execute(['id' => $roundId, 'session_id' => $sessionId]);
            if ($lockStmt->fetchColumn() !== 'voting') {
                return false;
            }

            return self::evaluateAutoRevealInTx($pdo, $sessionId, $roundId, $cutoffStr);
        });
    }

    public function revealRound(int $sessionId, int $roundId, DateTimeImmutable $now): void
    {
        $nowStr = $now->format('Y-m-d H:i:s.u');
        $this->database->transaction(static function (PDO $pdo) use ($sessionId, $roundId, $nowStr): void {
            $pdo->prepare('UPDATE rounds SET status = :status WHERE id = :id AND session_id = :session_id AND status = :prev')
                ->execute(['status' => 'revealed', 'id' => $roundId, 'session_id' => $sessionId, 'prev' => 'voting']);
            $pdo->prepare('UPDATE sessions SET last_activity_at = :now WHERE id = :id')
                ->execute(['now' => $nowStr, 'id' => $sessionId]);
        });
    }

    public function resetRound(int $sessionId, int $roundId, DateTimeImmutable $now): void
    {
        $nowStr = $now->format('Y-m-d H:i:s.u');
        $this->database->transaction(static function (PDO $pdo) use ($sessionId, $roundId, $nowStr): void {
            $pdo->prepare('DELETE FROM votes WHERE round_id = :round_id')->execute(['round_id' => $roundId]);
            $pdo->prepare(
                'UPDATE rounds SET status = :status, accepted_vote = NULL, stats_snapshot_json = NULL
                 WHERE id = :id AND session_id = :session_id',
            )->execute(['status' => 'voting', 'id' => $roundId, 'session_id' => $sessionId]);
            $pdo->prepare('UPDATE sessions SET last_activity_at = :now WHERE id = :id')
                ->execute(['now' => $nowStr, 'id' => $sessionId]);
        });
    }

    public function archiveAndAdvanceRound(
        int $sessionId,
        int $roundId,
        array $statsSnapshot,
        DateTimeImmutable $now,
    ): array {
        $nowStr = $now->format('Y-m-d H:i:s.u');
        $snapshotJson = json_encode($statsSnapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        return $this->database->transaction(function (PDO $pdo) use ($sessionId, $roundId, $snapshotJson, $nowStr): array {
            $maxStmt = $pdo->prepare('SELECT COALESCE(MAX(position), 0) FROM rounds WHERE session_id = :session_id FOR UPDATE');
            $maxStmt->execute(['session_id' => $sessionId]);
            $nextPos = (int) $maxStmt->fetchColumn() + 1;

            $pdo->prepare(
                'UPDATE rounds SET stats_snapshot_json = :stats
                 WHERE id = :id AND session_id = :session_id',
            )->execute([
                'stats' => $snapshotJson,
                'id' => $roundId,
                'session_id' => $sessionId,
            ]);

            $ins = $pdo->prepare(
                'INSERT INTO rounds (session_id, position, title, description, status)
                 VALUES (:session_id, :position, :title, NULL, :status)',
            );
            $ins->execute([
                'session_id' => $sessionId,
                'position' => $nextPos,
                'title' => 'Round ' . $nextPos,
                'status' => 'voting',
            ]);
            $newRoundId = (int) $pdo->lastInsertId();

            $pdo->prepare('UPDATE sessions SET active_round_id = :round_id, last_activity_at = :now WHERE id = :id')
                ->execute([
                    'round_id' => $newRoundId,
                    'now' => $nowStr,
                    'id' => $sessionId,
                ]);

            $round = $this->findRound($sessionId, $newRoundId);
            if ($round === null) {
                throw new AppException(500, 'INTERNAL_ERROR', 'Failed to load archived next round.');
            }

            return $round;
        });
    }

    public function acceptRound(
        int $sessionId,
        int $roundId,
        string $acceptedVote,
        array $statsSnapshot,
        DateTimeImmutable $now,
    ): void {
        $nowStr = $now->format('Y-m-d H:i:s.u');
        $snapshotJson = json_encode($statsSnapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        $this->database->transaction(static function (PDO $pdo) use ($sessionId, $roundId, $acceptedVote, $snapshotJson, $nowStr): void {
            $pdo->prepare(
                'UPDATE rounds SET status = :status, accepted_vote = :vote, stats_snapshot_json = :stats
                 WHERE id = :id AND session_id = :session_id',
            )->execute([
                'status' => 'accepted',
                'vote' => $acceptedVote,
                'stats' => $snapshotJson,
                'id' => $roundId,
                'session_id' => $sessionId,
            ]);
            $pdo->prepare('UPDATE sessions SET last_activity_at = :now WHERE id = :id')
                ->execute(['now' => $nowStr, 'id' => $sessionId]);
        });
    }

    private static function evaluateAutoRevealInTx(PDO $pdo, int $sessionId, int $roundId, string $cutoffStr): bool
    {
        $onlineStmt = $pdo->prepare(
            'SELECT id FROM participants
             WHERE session_id = :session_id AND is_banned = 0 AND display_name != \'\' AND last_seen_at >= :cutoff',
        );
        $onlineStmt->execute(['session_id' => $sessionId, 'cutoff' => $cutoffStr]);
        $onlineIds = [];
        while (($id = $onlineStmt->fetchColumn()) !== false) {
            $onlineIds[] = (int) $id;
        }

        if ($onlineIds === []) {
            return false;
        }

        $votesStmt = $pdo->prepare('SELECT participant_id FROM votes WHERE round_id = :round_id');
        $votesStmt->execute(['round_id' => $roundId]);
        $votedSet = [];
        while (($pid = $votesStmt->fetchColumn()) !== false) {
            $votedSet[(int) $pid] = true;
        }

        foreach ($onlineIds as $oid) {
            if (!isset($votedSet[$oid])) {
                return false;
            }
        }

        $pdo->prepare('UPDATE rounds SET status = :status WHERE id = :id')
            ->execute(['status' => 'revealed', 'id' => $roundId]);

        return true;
    }

    /**
     * @param array<mixed, mixed> $row
     * @return array{id: int, sessionId: int, userToken: string, displayName: string, role: string, isBanned: bool, lastSeenAt: string}
     */
    private function mapParticipant(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'sessionId' => (int) $row['session_id'],
            'userToken' => (string) $row['user_token'],
            'displayName' => (string) $row['display_name'],
            'role' => (string) $row['role'],
            'isBanned' => ((int) $row['is_banned']) === 1,
            'lastSeenAt' => (string) $row['last_seen_at'],
        ];
    }

    /**
     * @param array<mixed, mixed> $row
     * @return array{id: int, sessionId: int, position: int, title: string, description: string|null, status: string, acceptedVote: string|null, statsSnapshot: array<string, mixed>|null, createdAt: string, updatedAt: string}
     */
    private function mapRound(array $row): array
    {
        $stats = null;
        if (is_string($row['stats_snapshot_json'] ?? null)) {
            $decoded = json_decode($row['stats_snapshot_json'], true, 16, JSON_THROW_ON_ERROR);
            $stats = is_array($decoded) ? $decoded : null;
        }

        return [
            'id' => (int) $row['id'],
            'sessionId' => (int) $row['session_id'],
            'position' => (int) $row['position'],
            'title' => (string) $row['title'],
            'description' => $row['description'] !== null ? (string) $row['description'] : null,
            'status' => (string) $row['status'],
            'acceptedVote' => $row['accepted_vote'] !== null ? (string) $row['accepted_vote'] : null,
            'statsSnapshot' => $stats,
            'createdAt' => (string) $row['created_at'],
            'updatedAt' => (string) $row['updated_at'],
        ];
    }
}
