<?php

declare(strict_types=1);

namespace SprintDeck\Modules\Session;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Ramsey\Uuid\Uuid;
use SprintDeck\Common\ClockInterface;
use SprintDeck\Common\Exception\AppException;
use SprintDeck\Common\Security\InputSanitizer;
use SprintDeck\Config\AppConfig;
use SprintDeck\Integrations\Realtime\CentrifugoTokenGenerator;
use SprintDeck\Integrations\Realtime\NullRealtimePublisher;
use SprintDeck\Integrations\Realtime\RealtimePublisherInterface;
use SprintDeck\Modules\Audit\AuditRepository;
use SprintDeck\Modules\Deck\DeckBuilder;
use SprintDeck\Modules\Stats\RoundStatisticsCalculator;

final readonly class SessionService
{
    private const int MAX_INITIAL_ROUNDS = 100;

    public function __construct(
        private PlanningPokerRepositoryInterface $repo,
        private AppConfig $config,
        private ClockInterface $clock,
        private ?AuditRepository $audit = null,
        private RealtimePublisherInterface $realtime = new NullRealtimePublisher(),
    ) {
    }

    /**
     * @param array<mixed, mixed> $input
     * @return array<string, mixed>
     */
    public function createSession(array $input, ?string $incomingUserToken, string $ipAddress): array
    {
        $mode = is_string($input['mode'] ?? null) ? trim($input['mode']) : 'simplified';
        if (!in_array($mode, ['simplified', 'complete'], true)) {
            throw new AppException(422, 'VALIDATION_ERROR', 'Validation failed.', [
                ['field' => 'mode', 'reason' => 'Mode must be simplified or complete.'],
            ]);
        }

        $title = InputSanitizer::sanitizeSingleLine($input['title'] ?? null, 'title', 1, 120, true);
        $descriptionRaw = InputSanitizer::sanitizeMultiLine($input['description'] ?? null, 'description', 0, 1000, false);
        $description = $descriptionRaw !== '' ? $descriptionRaw : null;
        $moderatorName = InputSanitizer::sanitizeSingleLine($input['moderatorName'] ?? null, 'moderatorName', 1, 40, false);

        $deckInput = is_array($input['deck'] ?? null) ? $input['deck'] : [];
        $deckType = is_string($deckInput['type'] ?? null) ? trim($deckInput['type']) : 'fibonacci';
        $allowZero = isset($deckInput['allowZero']) ? (bool) $deckInput['allowZero'] : true;
        $maxValue = is_string($deckInput['maxValue'] ?? null)
            ? $deckInput['maxValue']
            : ($deckType === 'fibonacci' ? '21' : null);
        $allowQuestion = isset($deckInput['allowQuestion']) ? (bool) $deckInput['allowQuestion'] : true;
        $allowCoffee = isset($deckInput['allowCoffee']) ? (bool) $deckInput['allowCoffee'] : true;

        $deck = DeckBuilder::build($deckType, $allowZero, $maxValue, $allowQuestion, $allowCoffee);

        $initialRounds = [];
        if ($mode === 'complete' && isset($input['initialRounds'])) {
            if (!is_array($input['initialRounds']) || count($input['initialRounds']) > self::MAX_INITIAL_ROUNDS) {
                throw new AppException(422, 'VALIDATION_ERROR', 'Validation failed.', [
                    ['field' => 'initialRounds', 'reason' => sprintf('Must be an array of at most %d rounds.', self::MAX_INITIAL_ROUNDS)],
                ]);
            }
            foreach ($input['initialRounds'] as $idx => $r) {
                if (!is_array($r)) {
                    throw new AppException(422, 'VALIDATION_ERROR', 'Validation failed.', [
                        ['field' => "initialRounds.{$idx}", 'reason' => 'Round entry must be an object.'],
                    ]);
                }
                $rTitle = InputSanitizer::sanitizeSingleLine($r['title'] ?? null, "initialRounds.{$idx}.title", 1, 160, true);
                $rDescRaw = InputSanitizer::sanitizeMultiLine($r['description'] ?? null, "initialRounds.{$idx}.description", 0, 2000, false);
                $initialRounds[] = [
                    'title' => $rTitle,
                    'description' => $rDescRaw !== '' ? $rDescRaw : null,
                ];
            }
        }

        $sessionToken = Uuid::uuid4()->toString();
        $userToken = ($incomingUserToken !== null && Uuid::isValid(trim($incomingUserToken)))
            ? strtolower(trim($incomingUserToken))
            : Uuid::uuid4()->toString();

        $now = $this->clock->now();
        $created = $this->repo->createSession(
            sessionToken: $sessionToken,
            mode: $mode,
            title: $title,
            description: $description,
            deck: $deck,
            moderatorToken: $userToken,
            moderatorName: $moderatorName,
            initialRounds: $initialRounds,
            now: $now,
            moderatorIp: $ipAddress,
        );

        $this->audit?->record('session.created', 'moderator', 'participant:' . $created['moderatorId'], $created['sessionId'], $ipAddress, [
            'mode' => $mode,
            'deckType' => $deck->type,
        ]);

        return [
            'sessionToken' => $sessionToken,
            'userToken' => $userToken,
            'role' => 'moderator',
            'state' => $this->getState($sessionToken, $userToken),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function joinSession(string $sessionToken, string $userToken, mixed $displayNameRaw, string $ipAddress): array
    {
        $session = $this->requireActiveSession($sessionToken);
        $displayName = InputSanitizer::sanitizeSingleLine($displayNameRaw, 'displayName', 1, 40, true);

        $existing = $this->repo->findParticipantByToken($session['id'], $userToken);
        if ($existing !== null && $existing['isBanned']) {
            throw new AppException(403, 'PARTICIPANT_BANNED', 'You have been removed from this session by the moderator.');
        }

        $now = $this->clock->now();
        $participant = $this->repo->upsertParticipant($session['id'], $userToken, $displayName, $now, $ipAddress);
        $this->repo->touchSessionActivity($session['id'], $now);

        if ($existing === null) {
            $this->audit?->record('participant.joined', $participant['role'], 'participant:' . $participant['id'], $session['id'], $ipAddress, null);
        }

        $this->realtime->publishRoomChanged($session['sessionToken'], 'participant_joined');

        return $this->getState($sessionToken, $userToken);
    }

    /**
     * @return array<string, mixed>
     */
    public function getState(string $sessionToken, string $userToken): array
    {
        $session = $this->requireActiveSession($sessionToken);
        $now = $this->clock->now();
        $me = $this->repo->findParticipantByToken($session['id'], $userToken);

        if ($me !== null && $me['isBanned']) {
            throw new AppException(403, 'PARTICIPANT_BANNED', 'You have been removed from this session by the moderator.');
        }

        if ($me !== null) {
            $this->repo->touchParticipant($me['id'], $now);
            $this->repo->touchSessionActivity($session['id'], $now);
        }

        $rounds = $this->repo->listRounds($session['id']);
        $activeRound = null;
        foreach ($rounds as $r) {
            if ($r['id'] === $session['activeRoundId']) {
                $activeRound = $r;
                break;
            }
        }
        if ($activeRound === null && $rounds !== []) {
            $activeRound = $rounds[0];
        }

        // Check if offline timeout triggered auto-reveal for an open round
        if ($activeRound !== null && $activeRound['status'] === 'voting') {
            $autoRevealed = $this->repo->checkAutoRevealOnPolling(
                $session['id'],
                $activeRound['id'],
                $now,
                $this->config->offlineTimeoutSeconds,
            );
            if ($autoRevealed) {
                $this->realtime->publishRoomChanged($session['sessionToken'], 'round_auto_revealed');
                $reloaded = $this->repo->findRound($session['id'], $activeRound['id']);
                if ($reloaded !== null) {
                    $activeRound = $reloaded;
                    $rounds = $this->repo->listRounds($session['id']);
                }
            }
        }

        $participants = $this->repo->listParticipants($session['id']);
        $joined = $me !== null && $me['displayName'] !== '';
        $votesByRound = $joined ? $this->repo->listVotesForSession($session['id']) : [];
        $votesMap = $activeRound !== null
            ? ($joined ? ($votesByRound[$activeRound['id']] ?? []) : $this->repo->listVotesForRound($activeRound['id']))
            : [];
        $isRevealedOrAccepted = $activeRound !== null && $activeRound['status'] !== 'voting';
        $cutoff = $now->sub(new DateInterval('PT' . $this->config->offlineTimeoutSeconds . 'S'));

        $participantNames = [];
        $participantsOut = [];
        foreach ($participants as $p) {
            if ($p['displayName'] === '') {
                continue;
            }
            $participantNames[$p['id']] = $p['displayName'];
            $lastSeen = $this->parseUtc($p['lastSeenAt']);
            $isOnline = $p['id'] === ($me['id'] ?? -1) || $lastSeen >= $cutoff;
            $hasVoted = isset($votesMap[$p['id']]);
            $participantsOut[] = [
                'id' => $p['id'],
                'displayName' => $p['displayName'],
                'role' => $p['role'],
                'isOnline' => $isOnline,
                'hasVoted' => $hasVoted,
                'vote' => ($isRevealedOrAccepted && $hasVoted) ? $votesMap[$p['id']] : null,
            ];
        }

        $activeRoundOut = null;
        if ($activeRound !== null) {
            $stats = null;
            if ($isRevealedOrAccepted) {
                $stats = $activeRound['statsSnapshot']
                    ?? RoundStatisticsCalculator::calculate($session['deck'], array_values($votesMap));
            }
            $activeRoundOut = [
                'id' => $activeRound['id'],
                'position' => $activeRound['position'],
                'title' => $activeRound['title'],
                'description' => $activeRound['description'],
                'status' => $activeRound['status'],
                'acceptedVote' => $activeRound['acceptedVote'],
                'statistics' => $stats,
            ];
        }

        $roundsSummary = [];
        if ($joined) {
            foreach ($rounds as $r) {
                $rClosed = $r['status'] !== 'voting';
                $rVotesRaw = $votesByRound[$r['id']] ?? [];
                $rStats = null;
                $rVotesOut = [];
                $rCompletedAt = null;

                if ($rClosed) {
                    $rStats = $r['statsSnapshot']
                        ?? ($rVotesRaw !== []
                            ? RoundStatisticsCalculator::calculate($session['deck'], array_values($rVotesRaw))
                            : null);
                    foreach ($rVotesRaw as $pid => $cardVal) {
                        $rVotesOut[] = [
                            'participantId' => $pid,
                            'displayName' => $participantNames[$pid] ?? ('#' . $pid),
                            'cardValue' => $cardVal,
                        ];
                    }
                    $rCompletedAt = $this->parseUtc($r['updatedAt'])->format('Y-m-d\TH:i:s\Z');
                }

                $roundsSummary[] = [
                    'id' => $r['id'],
                    'position' => $r['position'],
                    'title' => $r['title'],
                    'description' => $r['description'],
                    'status' => $r['status'],
                    'acceptedVote' => $r['acceptedVote'],
                    'votesCount' => count($rVotesRaw),
                    'completedAt' => $rCompletedAt,
                    'statistics' => $rStats,
                    'votes' => $rVotesOut,
                ];
            }
        }

        return [
            'session' => [
                'sessionToken' => $session['sessionToken'],
                'mode' => $session['mode'],
                'title' => $session['title'],
                'description' => $session['description'],
                'deck' => $session['deck']->toArray(),
                'activeRoundId' => $activeRound !== null ? $activeRound['id'] : null,
                'pollingIntervalSeconds' => $this->config->pollingIntervalSeconds,
                'offlineTimeoutSeconds' => $this->config->offlineTimeoutSeconds,
            ],
            'me' => [
                'participantId' => $me !== null ? $me['id'] : null,
                'displayName' => $me !== null ? $me['displayName'] : '',
                'role' => $me !== null ? $me['role'] : 'participant',
                'joined' => $joined,
                'myVote' => ($me !== null && isset($votesMap[$me['id']])) ? $votesMap[$me['id']] : null,
            ],
            'participants' => $joined ? $participantsOut : [],
            'activeRound' => $joined ? $activeRoundOut : null,
            'rounds' => $joined ? $roundsSummary : [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function banParticipant(string $sessionToken, string $userToken, int $targetParticipantId, string $ipAddress): array
    {
        $session = $this->requireActiveSession($sessionToken);
        $moderator = $this->requireModerator($session['id'], $userToken);

        if ($moderator['id'] === $targetParticipantId) {
            throw new AppException(422, 'CANNOT_BAN_SELF', 'Moderator cannot ban themselves.');
        }

        $target = $this->repo->findParticipantById($session['id'], $targetParticipantId);
        if ($target === null) {
            throw new AppException(404, 'RESOURCE_NOT_FOUND', 'Participant not found.');
        }

        $activeVotingRoundId = null;
        if ($session['activeRoundId'] !== null) {
            $activeRound = $this->repo->findRound($session['id'], $session['activeRoundId']);
            if ($activeRound !== null && $activeRound['status'] === 'voting') {
                $activeVotingRoundId = $activeRound['id'];
            }
        }

        $this->repo->banParticipant($session['id'], $targetParticipantId, $activeVotingRoundId);
        $this->audit?->record('participant.banned', 'moderator', 'participant:' . $moderator['id'], $session['id'], $ipAddress, [
            'bannedParticipantId' => $targetParticipantId,
        ]);
        $this->realtime->publishRoomChanged($session['sessionToken'], 'participant_banned');

        return $this->getState($sessionToken, $userToken);
    }

    /**
     * @return array<string, mixed>
     */
    public function issueRealtimeToken(string $sessionToken, string $userToken): array
    {
        $session = $this->requireActiveSession($sessionToken);
        $me = $this->repo->findParticipantByToken($session['id'], $userToken);

        if ($me !== null && $me['isBanned']) {
            throw new AppException(403, 'PARTICIPANT_BANNED', 'You have been removed from this session by the moderator.');
        }

        if (!$this->config->isRealtimeEnabled()) {
            return [
                'enabled' => false,
                'wsUrl' => null,
                'channel' => null,
                'connectionToken' => null,
                'subscriptionToken' => null,
                'expiresAt' => null,
            ];
        }

        $nowUnix = $this->clock->now()->getTimestamp();
        $ttlSeconds = 3600;
        $subject = $me !== null
            ? 'p:' . $me['id']
            : 'anon:' . substr(hash('sha256', strtolower(trim($userToken))), 0, 16);
        $channel = $this->realtime->channelForSession($session['sessionToken']);

        $generator = new CentrifugoTokenGenerator($this->config->realtimeTokenHmacSecret);

        return [
            'enabled' => true,
            'wsUrl' => $this->config->realtimePublicWsUrl,
            'channel' => $channel,
            'connectionToken' => $generator->generateConnectionToken($subject, $nowUnix, $ttlSeconds),
            'subscriptionToken' => $generator->generateSubscriptionToken($subject, $channel, $nowUnix, $ttlSeconds),
            'expiresAt' => gmdate('Y-m-d\TH:i:s\Z', $nowUnix + $ttlSeconds),
        ];
    }

    /**
     * @return array{ok: bool, serverTime: string}
     */
    public function heartbeat(string $sessionToken, string $userToken): array
    {
        $session = $this->requireActiveSession($sessionToken);
        $now = $this->clock->now();
        $me = $this->repo->findParticipantByToken($session['id'], $userToken);

        if ($me !== null && $me['isBanned']) {
            throw new AppException(403, 'PARTICIPANT_BANNED', 'You have been removed from this session by the moderator.');
        }

        if ($me !== null) {
            $this->repo->touchParticipant($me['id'], $now);
            $this->repo->touchSessionActivity($session['id'], $now);
        }

        if ($session['activeRoundId'] !== null) {
            $activeRound = $this->repo->findRound($session['id'], $session['activeRoundId']);
            if ($activeRound !== null && $activeRound['status'] === 'voting') {
                $autoRevealed = $this->repo->checkAutoRevealOnPolling(
                    $session['id'],
                    $activeRound['id'],
                    $now,
                    $this->config->offlineTimeoutSeconds,
                );
                if ($autoRevealed) {
                    $this->realtime->publishRoomChanged($session['sessionToken'], 'round_auto_revealed');
                }
            }
        }

        return [
            'ok' => true,
            'serverTime' => $now->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z'),
        ];
    }

    /**
     * @return array{
     *   id: int,
     *   sessionToken: string,
     *   mode: string,
     *   title: string,
     *   description: string|null,
     *   deck: \SprintDeck\Modules\Deck\DeckConfig,
     *   activeRoundId: int|null,
     *   lastActivityAt: string,
     *   createdAt: string
     * }
     */
    public function requireActiveSession(string $sessionToken): array
    {
        $token = InputSanitizer::requireUuid($sessionToken, 'sessionToken', 404);
        $session = $this->repo->findSessionByToken($token);
        if ($session === null) {
            throw new AppException(404, 'RESOURCE_NOT_FOUND', 'Session not found.');
        }

        $lastActivity = $this->parseUtc($session['lastActivityAt']);
        $cutoff = $this->clock->now()->sub(new DateInterval('P' . $this->config->sessionExpirationDays . 'D'));
        if ($lastActivity < $cutoff) {
            throw new AppException(410, 'SESSION_EXPIRED', 'This session has expired due to inactivity.');
        }

        return $session;
    }

    /**
     * @return array{id: int, sessionId: int, userToken: string, displayName: string, role: string, isBanned: bool, lastSeenAt: string}
     */
    public function requireModerator(int $sessionId, string $userToken): array
    {
        $participant = $this->repo->findParticipantByToken($sessionId, $userToken);
        if ($participant === null || $participant['isBanned'] || $participant['role'] !== 'moderator') {
            throw new AppException(403, 'FORBIDDEN', 'Only the session moderator can perform this action.');
        }

        return $participant;
    }

    /**
     * @return array{id: int, sessionId: int, userToken: string, displayName: string, role: string, isBanned: bool, lastSeenAt: string}
     */
    public function requireJoinedParticipant(int $sessionId, string $userToken): array
    {
        $participant = $this->repo->findParticipantByToken($sessionId, $userToken);
        if ($participant === null) {
            throw new AppException(401, 'UNAUTHORIZED', 'Join the session before performing this action.');
        }
        if ($participant['isBanned']) {
            throw new AppException(403, 'PARTICIPANT_BANNED', 'You have been removed from this session by the moderator.');
        }
        if ($participant['displayName'] === '') {
            throw new AppException(422, 'VALIDATION_ERROR', 'Choose a display name before voting.', [
                ['field' => 'displayName', 'reason' => 'Display name is required.'],
            ]);
        }

        return $participant;
    }

    private function parseUtc(string $timestamp): DateTimeImmutable
    {
        $dt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s.u', $timestamp, new DateTimeZone('UTC'));
        if ($dt !== false) {
            return $dt;
        }

        return new DateTimeImmutable($timestamp, new DateTimeZone('UTC'));
    }
}
