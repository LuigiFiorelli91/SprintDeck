<?php

declare(strict_types=1);

namespace SprintDeck\Modules\Admin;

use DateInterval;
use SprintDeck\Common\ClockInterface;
use SprintDeck\Common\Exception\AppException;
use SprintDeck\Common\Security\RateLimiterInterface;
use SprintDeck\Config\AppConfig;
use SprintDeck\Modules\Audit\AuditRepository;

final readonly class AdminAuthService
{
    public const string COOKIE_NAME = 'sprintdeck_admin_sid';
    private const int LOGIN_MAX_ATTEMPTS = 5;
    private const int LOGIN_WINDOW_SECONDS = 900;

    public function __construct(
        private AppConfig $config,
        private AdminSessionRepositoryInterface $sessions,
        private RateLimiterInterface $rateLimiter,
        private ClockInterface $clock,
        private ?AuditRepository $audit = null,
    ) {
    }

    /**
     * @return array{cookieToken: string, csrfToken: string, username: string, expiresAt: string}
     */
    public function login(string $username, string $password, string $ipAddress, string $userAgent): array
    {
        $bucket = 'admin_login:' . hash('sha256', $ipAddress);
        $this->rateLimiter->hit($bucket, self::LOGIN_MAX_ATTEMPTS, self::LOGIN_WINDOW_SECONDS);

        $validUser = hash_equals($this->config->adminUsername, $username);
        $validPass = password_verify($password, $this->config->adminPasswordHash);

        if (!$validUser || !$validPass) {
            $this->audit?->record('admin.login_failed', 'public', null, null, $ipAddress, null);
            throw new AppException(401, 'UNAUTHORIZED', 'Invalid credentials.');
        }

        $cookieToken = bin2hex(random_bytes(32));
        $csrfToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $cookieToken);
        $now = $this->clock->now();
        $expiresAt = $now->add(new DateInterval('PT' . $this->config->adminSessionTtlHours . 'H'));

        $this->sessions->create($tokenHash, $csrfToken, $ipAddress, $userAgent, $expiresAt);
        $this->audit?->record('admin.login_success', 'admin', $this->config->adminUsername, null, $ipAddress, null);

        return [
            'cookieToken' => $cookieToken,
            'csrfToken' => $csrfToken,
            'username' => $this->config->adminUsername,
            'expiresAt' => $expiresAt->format(\DateTimeInterface::ATOM),
        ];
    }

    /**
     * @return array{id: int, csrfToken: string, expiresAt: string, username: string}|null
     */
    public function authenticateCookie(?string $cookieToken): ?array
    {
        if ($cookieToken === null || $cookieToken === '' || !ctype_xdigit($cookieToken) || strlen($cookieToken) !== 64) {
            return null;
        }

        $session = $this->sessions->findValidByTokenHash(hash('sha256', $cookieToken), $this->clock->now());
        if ($session === null) {
            return null;
        }

        return [
            'id' => $session['id'],
            'csrfToken' => $session['csrfToken'],
            'expiresAt' => $session['expiresAt'],
            'username' => $this->config->adminUsername,
        ];
    }

    public function logout(?string $cookieToken, string $ipAddress): void
    {
        if ($cookieToken !== null && $cookieToken !== '' && ctype_xdigit($cookieToken) && strlen($cookieToken) === 64) {
            $this->sessions->deleteByTokenHash(hash('sha256', $cookieToken));
        }
        $this->audit?->record('admin.logout', 'admin', $this->config->adminUsername, null, $ipAddress, null);
    }
}
