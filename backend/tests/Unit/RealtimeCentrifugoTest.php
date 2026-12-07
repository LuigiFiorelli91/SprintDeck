<?php

declare(strict_types=1);

namespace SprintDeck\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Ramsey\Uuid\Uuid;
use RuntimeException;
use Slim\App;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\Factory\StreamFactory;
use SprintDeck\AppFactory;
use SprintDeck\Common\ClockInterface;
use SprintDeck\Config\AppConfig;
use SprintDeck\Integrations\Realtime\CentrifugoPublisher;
use SprintDeck\Integrations\Realtime\CentrifugoTokenGenerator;
use SprintDeck\Integrations\Realtime\RealtimePublisherInterface;
use SprintDeck\Tests\Support\InMemoryPlanningPokerRepository;

final class RealtimeCentrifugoTest extends TestCase
{
    private const string TEST_SECRET = 'test-hmac-secret-key-0123456789abcdef';
    private const string TEST_API_KEY = 'test-api-key-0123456789abcdef';

    private DateTimeImmutable $currentTime;
    private InMemoryPlanningPokerRepository $repo;

    /** @var list<array{sessionToken: string, reason: string}> */
    private array $publishedEvents = [];

    /** @var App<ContainerInterface|null> */
    private App $app;

    protected function setUp(): void
    {
        $this->currentTime = new DateTimeImmutable('2026-12-07 15:00:00', new DateTimeZone('UTC'));
        $this->repo = new InMemoryPlanningPokerRepository();
        $this->publishedEvents = [];

        $config = $this->buildConfig(true);
        $clock = new class ($this->currentTime) implements ClockInterface {
            public function __construct(public DateTimeImmutable &$time)
            {
            }

            public function now(): DateTimeImmutable
            {
                return $this->time;
            }
        };

        $spy = new class ($this->publishedEvents) implements RealtimePublisherInterface {
            /**
             * @param list<array{sessionToken: string, reason: string}> $events
             */
            public function __construct(public array &$events)
            {
            }

            public function channelForSession(string $sessionToken): string
            {
                return 'sprintdeck:room_' . hash('sha256', strtolower(trim($sessionToken)));
            }

            public function publishRoomChanged(string $sessionToken, string $reason): void
            {
                $this->events[] = ['sessionToken' => $sessionToken, 'reason' => $reason];
            }
        };

        $this->app = AppFactory::create(
            config: $config,
            projectRoot: dirname(__DIR__, 3),
            clock: $clock,
            pokerRepo: $this->repo,
            realtime: $spy,
        );
    }

    private function buildConfig(bool $realtimeEnabled): AppConfig
    {
        $raw = file_get_contents(dirname(__DIR__, 2) . '/config/config.template.json');
        self::assertIsString($raw);
        $data = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
        self::assertIsArray($data);
        $data['app']['env'] = 'test';
        if ($realtimeEnabled) {
            $data['realtime'] = [
                'driver' => 'centrifugo',
                'api_url' => 'http://127.0.0.1:8000/api',
                'api_key' => self::TEST_API_KEY,
                'token_hmac_secret' => self::TEST_SECRET,
                'public_ws_url' => '/realtime/connection/websocket',
                'channel_namespace' => 'sprintdeck',
                'timeout_seconds' => 1.5,
            ];
        }

        return AppConfig::fromArray($data);
    }

    /**
     * @param array<string, mixed>|null $payload
     * @param array<string, string> $headers
     * @return array{status: int, body: array<string, mixed>, raw: string}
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
        if ($raw !== '') {
            $tmp = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
            if (is_array($tmp)) {
                $decoded = $tmp;
            }
        }

        return [
            'status' => $res->getStatusCode(),
            'body' => $decoded,
            'raw' => $raw,
        ];
    }

    public function testCentrifugoTokenGeneratorProducesValidHs256Jwts(): void
    {
        $gen = new CentrifugoTokenGenerator(self::TEST_SECRET);
        $now = 1796655600;
        $connToken = $gen->generateConnectionToken('p:42', $now, 3600);
        $subToken = $gen->generateSubscriptionToken('p:42', 'sprintdeck:room_abc', $now, 3600);

        foreach ([$connToken, $subToken] as $jwt) {
            $parts = explode('.', $jwt);
            self::assertCount(3, $parts);
            $expectedSig = rtrim(strtr(base64_encode(hash_hmac('sha256', $parts[0] . '.' . $parts[1], self::TEST_SECRET, true)), '+/', '-_'), '=');
            self::assertSame($expectedSig, $parts[2]);
        }

        $subPayload = json_decode((string) base64_decode(strtr(explode('.', $subToken)[1], '-_', '+/')), true, 16, JSON_THROW_ON_ERROR);
        self::assertIsArray($subPayload);
        self::assertSame('p:42', $subPayload['sub']);
        self::assertSame('sprintdeck:room_abc', $subPayload['channel']);
        self::assertSame($now + 3600, $subPayload['exp']);
    }

    public function testCentrifugoPublisherSendsExpectedPayloadAndNeverThrowsOnFailure(): void
    {
        $config = $this->buildConfig(true);
        $handler = new TestHandler();
        $logger = new Logger('test', [$handler]);

        $capturedUrl = '';
        $capturedBody = '';
        /** @var array<string, string> $capturedHeaders */
        $capturedHeaders = [];
        $publisher = new CentrifugoPublisher(
            $config,
            $logger,
            static function (string $url, string $body, array $headers, float $timeout) use (&$capturedUrl, &$capturedBody, &$capturedHeaders): array {
                $capturedUrl = $url;
                $capturedBody = $body;
                $capturedHeaders = $headers;
                return ['status' => 200, 'body' => '{}'];
            },
        );

