<?php

declare(strict_types=1);

namespace SprintDeck\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\Factory\StreamFactory;
use SprintDeck\AppFactory;
use SprintDeck\Common\ClockInterface;
use SprintDeck\Common\Exception\AppException;
use SprintDeck\Common\Security\RateLimiterInterface;
use SprintDeck\Config\AppConfig;
use SprintDeck\Modules\Admin\AdminAuthService;
use SprintDeck\Modules\Admin\AdminSessionRepositoryInterface;

final class AdminAuthTest extends TestCase
{
    private function createConfig(string $plainPassword): AppConfig
    {
        $raw = file_get_contents(dirname(__DIR__, 2) . '/config/config.template.json');
        self::assertIsString($raw);
        $data = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
        self::assertIsArray($data);
        $data['app']['env'] = 'test';
        $data['admin']['password_hash'] = password_hash($plainPassword, PASSWORD_ARGON2ID);

        return AppConfig::fromArray($data);
    }

    private function createClock(): ClockInterface
    {
        return new class () implements ClockInterface {
            public DateTimeImmutable $current;

            public function __construct()
            {
                $this->current = new DateTimeImmutable('2026-12-06 20:00:00', new DateTimeZone('UTC'));
            }

            public function now(): DateTimeImmutable
            {
                return $this->current;
            }
        };
    }

    private function createInMemorySessions(): AdminSessionRepositoryInterface
    {
        return new class () implements AdminSessionRepositoryInterface {
            /** @var array<string, array{id: int, csrfToken: string, expiresAt: DateTimeImmutable}> */
            private array $items = [];
            private int $nextId = 1;

            public function create(
                string $tokenHash,
                string $csrfToken,
                string $ipAddress,
                string $userAgent,
                DateTimeImmutable $expiresAt,
            ): void {
                $this->items[$tokenHash] = [
                    'id' => $this->nextId++,
                    'csrfToken' => $csrfToken,
                    'expiresAt' => $expiresAt,
                ];
            }

            public function findValidByTokenHash(string $tokenHash, DateTimeImmutable $now): ?array
            {
                $entry = $this->items[$tokenHash] ?? null;
                if ($entry === null || $entry['expiresAt'] <= $now) {
                    return null;
                }

                return [
                    'id' => $entry['id'],
                    'csrfToken' => $entry['csrfToken'],
                    'expiresAt' => $entry['expiresAt']->format('Y-m-d H:i:s.u'),
                ];
            }

            public function deleteByTokenHash(string $tokenHash): void
            {
                unset($this->items[$tokenHash]);
            }

            public function purgeExpired(DateTimeImmutable $now): int
            {
                $count = 0;
                foreach ($this->items as $k => $v) {
                    if ($v['expiresAt'] <= $now) {
                        unset($this->items[$k]);
                        $count++;
                    }
                }

                return $count;
            }
        };
    }

