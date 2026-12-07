<?php

declare(strict_types=1);

namespace SprintDeck\Tests\Unit;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Ramsey\Uuid\Uuid;
use Slim\App;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\Factory\StreamFactory;
use SprintDeck\AppFactory;
use SprintDeck\Common\ClockInterface;
use SprintDeck\Config\AppConfig;
use SprintDeck\Tests\Support\InMemoryPlanningPokerRepository;

final class PlanningPokerApiTest extends TestCase
{
    private DateTimeImmutable $currentTime;
    private InMemoryPlanningPokerRepository $repo;

    /** @var App<ContainerInterface|null> */
    private App $app;

    protected function setUp(): void
    {
        $this->currentTime = new DateTimeImmutable('2026-12-06 20:00:00', new DateTimeZone('UTC'));
        $this->repo = new InMemoryPlanningPokerRepository();

        $raw = file_get_contents(dirname(__DIR__, 2) . '/config/config.template.json');
        self::assertIsString($raw);
        $data = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
        self::assertIsArray($data);
        $data['app']['env'] = 'test';
        $config = AppConfig::fromArray($data);

        $clock = new class ($this->currentTime) implements ClockInterface {
            public function __construct(public DateTimeImmutable &$time)
            {
            }

            public function now(): DateTimeImmutable
            {
                return $this->time;
            }
        };

        $this->app = AppFactory::create(
            config: $config,
            projectRoot: dirname(__DIR__, 3),
            clock: $clock,
            pokerRepo: $this->repo,
        );
    }

    /**
     * @param array<string, mixed>|null $payload
     * @param array<string, string> $headers
     * @return array{status: int, body: array<string, mixed>, raw: string, contentType: string}
     */
    private function call(string $method, string $path, ?array $payload = null, array $headers = []): array
    {
        $req = (new ServerRequestFactory())->createServerRequest($method, $path);
        foreach ($headers as $k => $v) {
            $req = $req->withHeader($k, $v);
        }
        if ($payload !== null) {
            $req = $req->withBody((new StreamFactory())->createStream(json_encode($payload, JSON_THROW_ON_ERROR)));
        }
        $res = $this->app->handle($req);
        $raw = (string) $res->getBody();
        $decoded = [];
        if (str_contains($res->getHeaderLine('Content-Type'), 'application/json') && $raw !== '') {
            $tmp = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
            if (is_array($tmp)) {
                $decoded = $tmp;
            }
        }

        return [
            'status' => $res->getStatusCode(),
            'body' => $decoded,
            'raw' => $raw,
            'contentType' => $res->getHeaderLine('Content-Type'),
        ];
    }

