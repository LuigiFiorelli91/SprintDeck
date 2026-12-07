<?php

declare(strict_types=1);

namespace SprintDeck\Tests\Support;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use SprintDeck\Common\Exception\AppException;
use SprintDeck\Modules\Deck\DeckConfig;
use SprintDeck\Modules\Session\PlanningPokerRepositoryInterface;

final class InMemoryPlanningPokerRepository implements PlanningPokerRepositoryInterface
{
    private int $nextSessionId = 1;
    private int $nextRoundId = 1;
    private int $nextParticipantId = 1;

    /** @var array<int, array{id: int, sessionToken: string, mode: string, title: string, description: string|null, deck: DeckConfig, activeRoundId: int|null, lastActivityAt: string, createdAt: string}> */
    private array $sessions = [];

    /** @var array<int, array{id: int, sessionId: int, position: int, title: string, description: string|null, status: string, acceptedVote: string|null, statsSnapshot: array<string, mixed>|null, createdAt: string, updatedAt: string}> */
    private array $rounds = [];

    /** @var array<int, array{id: int, sessionId: int, userToken: string, displayName: string, role: string, isBanned: bool, lastSeenAt: string}> */
    private array $participants = [];

    /** @var array<int, array<int, string>> */
    private array $votes = [];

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
        $sid = $this->nextSessionId++;
        $mid = $this->nextParticipantId++;

        $this->participants[$mid] = [
            'id' => $mid,
            'sessionId' => $sid,
            'userToken' => $moderatorToken,
            'displayName' => $moderatorName,
            'role' => 'moderator',
            'isBanned' => false,
            'lastSeenAt' => $nowStr,
        ];

        $toInsert = $initialRounds !== []
            ? $initialRounds
            : [['title' => 'Round 1', 'description' => null]];

        $activeRoundId = 0;
        foreach ($toInsert as $idx => $r) {
            $rid = $this->nextRoundId++;
            $this->rounds[$rid] = [
                'id' => $rid,
                'sessionId' => $sid,
                'position' => $idx + 1,
                'title' => $r['title'],
                'description' => $r['description'],
                'status' => 'voting',
                'acceptedVote' => null,
                'statsSnapshot' => null,
                'createdAt' => $nowStr,
                'updatedAt' => $nowStr,
            ];
            if ($idx === 0) {
                $activeRoundId = $rid;
            }
        }

        $this->sessions[$sid] = [
            'id' => $sid,
            'sessionToken' => $sessionToken,
            'mode' => $mode,
            'title' => $title,
            'description' => $description,
            'deck' => $deck,
            'activeRoundId' => $activeRoundId,
            'lastActivityAt' => $nowStr,
            'createdAt' => $nowStr,
        ];

