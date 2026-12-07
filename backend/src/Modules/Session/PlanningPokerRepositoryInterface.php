<?php

declare(strict_types=1);

namespace SprintDeck\Modules\Session;

use DateTimeImmutable;
use SprintDeck\Modules\Deck\DeckConfig;

/**
 * @phpstan-type SessionRow array{
 *   id: int,
 *   sessionToken: string,
 *   mode: string,
 *   title: string,
 *   description: string|null,
 *   deck: DeckConfig,
 *   activeRoundId: int|null,
 *   lastActivityAt: string,
 *   createdAt: string
 * }
 * @phpstan-type RoundRow array{
 *   id: int,
 *   sessionId: int,
 *   position: int,
 *   title: string,
 *   description: string|null,
 *   status: string,
 *   acceptedVote: string|null,
 *   statsSnapshot: array<string, mixed>|null,
 *   createdAt: string,
 *   updatedAt: string
 * }
 * @phpstan-type ParticipantRow array{
 *   id: int,
 *   sessionId: int,
 *   userToken: string,
 *   displayName: string,
 *   role: string,
 *   isBanned: bool,
 *   lastSeenAt: string
 * }
 */
interface PlanningPokerRepositoryInterface
{
    /**
     * @param list<array{title: string, description: string|null}> $initialRounds
     * @return array{sessionId: int, activeRoundId: int, moderatorId: int}
     */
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
    ): array;

    /**
     * @return SessionRow|null
     */
    public function findSessionByToken(string $sessionToken): ?array;

    public function touchSessionActivity(int $sessionId, DateTimeImmutable $now): void;

    /**
     * @return ParticipantRow|null
     */
    public function findParticipantByToken(int $sessionId, string $userToken): ?array;

    /**
     * @return ParticipantRow|null
     */
    public function findParticipantById(int $sessionId, int $participantId): ?array;

    /**
     * @return ParticipantRow
     */
    public function upsertParticipant(
        int $sessionId,
        string $userToken,
        string $displayName,
        DateTimeImmutable $now,
        ?string $ipAddress = null,
    ): array;

    public function touchParticipant(int $participantId, DateTimeImmutable $now): void;

    /**
     * @return list<ParticipantRow>
     */
    public function listParticipants(int $sessionId): array;

    public function banParticipant(int $sessionId, int $participantId, ?int $activeVotingRoundId): void;

    /**
     * @return list<RoundRow>
     */
    public function listRounds(int $sessionId): array;

    /**
     * @return RoundRow|null
     */
    public function findRound(int $sessionId, int $roundId): ?array;

    /**
     * @return RoundRow
     */
    public function addRound(int $sessionId, string $title, ?string $description): array;

    public function setActiveRound(int $sessionId, int $roundId, DateTimeImmutable $now): void;

    /**
     * @return array<int, string> Map of participantId => cardValue for a round
     */
    public function listVotesForRound(int $roundId): array;

    /**
     * @return array<int, array<int, string>> Map of roundId => (participantId => cardValue)
     */
    public function listVotesForSession(int $sessionId): array;

    /**
     * Atomically records/updates a vote and auto-reveals if all online non-banned participants have voted.
     *
     * @return array{autoRevealed: bool}
     */
    public function castVoteAndCheckAutoReveal(
        int $sessionId,
        int $roundId,
        int $participantId,
        string $cardValue,
        DateTimeImmutable $now,
        int $offlineTimeoutSeconds,
    ): array;

    /**
     * Checks if an open voting round should auto-reveal (e.g. after someone goes offline or is banned).
     */
    public function checkAutoRevealOnPolling(
        int $sessionId,
        int $roundId,
        DateTimeImmutable $now,
        int $offlineTimeoutSeconds,
    ): bool;

    public function revealRound(int $sessionId, int $roundId, DateTimeImmutable $now): void;

    public function resetRound(int $sessionId, int $roundId, DateTimeImmutable $now): void;

    /**
     * Archives a revealed simplified-mode round (preserving votes and saving its stats snapshot)
     * and atomically creates and activates the next round (`Round N+1`).
     *
     * @param array<string, mixed> $statsSnapshot
     * @return RoundRow
     */
    public function archiveAndAdvanceRound(
        int $sessionId,
        int $roundId,
        array $statsSnapshot,
        DateTimeImmutable $now,
    ): array;

    /**
     * @param array<string, mixed> $statsSnapshot
     */
    public function acceptRound(
        int $sessionId,
        int $roundId,
        string $acceptedVote,
        array $statsSnapshot,
        DateTimeImmutable $now,
    ): void;
}