    public function testFullCompleteModeLifecycleVotingAutoRevealAcceptReopenAndExport(): void
    {
        // 1. Moderator creates a Complete session with XSS attempt and CSV formula in round title
        $create = $this->call('POST', '/api/v1/sessions', [
            'mode' => 'complete',
            'title' => '<b>Sprint 24</b>',
            'description' => 'Backend refinement',
            'moderatorName' => 'Luigi',
            'deck' => [
                'type' => 'modified_fibonacci',
                'allowZero' => true,
                'maxValue' => '20',
                'allowQuestion' => true,
                'allowCoffee' => true,
            ],
            'initialRounds' => [
                ['title' => '=CMD|calc US-101', 'description' => 'Formula injection test'],
                ['title' => 'US-102 Export', 'description' => 'CSV & JSON'],
            ],
        ]);

        self::assertSame(201, $create['status']);
        $sessionToken = (string) $create['body']['data']['sessionToken'];
        $modToken = (string) $create['body']['data']['userToken'];
        $round1Id = (int) $create['body']['data']['state']['activeRound']['id'];
        self::assertSame('Sprint 24', $create['body']['data']['state']['session']['title']);

        // 2. Participant joins via link
        $partToken = Uuid::uuid4()->toString();
        $join = $this->call('POST', "/api/v1/sessions/{$sessionToken}/join", ['displayName' => 'Elena'], [
            'X-User-Token' => $partToken,
        ]);
        self::assertSame(200, $join['status']);
        self::assertCount(2, $join['body']['data']['participants']);

        // 3. Moderator votes "5" -> still voting, Elena cannot see Luigi's vote
        $v1 = $this->call('PUT', "/api/v1/sessions/{$sessionToken}/rounds/{$round1Id}/vote", ['cardValue' => '5'], [
            'X-User-Token' => $modToken,
        ]);
        self::assertSame(200, $v1['status']);
        self::assertSame('voting', $v1['body']['data']['activeRound']['status']);

        $elenaPoll = $this->call('GET', "/api/v1/sessions/{$sessionToken}/state", null, [
            'X-User-Token' => $partToken,
        ]);
        self::assertSame(200, $elenaPoll['status']);
        self::assertNull($elenaPoll['body']['data']['participants'][0]['vote']);
        self::assertTrue($elenaPoll['body']['data']['participants'][0]['hasVoted']);

        // 4. Participant tries to cast card outside deck ("100" > maxValue 20) -> 422
        $badCard = $this->call('PUT', "/api/v1/sessions/{$sessionToken}/rounds/{$round1Id}/vote", ['cardValue' => '100'], [
            'X-User-Token' => $partToken,
        ]);
        self::assertSame(422, $badCard['status']);

        // 5. Participant votes "13" -> all online voted -> auto-reveal + statistics + spread advice
        $v2 = $this->call('PUT', "/api/v1/sessions/{$sessionToken}/rounds/{$round1Id}/vote", ['cardValue' => '13'], [
            'X-User-Token' => $partToken,
        ]);
        self::assertSame(200, $v2['status']);
        self::assertSame('revealed', $v2['body']['data']['activeRound']['status']);
        self::assertSame(9, $v2['body']['data']['activeRound']['statistics']['average']);
        self::assertSame('8', $v2['body']['data']['activeRound']['statistics']['nearestDeckValue']);
        self::assertSame('DISCUSS_SPREAD_AND_REVOTE', $v2['body']['data']['activeRound']['statistics']['adviceCode']);

        // 6. Late vote on revealed round -> 409 ROUND_NOT_VOTING
        $lateVote = $this->call('PUT', "/api/v1/sessions/{$sessionToken}/rounds/{$round1Id}/vote", ['cardValue' => '8'], [
            'X-User-Token' => $partToken,
        ]);
        self::assertSame(409, $lateVote['status']);
        self::assertSame('ROUND_NOT_VOTING', $lateVote['body']['error']['code']);

        // 7. Participant cannot accept or reset or add round -> 403 FORBIDDEN
        self::assertSame(403, $this->call('POST', "/api/v1/sessions/{$sessionToken}/rounds/{$round1Id}/accept", ['acceptedVote' => '8'], ['X-User-Token' => $partToken])['status']);
        self::assertSame(403, $this->call('POST', "/api/v1/sessions/{$sessionToken}/rounds/{$round1Id}/reset", null, ['X-User-Token' => $partToken])['status']);
        self::assertSame(403, $this->call('POST', "/api/v1/sessions/{$sessionToken}/rounds", ['title' => 'Hack'], ['X-User-Token' => $partToken])['status']);

        // 8. Moderator accepts vote "8" (any card in deck allowed)
        $accept = $this->call('POST', "/api/v1/sessions/{$sessionToken}/rounds/{$round1Id}/accept", ['acceptedVote' => '8'], [
            'X-User-Token' => $modToken,
        ]);
        self::assertSame(200, $accept['status']);
        self::assertSame('accepted', $accept['body']['data']['activeRound']['status']);
        self::assertSame('8', $accept['body']['data']['activeRound']['acceptedVote']);

        // 9. Moderator adds a 3rd round and navigates to round 2
        $addRound = $this->call('POST', "/api/v1/sessions/{$sessionToken}/rounds", ['title' => 'US-103 Audit'], [
            'X-User-Token' => $modToken,
        ]);
        self::assertSame(201, $addRound['status']);
        self::assertCount(3, $addRound['body']['data']['rounds']);

        $round2Id = (int) $addRound['body']['data']['rounds'][1]['id'];
        $nav = $this->call('POST', "/api/v1/sessions/{$sessionToken}/rounds/{$round2Id}/activate", null, [
            'X-User-Token' => $modToken,
        ]);
        self::assertSame(200, $nav['status']);
        self::assertSame($round2Id, $nav['body']['data']['session']['activeRoundId']);

        // 10. Export CSV (must neutralize formula '=CMD|calc US-101') & JSON
        $csv = $this->call('GET', "/api/v1/sessions/{$sessionToken}/export?format=csv", null, ['X-User-Token' => $modToken]);
        self::assertSame(200, $csv['status']);
        self::assertStringContainsString('text/csv', $csv['contentType']);
        self::assertStringContainsString("'=CMD|calc US-101", $csv['raw']);

        $jsonExport = $this->call('GET', "/api/v1/sessions/{$sessionToken}/export?format=json", null, ['X-User-Token' => $modToken]);
        self::assertSame(200, $jsonExport['status']);
        self::assertCount(3, $jsonExport['body']['rounds']);
        self::assertSame('8', $jsonExport['body']['rounds'][0]['acceptedVote']);

        // 11. Moderator reopens accepted round 1 via reset
        $reopen = $this->call('POST', "/api/v1/sessions/{$sessionToken}/rounds/{$round1Id}/reset", null, [
            'X-User-Token' => $modToken,
        ]);
        self::assertSame(200, $reopen['status']);
        self::assertSame('voting', $reopen['body']['data']['rounds'][0]['status']);
        self::assertNull($reopen['body']['data']['rounds'][0]['acceptedVote']);
    }

