<?php

declare(strict_types=1);

namespace SprintDeck\Modules\Round;

use SprintDeck\Common\ClockInterface;
use SprintDeck\Common\Exception\AppException;
use SprintDeck\Common\Security\InputSanitizer;
use SprintDeck\Config\AppConfig;
use SprintDeck\Integrations\Realtime\NullRealtimePublisher;
use SprintDeck\Integrations\Realtime\RealtimePublisherInterface;
use SprintDeck\Modules\Audit\AuditRepository;
use SprintDeck\Modules\Session\PlanningPokerRepositoryInterface;
use SprintDeck\Modules\Session\SessionService;
use SprintDeck\Modules\Stats\RoundStatisticsCalculator;

final readonly class RoundService
{
    private const int MAX_ROUNDS_PER_SESSION = 200;

    public function __construct(
        private PlanningPokerRepositoryInterface $repo,
        private SessionService $sessionService,
        private AppConfig $config,
        private ClockInterface $clock,
        private ?AuditRepository $audit = null,
        private RealtimePublisherInterface $realtime = new NullRealtimePublisher(),
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function castVote(string $sessionToken, string $userToken, int $roundId, mixed $cardValueRaw, string $ipAddress): array
    {
        $session = $this->sessionService->requireActiveSession($sessionToken);
        $participant = $this->sessionService->requireJoinedParticipant($session['id'], $userToken);

        $cardValue = InputSanitizer::sanitizeSingleLine($cardValueRaw, 'cardValue', 1, 16, true);
        if (!$session['deck']->hasCard($cardValue)) {
            throw new AppException(422, 'VALIDATION_ERROR', 'Validation failed.', [
                ['field' => 'cardValue', 'reason' => 'Selected card is not available in this session deck.'],
            ]);
        }

        $result = $this->repo->castVoteAndCheckAutoReveal(
            sessionId: $session['id'],
            roundId: $roundId,
            participantId: $participant['id'],
            cardValue: $cardValue,
            now: $this->clock->now(),
            offlineTimeoutSeconds: $this->config->offlineTimeoutSeconds,
        );

        if ($result['autoRevealed']) {
            $this->audit?->record('round.revealed', 'system', 'auto', $session['id'], $ipAddress, ['roundId' => $roundId]);
        }

        $this->realtime->publishRoomChanged(
            $session['sessionToken'],
            $result['autoRevealed'] ? 'round_auto_revealed' : 'vote_cast',
        );

        return $this->sessionService->getState($sessionToken, $userToken);
    }

    /**
     * @return array<string, mixed>
     */
    public function revealRound(string $sessionToken, string $userToken, int $roundId, string $ipAddress): array
    {
        $session = $this->sessionService->requireActiveSession($sessionToken);
        $moderator = $this->sessionService->requireModerator($session['id'], $userToken);

        $round = $this->repo->findRound($session['id'], $roundId);
        if ($round === null) {
            throw new AppException(404, 'RESOURCE_NOT_FOUND', 'Round not found.');
        }

        if ($round['status'] === 'voting') {
            $this->repo->revealRound($session['id'], $roundId, $this->clock->now());
            $this->audit?->record('round.revealed', 'moderator', 'participant:' . $moderator['id'], $session['id'], $ipAddress, ['roundId' => $roundId]);
            $this->realtime->publishRoomChanged($session['sessionToken'], 'round_revealed');
        }

        return $this->sessionService->getState($sessionToken, $userToken);
    }

    /**
     * @return array<string, mixed>
     */
    public function resetRound(string $sessionToken, string $userToken, int $roundId, string $ipAddress): array
    {
        $session = $this->sessionService->requireActiveSession($sessionToken);
        $moderator = $this->sessionService->requireModerator($session['id'], $userToken);

        $round = $this->repo->findRound($session['id'], $roundId);
        if ($round === null) {
            throw new AppException(404, 'RESOURCE_NOT_FOUND', 'Round not found.');
        }

        if ($session['mode'] === 'simplified' && $round['status'] === 'revealed') {
            $votes = $this->repo->listVotesForRound($roundId);
            if ($votes !== []) {
                $existingRounds = $this->repo->listRounds($session['id']);
                if (count($existingRounds) < self::MAX_ROUNDS_PER_SESSION) {
                    $stats = RoundStatisticsCalculator::calculate($session['deck'], array_values($votes));
                    $nextRound = $this->repo->archiveAndAdvanceRound(
                        $session['id'],
                        $roundId,
                        $stats,
                        $this->clock->now(),
                    );
                    $this->audit?->record('round.reset', 'moderator', 'participant:' . $moderator['id'], $session['id'], $ipAddress, [
                        'roundId' => $roundId,
                        'archived' => true,
                        'nextRoundId' => $nextRound['id'],
                    ]);
                    $this->realtime->publishRoomChanged($session['sessionToken'], 'round_reset');

                    return $this->sessionService->getState($sessionToken, $userToken);
                }
            }
        }

        $this->repo->resetRound($session['id'], $roundId, $this->clock->now());
        $this->audit?->record('round.reset', 'moderator', 'participant:' . $moderator['id'], $session['id'], $ipAddress, ['roundId' => $roundId]);
        $this->realtime->publishRoomChanged($session['sessionToken'], 'round_reset');

        return $this->sessionService->getState($sessionToken, $userToken);
    }

    /**
     * @return array<string, mixed>
     */
    public function addRound(string $sessionToken, string $userToken, mixed $titleRaw, mixed $descriptionRaw): array
    {
        $session = $this->sessionService->requireActiveSession($sessionToken);
        $this->sessionService->requireModerator($session['id'], $userToken);

        if ($session['mode'] !== 'complete') {
            throw new AppException(409, 'MODE_NOT_COMPLETE', 'Adding rounds is only available in Complete mode.');
        }

        $existing = $this->repo->listRounds($session['id']);
        if (count($existing) >= self::MAX_ROUNDS_PER_SESSION) {
            throw new AppException(422, 'VALIDATION_ERROR', 'Validation failed.', [
                ['field' => 'rounds', 'reason' => sprintf('Maximum %d rounds per session reached.', self::MAX_ROUNDS_PER_SESSION)],
            ]);
        }

        $title = InputSanitizer::sanitizeSingleLine($titleRaw, 'title', 1, 160, true);
        $descRaw = InputSanitizer::sanitizeMultiLine($descriptionRaw, 'description', 0, 2000, false);
        $description = $descRaw !== '' ? $descRaw : null;

        $this->repo->addRound($session['id'], $title, $description);
        $this->realtime->publishRoomChanged($session['sessionToken'], 'round_created');

        return $this->sessionService->getState($sessionToken, $userToken);
    }

    /**
     * @return array<string, mixed>
     */
    public function activateRound(string $sessionToken, string $userToken, int $roundId): array
    {
        $session = $this->sessionService->requireActiveSession($sessionToken);
        $this->sessionService->requireModerator($session['id'], $userToken);

        if ($session['mode'] !== 'complete') {
            throw new AppException(409, 'MODE_NOT_COMPLETE', 'Navigating rounds is only available in Complete mode.');
        }

        $round = $this->repo->findRound($session['id'], $roundId);
        if ($round === null) {
            throw new AppException(404, 'RESOURCE_NOT_FOUND', 'Round not found.');
        }

        $this->repo->setActiveRound($session['id'], $roundId, $this->clock->now());
        $this->realtime->publishRoomChanged($session['sessionToken'], 'round_activated');

        return $this->sessionService->getState($sessionToken, $userToken);
    }

    /**
     * @return array<string, mixed>
     */
    public function acceptRound(string $sessionToken, string $userToken, int $roundId, mixed $acceptedVoteRaw, string $ipAddress): array
    {
        $session = $this->sessionService->requireActiveSession($sessionToken);
        $moderator = $this->sessionService->requireModerator($session['id'], $userToken);

        if ($session['mode'] !== 'complete') {
            throw new AppException(409, 'MODE_NOT_COMPLETE', 'Accepting round votes is only available in Complete mode.');
        }

        $round = $this->repo->findRound($session['id'], $roundId);
        if ($round === null) {
            throw new AppException(404, 'RESOURCE_NOT_FOUND', 'Round not found.');
        }
        if ($round['status'] !== 'revealed') {
            throw new AppException(409, 'ROUND_NOT_REVEALED', 'Cards must be revealed before accepting a final vote.');
        }

        $acceptedVote = InputSanitizer::sanitizeSingleLine($acceptedVoteRaw, 'acceptedVote', 1, 16, true);
        if (!$session['deck']->hasCard($acceptedVote)) {
            throw new AppException(422, 'VALIDATION_ERROR', 'Validation failed.', [
                ['field' => 'acceptedVote', 'reason' => 'Accepted vote must belong to the active session deck.'],
            ]);
        }

        $votes = $this->repo->listVotesForRound($roundId);
        $stats = RoundStatisticsCalculator::calculate($session['deck'], array_values($votes));

        $this->repo->acceptRound($session['id'], $roundId, $acceptedVote, $stats, $this->clock->now());
        $this->audit?->record('round.accepted', 'moderator', 'participant:' . $moderator['id'], $session['id'], $ipAddress, [
            'roundId' => $roundId,
            'acceptedVote' => $acceptedVote,
        ]);
        $this->realtime->publishRoomChanged($session['sessionToken'], 'round_accepted');

        return $this->sessionService->getState($sessionToken, $userToken);
    }
}