        return ['sessionId' => $sid, 'activeRoundId' => $activeRoundId, 'moderatorId' => $mid];
    }

    public function findSessionByToken(string $sessionToken): ?array
    {
        foreach ($this->sessions as $s) {
            if ($s['sessionToken'] === $sessionToken) {
                return $s;
            }
        }

        return null;
    }

    public function touchSessionActivity(int $sessionId, DateTimeImmutable $now): void
    {
        if (isset($this->sessions[$sessionId])) {
            $this->sessions[$sessionId]['lastActivityAt'] = $now->format('Y-m-d H:i:s.u');
        }
    }

    public function findParticipantByToken(int $sessionId, string $userToken): ?array
    {
        foreach ($this->participants as $p) {
            if ($p['sessionId'] === $sessionId && $p['userToken'] === $userToken) {
                return $p;
            }
        }

        return null;
    }

    public function findParticipantById(int $sessionId, int $participantId): ?array
    {
        $p = $this->participants[$participantId] ?? null;

        return ($p !== null && $p['sessionId'] === $sessionId) ? $p : null;
    }

    public function upsertParticipant(
        int $sessionId,
        string $userToken,
        string $displayName,
        DateTimeImmutable $now,
        ?string $ipAddress = null,
    ): array {
        $nowStr = $now->format('Y-m-d H:i:s.u');
        foreach ($this->participants as $id => $p) {
            if ($p['sessionId'] === $sessionId && $p['userToken'] === $userToken) {
                $this->participants[$id]['displayName'] = $displayName;
                $this->participants[$id]['lastSeenAt'] = $nowStr;

                return $this->participants[$id];
            }
        }

        $pid = $this->nextParticipantId++;
        $this->participants[$pid] = [
            'id' => $pid,
            'sessionId' => $sessionId,
            'userToken' => $userToken,
            'displayName' => $displayName,
            'role' => 'participant',
            'isBanned' => false,
            'lastSeenAt' => $nowStr,
        ];

        return $this->participants[$pid];
    }

    public function touchParticipant(int $participantId, DateTimeImmutable $now): void
    {
        if (isset($this->participants[$participantId])) {
            $this->participants[$participantId]['lastSeenAt'] = $now->format('Y-m-d H:i:s.u');
        }
    }

    public function listParticipants(int $sessionId): array
    {
        $list = [];
        foreach ($this->participants as $p) {
            if ($p['sessionId'] === $sessionId && !$p['isBanned']) {
                $list[] = $p;
            }
        }

        return $list;
    }

    public function banParticipant(int $sessionId, int $participantId, ?int $activeVotingRoundId): void
    {
        if (isset($this->participants[$participantId]) && $this->participants[$participantId]['sessionId'] === $sessionId) {
            $this->participants[$participantId]['isBanned'] = true;
            if ($activeVotingRoundId !== null) {
                unset($this->votes[$activeVotingRoundId][$participantId]);
            }
        }
    }

    public function listRounds(int $sessionId): array
    {
        $list = [];
        foreach ($this->rounds as $r) {
            if ($r['sessionId'] === $sessionId) {
                $list[] = $r;
            }
        }
        usort($list, static fn (array $a, array $b): int => $a['position'] <=> $b['position']);

        return $list;
    }

    public function findRound(int $sessionId, int $roundId): ?array
    {
        $r = $this->rounds[$roundId] ?? null;

        return ($r !== null && $r['sessionId'] === $sessionId) ? $r : null;
    }

    public function addRound(int $sessionId, string $title, ?string $description): array
    {
        $existing = $this->listRounds($sessionId);
        $nextPos = $existing === [] ? 1 : ($existing[count($existing) - 1]['position'] + 1);
        $rid = $this->nextRoundId++;
        $nowStr = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s.u');
        $this->rounds[$rid] = [
            'id' => $rid,
            'sessionId' => $sessionId,
            'position' => $nextPos,
            'title' => $title,
            'description' => $description,
            'status' => 'voting',
            'acceptedVote' => null,
            'statsSnapshot' => null,
            'createdAt' => $nowStr,
            'updatedAt' => $nowStr,
        ];

        return $this->rounds[$rid];
    }

    public function setActiveRound(int $sessionId, int $roundId, DateTimeImmutable $now): void
    {
        if (isset($this->sessions[$sessionId])) {
            $this->sessions[$sessionId]['activeRoundId'] = $roundId;
            $this->sessions[$sessionId]['lastActivityAt'] = $now->format('Y-m-d H:i:s.u');
        }
    }

    public function listVotesForRound(int $roundId): array
    {
        return $this->votes[$roundId] ?? [];
    }

    public function listVotesForSession(int $sessionId): array
    {
        $out = [];
        foreach ($this->rounds as $r) {
            if ($r['sessionId'] === $sessionId && isset($this->votes[$r['id']])) {
                $out[$r['id']] = $this->votes[$r['id']];
            }
        }

        return $out;
    }

    public function castVoteAndCheckAutoReveal(
        int $sessionId,
        int $roundId,
        int $participantId,
        string $cardValue,
        DateTimeImmutable $now,
        int $offlineTimeoutSeconds,
    ): array {
        $round = $this->findRound($sessionId, $roundId);
        if ($round === null) {
            throw new AppException(404, 'RESOURCE_NOT_FOUND', 'Round not found.');
        }
        if ($round['status'] !== 'voting') {
            throw new AppException(409, 'ROUND_NOT_VOTING', 'Voting is closed for this round.');
        }

        $this->votes[$roundId][$participantId] = $cardValue;
        $this->touchParticipant($participantId, $now);
        $this->touchSessionActivity($sessionId, $now);

        $autoRevealed = $this->evaluateAutoReveal($sessionId, $roundId, $now, $offlineTimeoutSeconds);

        return ['autoRevealed' => $autoRevealed];
    }

    public function checkAutoRevealOnPolling(
        int $sessionId,
        int $roundId,
        DateTimeImmutable $now,
        int $offlineTimeoutSeconds,
    ): bool {
        $round = $this->findRound($sessionId, $roundId);
        if ($round === null || $round['status'] !== 'voting') {
            return false;
        }

        return $this->evaluateAutoReveal($sessionId, $roundId, $now, $offlineTimeoutSeconds);
    }

    public function revealRound(int $sessionId, int $roundId, DateTimeImmutable $now): void
    {
        if (isset($this->rounds[$roundId]) && $this->rounds[$roundId]['sessionId'] === $sessionId) {
            $this->rounds[$roundId]['status'] = 'revealed';
            $this->rounds[$roundId]['updatedAt'] = $now->format('Y-m-d H:i:s.u');
            $this->touchSessionActivity($sessionId, $now);
        }
    }

    public function resetRound(int $sessionId, int $roundId, DateTimeImmutable $now): void
    {
        if (isset($this->rounds[$roundId]) && $this->rounds[$roundId]['sessionId'] === $sessionId) {
            unset($this->votes[$roundId]);
            $this->rounds[$roundId]['status'] = 'voting';
            $this->rounds[$roundId]['acceptedVote'] = null;
            $this->rounds[$roundId]['statsSnapshot'] = null;
            $this->rounds[$roundId]['updatedAt'] = $now->format('Y-m-d H:i:s.u');
            $this->touchSessionActivity($sessionId, $now);
        }
    }

    public function archiveAndAdvanceRound(
        int $sessionId,
        int $roundId,
        array $statsSnapshot,
        DateTimeImmutable $now,
    ): array {
        $nowStr = $now->format('Y-m-d H:i:s.u');
        if (isset($this->rounds[$roundId]) && $this->rounds[$roundId]['sessionId'] === $sessionId) {
            $this->rounds[$roundId]['statsSnapshot'] = $statsSnapshot;
            $this->rounds[$roundId]['updatedAt'] = $nowStr;
        }

        $existing = $this->listRounds($sessionId);
        $nextPos = $existing === [] ? 1 : ($existing[count($existing) - 1]['position'] + 1);
        $rid = $this->nextRoundId++;
        $this->rounds[$rid] = [
            'id' => $rid,
            'sessionId' => $sessionId,
            'position' => $nextPos,
            'title' => 'Round ' . $nextPos,
            'description' => null,
            'status' => 'voting',
            'acceptedVote' => null,
            'statsSnapshot' => null,
            'createdAt' => $nowStr,
            'updatedAt' => $nowStr,
        ];

        if (isset($this->sessions[$sessionId])) {
            $this->sessions[$sessionId]['activeRoundId'] = $rid;
            $this->sessions[$sessionId]['lastActivityAt'] = $nowStr;
        }

        return $this->rounds[$rid];
    }

    public function acceptRound(
        int $sessionId,
        int $roundId,
        string $acceptedVote,
        array $statsSnapshot,
        DateTimeImmutable $now,
    ): void {
        if (isset($this->rounds[$roundId]) && $this->rounds[$roundId]['sessionId'] === $sessionId) {
            $this->rounds[$roundId]['status'] = 'accepted';
            $this->rounds[$roundId]['acceptedVote'] = $acceptedVote;
            $this->rounds[$roundId]['statsSnapshot'] = $statsSnapshot;
            $this->rounds[$roundId]['updatedAt'] = $now->format('Y-m-d H:i:s.u');
            $this->touchSessionActivity($sessionId, $now);
        }
    }

    private function evaluateAutoReveal(int $sessionId, int $roundId, DateTimeImmutable $now, int $offlineTimeoutSeconds): bool
    {
        $cutoff = $now->sub(new DateInterval('PT' . $offlineTimeoutSeconds . 'S'));
        $onlineIds = [];
        foreach ($this->participants as $p) {
            if ($p['sessionId'] !== $sessionId || $p['isBanned'] || $p['displayName'] === '') {
                continue;
            }
            $seen = DateTimeImmutable::createFromFormat('Y-m-d H:i:s.u', $p['lastSeenAt'], new DateTimeZone('UTC'));
            if ($seen !== false && $seen >= $cutoff) {
                $onlineIds[] = $p['id'];
            }
        }

        if ($onlineIds === []) {
            return false;
        }

        $roundVotes = $this->votes[$roundId] ?? [];
        foreach ($onlineIds as $oid) {
            if (!isset($roundVotes[$oid])) {
                return false;
            }
        }

        $this->rounds[$roundId]['status'] = 'revealed';

        return true;
    }
}