    public function testOfflineParticipantDoesNotBlockAutoRevealAndBanRemovesVote(): void
    {
        $create = $this->call('POST', '/api/v1/sessions', [
            'mode' => 'simplified',
            'title' => 'Quick Poker',
            'moderatorName' => 'Mod',
        ]);
        self::assertSame('fibonacci', $create['body']['data']['state']['session']['deck']['type']);
        self::assertSame('21', $create['body']['data']['state']['session']['deck']['maxValue']);
        $sessionToken = (string) $create['body']['data']['sessionToken'];
        $modToken = (string) $create['body']['data']['userToken'];
        $roundId = (int) $create['body']['data']['state']['activeRound']['id'];

        $p1Token = Uuid::uuid4()->toString();
        $p2Token = Uuid::uuid4()->toString();
        $this->call('POST', "/api/v1/sessions/{$sessionToken}/join", ['displayName' => 'Alice'], ['X-User-Token' => $p1Token]);
        $p2Join = $this->call('POST', "/api/v1/sessions/{$sessionToken}/join", ['displayName' => 'Bob'], ['X-User-Token' => $p2Token]);
        $bobId = (int) $p2Join['body']['data']['me']['participantId'];

        // Ban Bob -> Bob receives 403 PARTICIPANT_BANNED
        $ban = $this->call('POST', "/api/v1/sessions/{$sessionToken}/participants/{$bobId}/ban", null, ['X-User-Token' => $modToken]);
        self::assertSame(200, $ban['status']);
        $bobPoll = $this->call('GET', "/api/v1/sessions/{$sessionToken}/state", null, ['X-User-Token' => $p2Token]);
        self::assertSame(403, $bobPoll['status']);
        self::assertSame('PARTICIPANT_BANNED', $bobPoll['body']['error']['code']);

        // Advance clock 20 seconds (> 15s offline timeout) -> Alice goes offline
        $this->currentTime = $this->currentTime->add(new DateInterval('PT20S'));

        // Mod votes "3" -> since Alice is offline and Bob is banned, Mod is the only online participant -> auto-reveal!
        $vote = $this->call('PUT', "/api/v1/sessions/{$sessionToken}/rounds/{$roundId}/vote", ['cardValue' => '3'], [
            'X-User-Token' => $modToken,
        ]);
        self::assertSame(200, $vote['status']);
        self::assertSame('revealed', $vote['body']['data']['activeRound']['status']);

        // Advance clock 61 days -> session expires -> 410 SESSION_EXPIRED
        $this->currentTime = $this->currentTime->add(new DateInterval('P61D'));
        $expired = $this->call('GET', "/api/v1/sessions/{$sessionToken}/state", null, ['X-User-Token' => $modToken]);
        self::assertSame(410, $expired['status']);
        self::assertSame('SESSION_EXPIRED', $expired['body']['error']['code']);
    }

    public function testCrossSessionIdorIsBlockedWith404(): void
    {
        $sA = $this->call('POST', '/api/v1/sessions', ['mode' => 'complete', 'title' => 'Session A', 'moderatorName' => 'ModA']);
        $sB = $this->call('POST', '/api/v1/sessions', ['mode' => 'complete', 'title' => 'Session B', 'moderatorName' => 'ModB']);

        $tokenA = (string) $sA['body']['data']['sessionToken'];
        $modA = (string) $sA['body']['data']['userToken'];
        $roundBId = (int) $sB['body']['data']['state']['activeRound']['id'];

        // ModA attempts to reveal Session B's round via Session A's URL -> 404
        $idor = $this->call('POST', "/api/v1/sessions/{$tokenA}/rounds/{$roundBId}/reveal", null, ['X-User-Token' => $modA]);
        self::assertSame(404, $idor['status']);
    }

