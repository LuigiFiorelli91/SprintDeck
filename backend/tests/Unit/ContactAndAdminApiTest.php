<?php

declare(strict_types=1);

namespace SprintDeck\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\Factory\StreamFactory;
use SprintDeck\AppFactory;
use SprintDeck\Common\ClockInterface;
use SprintDeck\Common\Exception\AppException;
use SprintDeck\Common\Security\RateLimiterInterface;
use SprintDeck\Config\AppConfig;
use SprintDeck\Integrations\Mail\MailerInterface;
use SprintDeck\Modules\Admin\AdminAuthService;
use SprintDeck\Modules\Admin\AdminRepositoryInterface;
use SprintDeck\Modules\Admin\AdminSessionRepositoryInterface;
use SprintDeck\Modules\Contact\ContactRepositoryInterface;

final class ContactAndAdminApiTest extends TestCase
{
    private function createConfig(string $adminPassword): AppConfig
    {
        $raw = file_get_contents(dirname(__DIR__, 2) . '/config/config.template.json');
        self::assertIsString($raw);
        $data = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
        self::assertIsArray($data);
        $data['app']['env'] = 'test';
        $data['admin']['password_hash'] = password_hash($adminPassword, PASSWORD_ARGON2ID);

        return AppConfig::fromArray($data);
    }