        $sessionToken = '550e8400-e29b-41d4-a716-446655440000';
        $publisher->publishRoomChanged($sessionToken, 'vote_cast');

        self::assertSame('http://127.0.0.1:8000/api/publish', $capturedUrl);
        self::assertSame(self::TEST_API_KEY, $capturedHeaders['X-API-Key'] ?? '');
        $decodedBody = json_decode($capturedBody, true, 16, JSON_THROW_ON_ERROR);
        self::assertIsArray($decodedBody);
        self::assertSame($publisher->channelForSession($sessionToken), $decodedBody['channel']);
        self::assertSame('state_changed', $decodedBody['data']['type']);
        self::assertSame('vote_cast', $decodedBody['data']['reason']);

        // Failure case: exception must be swallowed and logged as warning
        $failingPublisher = new CentrifugoPublisher(
            $config,
            $logger,
            static function (): array {
                throw new RuntimeException('Connection refused');
            },
        );
        $failingPublisher->publishRoomChanged($sessionToken, 'round_revealed');
        self::assertTrue($handler->hasWarningRecords());
    }

    public function testPublicConfigExposesOnlySafeRealtimeFields(): void
    {
        $res = $this->call('GET', '/api/v1/config/public');
        self::assertSame(200, $res['status']);
        self::assertTrue($res['body']['data']['realtime']['enabled']);
        self::assertSame('/realtime/connection/websocket', $res['body']['data']['realtime']['wsUrl']);
        self::assertStringNotContainsString(self::TEST_API_KEY, $res['raw']);
        self::assertStringNotContainsString(self::TEST_SECRET, $res['raw']);
    }

    public function testRealtimeTokenHeartbeatAndMutationPublishing(): void
    {
        $create = $this->call('POST', '/api/v1/sessions', [
            'mode' => 'simplified',
            'title' => 'Realtime Sprint',
            'moderatorName' => 'Luigi',
        ]);
        self::assertSame(201, $create['status']);
        $sessionToken = (string) $create['body']['data']['sessionToken'];
        $modToken = (string) $create['body']['data']['userToken'];
        $roundId = (int) $create['body']['data']['state']['activeRound']['id'];

        // Missing X-User-Token -> 401
        $unauth = $this->call('GET', "/api/v1/sessions/{$sessionToken}/realtime-token");
        self::assertSame(401, $unauth['status']);

        // Valid moderator -> 200 with scoped JWTs
        $tok = $this->call('GET', "/api/v1/sessions/{$sessionToken}/realtime-token", null, [
            'X-User-Token' => $modToken,
        ]);
        self::assertSame(200, $tok['status']);
        self::assertTrue($tok['body']['data']['enabled']);
        self::assertStringStartsWith('sprintdeck:room_', (string) $tok['body']['data']['channel']);
        self::assertNotEmpty($tok['body']['data']['connectionToken']);
        self::assertNotEmpty($tok['body']['data']['subscriptionToken']);

        // Heartbeat -> 200
        $hb = $this->call('POST', "/api/v1/sessions/{$sessionToken}/heartbeat", null, [
            'X-User-Token' => $modToken,
        ]);
        self::assertSame(200, $hb['status']);
        self::assertTrue($hb['body']['data']['ok']);

        // Participant joins, votes, gets banned -> events published & banned user blocked from realtime-token/heartbeat
        $partToken = Uuid::uuid4()->toString();
        $join = $this->call('POST', "/api/v1/sessions/{$sessionToken}/join", ['displayName' => 'Anna'], [
            'X-User-Token' => $partToken,
        ]);
        self::assertSame(200, $join['status']);
        $partId = (int) $join['body']['data']['me']['participantId'];

        $vote = $this->call('PUT', "/api/v1/sessions/{$sessionToken}/rounds/{$roundId}/vote", ['cardValue' => '5'], [
            'X-User-Token' => $partToken,
        ]);
        self::assertSame(200, $vote['status']);

        $reveal = $this->call('POST', "/api/v1/sessions/{$sessionToken}/rounds/{$roundId}/reveal", null, [
            'X-User-Token' => $modToken,
        ]);
        self::assertSame(200, $reveal['status']);

        $ban = $this->call('POST', "/api/v1/sessions/{$sessionToken}/participants/{$partId}/ban", null, [
            'X-User-Token' => $modToken,
        ]);
        self::assertSame(200, $ban['status']);

        // Banned participant blocked on both /realtime-token and /heartbeat
        $bannedTok = $this->call('GET', "/api/v1/sessions/{$sessionToken}/realtime-token", null, [
            'X-User-Token' => $partToken,
        ]);
        self::assertSame(403, $bannedTok['status']);
        self::assertSame('PARTICIPANT_BANNED', $bannedTok['body']['error']['code']);

        $bannedHb = $this->call('POST', "/api/v1/sessions/{$sessionToken}/heartbeat", null, [
            'X-User-Token' => $partToken,
        ]);
        self::assertSame(403, $bannedHb['status']);

        $reasons = array_column($this->publishedEvents, 'reason');
        self::assertContains('participant_joined', $reasons);
        self::assertContains('vote_cast', $reasons);
        self::assertContains('round_revealed', $reasons);
        self::assertContains('participant_banned', $reasons);
    }
}