    public function testSimplifiedModeResetArchivesRevealedRoundAndPreservesHistory(): void
    {
        $create = $this->call('POST', '/api/v1/sessions', [
            'mode' => 'simplified',
            'title' => 'Quick Refinement',
            'moderatorName' => 'Luigi',
            'deck' => ['type' => 'fibonacci', 'allowZero' => true, 'maxValue' => '21', 'allowQuestion' => true, 'allowCoffee' => true],
        ]);
        self::assertSame(201, $create['status']);
        $sessionToken = (string) $create['body']['data']['sessionToken'];
        $modToken = (string) $create['body']['data']['userToken'];
        $round1Id = (int) $create['body']['data']['state']['activeRound']['id'];
        self::assertSame('Round 1', $create['body']['data']['state']['activeRound']['title']);

        $pToken = '44444444-4444-4444-8444-444444444444';
        $join = $this->call('POST', "/api/v1/sessions/{$sessionToken}/join", ['displayName' => 'Alice'], ['X-User-Token' => $pToken]);
        self::assertSame(200, $join['status']);

        // Moderator votes 5; while still voting, rounds[] must NOT leak votes or statistics
        $voteMod = $this->call('PUT', "/api/v1/sessions/{$sessionToken}/rounds/{$round1Id}/vote", ['cardValue' => '5'], ['X-User-Token' => $modToken]);
        self::assertSame(200, $voteMod['status']);
        self::assertSame('voting', $voteMod['body']['data']['activeRound']['status']);
        self::assertSame([], $voteMod['body']['data']['rounds'][0]['votes']);
        self::assertNull($voteMod['body']['data']['rounds'][0]['statistics']);
        self::assertNull($voteMod['body']['data']['rounds'][0]['completedAt']);

        // Participant votes 8 -> triggers auto-reveal
        $voteP = $this->call('PUT', "/api/v1/sessions/{$sessionToken}/rounds/{$round1Id}/vote", ['cardValue' => '8'], ['X-User-Token' => $pToken]);
        self::assertSame('revealed', $voteP['body']['data']['activeRound']['status']);

        // Resetting a revealed round with votes archives Round 1 and advances to Round 2
        $reset1 = $this->call('POST', "/api/v1/sessions/{$sessionToken}/rounds/{$round1Id}/reset", null, ['X-User-Token' => $modToken]);
        self::assertSame(200, $reset1['status']);
        $stateAfterReset = $reset1['body']['data'];
        $round2Id = (int) $stateAfterReset['activeRound']['id'];

        self::assertNotSame($round1Id, $round2Id);
        self::assertSame(2, $stateAfterReset['activeRound']['position']);
        self::assertSame('Round 2', $stateAfterReset['activeRound']['title']);
        self::assertSame('voting', $stateAfterReset['activeRound']['status']);
        self::assertCount(2, $stateAfterReset['rounds']);

        $archived = $stateAfterReset['rounds'][0];
        self::assertSame($round1Id, $archived['id']);
        self::assertSame('revealed', $archived['status']);
        self::assertSame(2, $archived['votesCount']);
        self::assertSame(6.5, $archived['statistics']['average']);
        self::assertNotNull($archived['completedAt']);
        self::assertCount(2, $archived['votes']);

        // Resetting Round 2 while voting (0 votes) must NOT create a Round 3
        $resetEmpty = $this->call('POST', "/api/v1/sessions/{$sessionToken}/rounds/{$round2Id}/reset", null, ['X-User-Token' => $modToken]);
        self::assertSame(200, $resetEmpty['status']);
        self::assertSame($round2Id, $resetEmpty['body']['data']['activeRound']['id']);
        self::assertCount(2, $resetEmpty['body']['data']['rounds']);

        // Partial vote before reveal + reset -> resets in place, no Round 3 and no leaked vote
        $this->call('PUT', "/api/v1/sessions/{$sessionToken}/rounds/{$round2Id}/vote", ['cardValue' => '3'], ['X-User-Token' => $modToken]);
        $resetBeforeReveal = $this->call('POST', "/api/v1/sessions/{$sessionToken}/rounds/{$round2Id}/reset", null, ['X-User-Token' => $modToken]);
        self::assertSame(200, $resetBeforeReveal['status']);
        self::assertSame($round2Id, $resetBeforeReveal['body']['data']['activeRound']['id']);
        self::assertCount(2, $resetBeforeReveal['body']['data']['rounds']);
        self::assertSame(0, $resetBeforeReveal['body']['data']['rounds'][1]['votesCount']);
        self::assertSame([], $resetBeforeReveal['body']['data']['rounds'][1]['votes']);
    }
}