    public function testContactSubmissionSmtpFallbackHoneypotAndAdminManagement(): void
    {
        $clock = new class () implements ClockInterface {
            public function now(): DateTimeImmutable
            {
                return new DateTimeImmutable('2026-12-06 22:00:00', new DateTimeZone('UTC'));
            }
        };

        $rateLimiter = new class () implements RateLimiterInterface {
            /** @var array<string, int> */
            private array $hits = [];

            public function hit(string $bucketKey, int $maxHits, int $windowSeconds): void
            {
                $this->hits[$bucketKey] = ($this->hits[$bucketKey] ?? 0) + 1;
                if ($this->hits[$bucketKey] > $maxHits) {
                    throw new AppException(429, 'RATE_LIMIT_EXCEEDED', 'Too many requests.', [], $windowSeconds);
                }
            }
        };

        $contactRepo = new class () implements ContactRepositoryInterface {
            /** @var array<int, array<string, mixed>> */
            public array $items = [];
            private int $nextId = 1;

            public function create(string $senderName, string $senderEmail, string $subject, string $messageBody): array
            {
                $id = $this->nextId++;
                $this->items[$id] = [
                    'id' => $id,
                    'senderName' => $senderName,
                    'senderEmail' => $senderEmail,
                    'subject' => $subject,
                    'messageBody' => $messageBody,
                    'status' => 'unread',
                    'emailSent' => false,
                    'emailError' => null,
                    'createdAt' => '2026-12-06 22:00:00.000000',
                    'updatedAt' => '2026-12-06 22:00:00.000000',
                ];

                return ['id' => $id, 'createdAt' => '2026-12-06 22:00:00.000000'];
            }

            public function updateEmailDelivery(int $id, bool $sent, ?string $error): void
            {
                if (isset($this->items[$id])) {
                    $this->items[$id]['emailSent'] = $sent;
                    $this->items[$id]['emailError'] = $error;
                }
            }

            public function paginate(int $page, int $pageSize, ?string $status = null): array
            {
                $list = array_values(array_filter(
                    $this->items,
                    static fn (array $i): bool => $status === null || $status === '' || $i['status'] === $status,
                ));

                return ['items' => $list, 'total' => count($list)];
            }

            public function updateStatus(int $id, string $status): bool
            {
                if (!isset($this->items[$id])) {
                    return false;
                }
                $this->items[$id]['status'] = $status;

                return true;
            }

            public function delete(int $id): bool
            {
                if (!isset($this->items[$id])) {
                    return false;
                }
                unset($this->items[$id]);

                return true;
            }
        };

        $adminRepo = new class () implements AdminRepositoryInterface {
            public int $expiredCount = 3;

            public function getDashboardStats(
                DateTimeImmutable $now,
                int $expirationDays,
                int $offlineTimeoutSeconds = 15,
            ): array {
                return [
                    'kpis' => [
                        'totalSessions' => 10,
                        'activeSessions' => 7,
                        'expiredSessions' => $this->expiredCount,
                        'totalParticipants' => 42,
                        'liveOnlineParticipants' => 3,
                        'totalRounds' => 25,
                        'acceptedRounds' => 18,
                        'totalVotes' => 150,
                        'avgParticipantsPerSession' => 4.2,
                        'avgVotesPerSession' => 15.0,
                        'sessionsLast7Days' => 4,
                        'votesLast7Days' => 60,
                        'unreadContacts' => 1,
                    ],
                    'modeBreakdown' => ['simplified' => 6, 'complete' => 4],
                    'deckBreakdown' => [
                        ['deckType' => 'fibonacci', 'count' => 7],
                        ['deckType' => 'tshirt', 'count' => 3],
                    ],
                    'emailHealth' => ['sent' => 4, 'failed' => 1],
                    'recentSessions' => [],
                    'dailyTrend' => [
                        ['date' => '2026-12-06', 'sessions' => 2, 'participants' => 8, 'votes' => 24],
                    ],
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
                return [
                    'items' => [
                        [
                            'id' => 1,
                            'sessionToken' => '550e8400-e29b-41d4-a716-446655440000',
                            'mode' => 'complete',
                            'title' => 'Sprint 24',
                            'hasDescription' => true,
                            'deckType' => 'modified_fibonacci',
                            'participantsCount' => 4,
                            'onlineParticipantsCount' => 2,
                            'bannedParticipantsCount' => 0,
                            'roundsCount' => 3,
                            'acceptedRoundsCount' => 2,
                            'votesCount' => 12,
                            'isExpired' => false,
                            'lastActivityAt' => '2026-12-06 21:00:00.000000',
                            'createdAt' => '2026-12-06 20:00:00.000000',
                            'expiresAt' => '2027-02-04 21:00:00',
                        ],
                    ],
                    'total' => 1,
                ];
            }

            public function getSessionDetail(
                int $sessionId,
                DateTimeImmutable $now,
                int $expirationDays,
                int $offlineTimeoutSeconds = 15,
            ): ?array {
                if ($sessionId !== 1) {
                    return null;
                }

                return [
                    'session' => [
                        'id' => 1,
                        'sessionToken' => '550e8400-e29b-41d4-a716-446655440000',
                        'mode' => 'complete',
                        'title' => 'Sprint 24',
                        'description' => 'Refinement backlog Q4',
                        'deckType' => 'fibonacci',
                        'deckConfig' => [
                            'type' => 'fibonacci',
                            'allowZero' => true,
                            'maxValue' => '21',
                            'allowQuestion' => true,
                            'allowCoffee' => true,
                            'cards' => ['0', '1', '2', '3', '5', '8', '13', '21', '?', 'coffee'],
                        ],
                        'participantsCount' => 2,
                        'onlineParticipantsCount' => 1,
                        'bannedParticipantsCount' => 0,
                        'roundsCount' => 1,
                        'acceptedRoundsCount' => 1,
                        'votesCount' => 2,
                        'isExpired' => false,
                        'createdAt' => '2026-12-06 20:00:00.000000',
                        'lastActivityAt' => '2026-12-06 21:00:00.000000',
                        'expiresAt' => '2027-02-04 21:00:00',
                    ],
                    'participants' => [
                        [
                            'id' => 10,
                            'displayName' => 'Luigi',
                            'role' => 'moderator',
                            'ipAddress' => '203.0.113.10',
                            'votesCount' => 1,
                            'isOnline' => true,
                            'isBanned' => false,
                            'lastSeenAt' => '2026-12-06 21:59:55.000000',
                            'createdAt' => '2026-12-06 20:00:00.000000',
                        ],
                    ],
                    'rounds' => [
                        [
                            'id' => 100,
                            'position' => 1,
                            'title' => 'US-101 Login',
                            'description' => 'OAuth flow',
                            'status' => 'accepted',
                            'acceptedVote' => '5',
                            'votesCount' => 2,
                            'statistics' => null,
                            'votes' => [
                                [
                                    'participantId' => 10,
                                    'displayName' => 'Luigi',
                                    'cardValue' => '5',
                                    'votedAt' => '2026-12-06 20:10:00.000000',
                                ],
                            ],
                            'createdAt' => '2026-12-06 20:00:00.000000',
                            'updatedAt' => '2026-12-06 20:15:00.000000',
                        ],
                    ],
                ];
            }

            public function countExpiredSessions(DateTimeImmutable $now, int $expirationDays): int
            {
                return $this->expiredCount;
            }

            public function cleanupExpiredSessions(DateTimeImmutable $now, int $expirationDays): int
            {
                $deleted = $this->expiredCount;
                $this->expiredCount = 0;

                return $deleted;
            }
        };

        $adminSessions = new class () implements AdminSessionRepositoryInterface {
            /** @var array<string, array{id: int, csrfToken: string, expiresAt: DateTimeImmutable}> */
            private array $items = [];

            public function create(string $tokenHash, string $csrfToken, string $ipAddress, string $userAgent, DateTimeImmutable $expiresAt): void
            {
                $this->items[$tokenHash] = ['id' => 1, 'csrfToken' => $csrfToken, 'expiresAt' => $expiresAt];
            }

            public function findValidByTokenHash(string $tokenHash, DateTimeImmutable $now): ?array
            {
                $e = $this->items[$tokenHash] ?? null;
                if ($e === null || $e['expiresAt'] <= $now) {
                    return null;
                }

                return ['id' => $e['id'], 'csrfToken' => $e['csrfToken'], 'expiresAt' => $e['expiresAt']->format('Y-m-d H:i:s.u')];
            }

            public function deleteByTokenHash(string $tokenHash): void
            {
                unset($this->items[$tokenHash]);
            }

            public function purgeExpired(DateTimeImmutable $now): int
            {
                return 0;
            }
        };

        // Failing SMTP mailer to verify graceful DB-preservation fallback
        $failingMailer = new class () implements MailerInterface {
            public function sendContactNotification(string $senderName, string $senderEmail, string $subject, string $messageBody, int $messageId): void
            {
                throw new RuntimeException('SMTP connection refused');
            }
        };

        $app = AppFactory::create(
            config: $this->createConfig('AdminPassSuperSafe99!'),
            projectRoot: dirname(__DIR__, 3),
            clock: $clock,
            rateLimiter: $rateLimiter,
            adminSessions: $adminSessions,
            contactRepo: $contactRepo,
            adminRepo: $adminRepo,
            mailer: $failingMailer,
        );

        // 1. Honeypot bot submission is silently discarded (nothing stored)
        $botReq = (new ServerRequestFactory())
            ->createServerRequest('POST', '/api/v1/contact', ['REMOTE_ADDR' => '10.1.1.1'])
            ->withBody((new StreamFactory())->createStream(json_encode([
                'senderName' => 'Bot',
                'senderEmail' => 'bot@spam.example',
                'subject' => 'Spam',
                'message' => 'Buy cheap stuff now please',
                'privacyAccepted' => true,
                'website' => 'http://spam.example',
            ], JSON_THROW_ON_ERROR)));
        $botRes = $app->handle($botReq);
        self::assertSame(201, $botRes->getStatusCode());
        self::assertCount(0, $contactRepo->items);

        // 2. Valid contact with XSS tags + failing SMTP -> saved sanitized with emailSent=false and returns 201
        $contactReq = (new ServerRequestFactory())
            ->createServerRequest('POST', '/api/v1/contact', ['REMOTE_ADDR' => '10.1.1.2'])
            ->withBody((new StreamFactory())->createStream(json_encode([
                'senderName' => '<b>Mario</b> Rossi',
                'senderEmail' => 'mario@example.com',
                'subject' => 'Info <script>x</script> SprintDeck',
                'message' => 'Vorrei sapere se supportate il deploy su VPS Linux.',
                'privacyAccepted' => true,
                'website' => '',
            ], JSON_THROW_ON_ERROR)));
        $contactRes = $app->handle($contactReq);
        self::assertSame(201, $contactRes->getStatusCode());
        self::assertCount(1, $contactRepo->items);
        self::assertSame('Mario Rossi', $contactRepo->items[1]['senderName']);
        self::assertSame('Info x SprintDeck', $contactRepo->items[1]['subject']);
        self::assertFalse($contactRepo->items[1]['emailSent']);
        self::assertSame('SMTP connection refused', $contactRepo->items[1]['emailError']);

        // 3. Unauthenticated admin dashboard & session detail -> 401
        $unauth = $app->handle((new ServerRequestFactory())->createServerRequest('GET', '/api/v1/admin/dashboard'));
        self::assertSame(401, $unauth->getStatusCode());
        $unauthDetail = $app->handle((new ServerRequestFactory())->createServerRequest('GET', '/api/v1/admin/sessions/1'));
        self::assertSame(401, $unauthDetail->getStatusCode());

        // 4. Admin login
        $loginRes = $app->handle(
            (new ServerRequestFactory())
                ->createServerRequest('POST', '/api/v1/admin/login', ['REMOTE_ADDR' => '10.1.1.3'])
                ->withBody((new StreamFactory())->createStream(json_encode([
                    'username' => 'admin',
                    'password' => 'AdminPassSuperSafe99!',
                ], JSON_THROW_ON_ERROR))),
        );
        self::assertSame(200, $loginRes->getStatusCode());
        $matched = preg_match('/sprintdeck_admin_sid=([a-f0-9]{64})/', $loginRes->getHeaderLine('Set-Cookie'), $m);
        self::assertSame(1, $matched);
        $cookie = $m[1] ?? '';
        $loginBody = json_decode((string) $loginRes->getBody(), true, 16, JSON_THROW_ON_ERROR);
        self::assertIsArray($loginBody);
        $csrf = (string) $loginBody['data']['csrfToken'];

        // 5. Admin dashboard KPI + sessions + cleanup + contact status + GDPR delete
        $dashRes = $app->handle(
            (new ServerRequestFactory())
                ->createServerRequest('GET', '/api/v1/admin/dashboard')
                ->withCookieParams([AdminAuthService::COOKIE_NAME => $cookie]),
        );
        self::assertSame(200, $dashRes->getStatusCode());
        $dashBody = json_decode((string) $dashRes->getBody(), true, 16, JSON_THROW_ON_ERROR);
        self::assertIsArray($dashBody);
        self::assertSame(10, $dashBody['data']['kpis']['totalSessions']);
        self::assertSame(3, $dashBody['data']['kpis']['liveOnlineParticipants']);
        self::assertSame(6, $dashBody['data']['modeBreakdown']['simplified']);

        // 5b. Admin session detail (200, 404, 400)
        $detailRes = $app->handle(
            (new ServerRequestFactory())
                ->createServerRequest('GET', '/api/v1/admin/sessions/1')
                ->withCookieParams([AdminAuthService::COOKIE_NAME => $cookie]),
        );
        self::assertSame(200, $detailRes->getStatusCode());
        $detailBody = json_decode((string) $detailRes->getBody(), true, 16, JSON_THROW_ON_ERROR);
        self::assertIsArray($detailBody);
        self::assertSame('Refinement backlog Q4', $detailBody['data']['session']['description']);
        self::assertSame('203.0.113.10', $detailBody['data']['participants'][0]['ipAddress']);
        self::assertSame('5', $detailBody['data']['rounds'][0]['acceptedVote']);

        $notFoundDetail = $app->handle(
            (new ServerRequestFactory())
                ->createServerRequest('GET', '/api/v1/admin/sessions/999')
                ->withCookieParams([AdminAuthService::COOKIE_NAME => $cookie]),
        );
        self::assertSame(404, $notFoundDetail->getStatusCode());

        $badIdDetail = $app->handle(
            (new ServerRequestFactory())
                ->createServerRequest('GET', '/api/v1/admin/sessions/abc')
                ->withCookieParams([AdminAuthService::COOKIE_NAME => $cookie]),
        );
        self::assertSame(400, $badIdDetail->getStatusCode());

        $cleanupRes = $app->handle(
            (new ServerRequestFactory())
                ->createServerRequest('POST', '/api/v1/admin/sessions/cleanup')
                ->withCookieParams([AdminAuthService::COOKIE_NAME => $cookie])
                ->withHeader('X-CSRF-Token', $csrf),
        );
        self::assertSame(200, $cleanupRes->getStatusCode());
        $cleanupBody = json_decode((string) $cleanupRes->getBody(), true, 16, JSON_THROW_ON_ERROR);
        self::assertIsArray($cleanupBody);
        self::assertSame(3, $cleanupBody['data']['deletedCount']);

        $patchContact = $app->handle(
            (new ServerRequestFactory())
                ->createServerRequest('PATCH', '/api/v1/admin/contacts/1')
                ->withCookieParams([AdminAuthService::COOKIE_NAME => $cookie])
                ->withHeader('X-CSRF-Token', $csrf)
                ->withBody((new StreamFactory())->createStream('{"status":"read"}')),
        );
        self::assertSame(200, $patchContact->getStatusCode());
        self::assertSame('read', $contactRepo->items[1]['status']);

        $delContact = $app->handle(
            (new ServerRequestFactory())
                ->createServerRequest('DELETE', '/api/v1/admin/contacts/1')
                ->withCookieParams([AdminAuthService::COOKIE_NAME => $cookie])
                ->withHeader('X-CSRF-Token', $csrf),
        );
        self::assertSame(200, $delContact->getStatusCode());
        self::assertCount(0, $contactRepo->items);
    }
}