    private function createInMemoryRateLimiter(): RateLimiterInterface
    {
        return new class () implements RateLimiterInterface {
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
    }

    public function testProtectedAdminEndpointRejectsUnauthenticatedRequestWith401(): void
    {
        $app = AppFactory::create(
            $this->createConfig('SuperSecretAdminPass123!'),
            dirname(__DIR__, 3),
            null,
            $this->createClock(),
            $this->createInMemoryRateLimiter(),
            $this->createInMemorySessions(),
        );

        $req = (new ServerRequestFactory())->createServerRequest('GET', '/api/v1/admin/me');
        $res = $app->handle($req);

        self::assertSame(401, $res->getStatusCode());
    }

    public function testAdminLoginMeCsrfProtectionAndLogoutLifecycle(): void
    {
        $app = AppFactory::create(
            $this->createConfig('SuperSecretAdminPass123!'),
            dirname(__DIR__, 3),
            null,
            $this->createClock(),
            $this->createInMemoryRateLimiter(),
            $this->createInMemorySessions(),
        );

        $loginReq = (new ServerRequestFactory())
            ->createServerRequest('POST', '/api/v1/admin/login', ['REMOTE_ADDR' => '10.0.0.1'])
            ->withBody((new StreamFactory())->createStream(json_encode([
                'username' => 'admin',
                'password' => 'SuperSecretAdminPass123!',
            ], JSON_THROW_ON_ERROR)));

        $loginRes = $app->handle($loginReq);
        self::assertSame(200, $loginRes->getStatusCode());

        $setCookie = $loginRes->getHeaderLine('Set-Cookie');
        self::assertStringContainsString('HttpOnly', $setCookie);
        self::assertStringContainsString('SameSite=Strict', $setCookie);
        $matched = preg_match('/sprintdeck_admin_sid=([a-f0-9]{64})/', $setCookie, $m);
        self::assertSame(1, $matched);
        $cookieToken = $m[1] ?? '';
        self::assertNotSame('', $cookieToken);

        $loginBody = json_decode((string) $loginRes->getBody(), true, 16, JSON_THROW_ON_ERROR);
        self::assertIsArray($loginBody);
        $csrfToken = (string) $loginBody['data']['csrfToken'];

        // GET /me with valid cookie succeeds
        $meReq = (new ServerRequestFactory())
            ->createServerRequest('GET', '/api/v1/admin/me')
            ->withCookieParams([AdminAuthService::COOKIE_NAME => $cookieToken]);
        $meRes = $app->handle($meReq);
        self::assertSame(200, $meRes->getStatusCode());

        // POST /logout without CSRF token fails with 403
        $badLogoutReq = (new ServerRequestFactory())
            ->createServerRequest('POST', '/api/v1/admin/logout')
            ->withCookieParams([AdminAuthService::COOKIE_NAME => $cookieToken]);
        $badLogoutRes = $app->handle($badLogoutReq);
        self::assertSame(403, $badLogoutRes->getStatusCode());

        // POST /logout with valid CSRF succeeds and invalidates session
        $logoutReq = (new ServerRequestFactory())
            ->createServerRequest('POST', '/api/v1/admin/logout')
            ->withCookieParams([AdminAuthService::COOKIE_NAME => $cookieToken])
            ->withHeader('X-CSRF-Token', $csrfToken);
        $logoutRes = $app->handle($logoutReq);
        self::assertSame(200, $logoutRes->getStatusCode());

        // Reusing revoked cookie returns 401
        $afterLogoutRes = $app->handle($meReq);
        self::assertSame(401, $afterLogoutRes->getStatusCode());
    }

    public function testAdminLoginEnforcesRateLimitAfterFiveAttempts(): void
    {
        $app = AppFactory::create(
            $this->createConfig('SuperSecretAdminPass123!'),
            dirname(__DIR__, 3),
            null,
            $this->createClock(),
            $this->createInMemoryRateLimiter(),
            $this->createInMemorySessions(),
        );

        for ($i = 1; $i <= 5; $i++) {
            $req = (new ServerRequestFactory())
                ->createServerRequest('POST', '/api/v1/admin/login', ['REMOTE_ADDR' => '10.0.0.99'])
                ->withBody((new StreamFactory())->createStream(json_encode([
                    'username' => 'admin',
                    'password' => 'WrongPassword123',
                ], JSON_THROW_ON_ERROR)));
            $res = $app->handle($req);
            self::assertSame(401, $res->getStatusCode());
        }

        // 6th attempt must be blocked with 429 + Retry-After
        $sixthReq = (new ServerRequestFactory())
            ->createServerRequest('POST', '/api/v1/admin/login', ['REMOTE_ADDR' => '10.0.0.99'])
            ->withBody((new StreamFactory())->createStream(json_encode([
                'username' => 'admin',
                'password' => 'SuperSecretAdminPass123!',
            ], JSON_THROW_ON_ERROR)));
        $sixthRes = $app->handle($sixthReq);
        self::assertSame(429, $sixthRes->getStatusCode());
        self::assertNotSame('', $sixthRes->getHeaderLine('Retry-After'));
    }
}
