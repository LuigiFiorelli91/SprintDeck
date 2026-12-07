<?php

declare(strict_types=1);

namespace SprintDeck\Modules\Admin;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use SprintDeck\Common\Exception\AppException;
use SprintDeck\Common\JsonResponder;
use SprintDeck\Common\Security\InputSanitizer;
use SprintDeck\Config\AppConfig;

final readonly class AdminAuthController
{
    public function __construct(
        private AdminAuthService $authService,
        private AppConfig $config,
    ) {
    }

    public function login(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $body = $this->parseJsonBody($request);
        $username = InputSanitizer::sanitizeSingleLine($body['username'] ?? null, 'username', 1, 64, true);
        $password = $body['password'] ?? null;
        if (!is_string($password) || $password === '' || strlen($password) > 256) {
            throw new AppException(422, 'VALIDATION_ERROR', 'Validation failed.', [
                ['field' => 'password', 'reason' => 'Password is required.'],
            ]);
        }

        $ip = $this->clientIp($request);
        $ua = $request->getHeaderLine('User-Agent');
        $result = $this->authService->login($username, $password, $ip, $ua);

        $cookieHeader = $this->buildCookieHeader(
            $result['cookieToken'],
            $this->config->adminSessionTtlHours * 3600,
        );

        $res = JsonResponder::ok($request, $response, [
            'username' => $result['username'],
            'csrfToken' => $result['csrfToken'],
            'expiresAt' => $result['expiresAt'],
        ]);

        return $res->withHeader('Set-Cookie', $cookieHeader);
    }

    public function me(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $session = $request->getAttribute('adminSession');
        if (!is_array($session)) {
            throw new AppException(401, 'UNAUTHORIZED', 'Admin authentication required.');
        }

        return JsonResponder::ok($request, $response, [
            'username' => (string) $session['username'],
            'csrfToken' => (string) $session['csrfToken'],
            'expiresAt' => (string) $session['expiresAt'],
        ]);
    }

    public function logout(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $cookies = $request->getCookieParams();
        $rawCookie = $cookies[AdminAuthService::COOKIE_NAME] ?? null;
        $token = is_string($rawCookie) ? $rawCookie : null;

        $this->authService->logout($token, $this->clientIp($request));

        $res = JsonResponder::ok($request, $response, ['loggedOut' => true]);

        return $res->withHeader('Set-Cookie', $this->buildCookieHeader('', 0));
    }

    /**
     * @return array<mixed, mixed>
     */
    private function parseJsonBody(ServerRequestInterface $request): array
    {
        $raw = (string) $request->getBody();
        if (trim($raw) === '') {
            throw new AppException(400, 'BAD_REQUEST', 'Request body must be valid JSON.');
        }

        try {
            $decoded = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new AppException(400, 'BAD_REQUEST', 'Request body must be valid JSON.');
        }

        if (!is_array($decoded)) {
            throw new AppException(400, 'BAD_REQUEST', 'Request body must be a JSON object.');
        }

        return $decoded;
    }

    private function clientIp(ServerRequestInterface $request): string
    {
        $params = $request->getServerParams();
        $ip = $params['REMOTE_ADDR'] ?? '127.0.0.1';

        return is_string($ip) && $ip !== '' ? $ip : '127.0.0.1';
    }

    private function buildCookieHeader(string $value, int $maxAge): string
    {
        $cookiePath = $this->config->basePath . '/api/v1/admin';
        $parts = [
            sprintf('%s=%s', AdminAuthService::COOKIE_NAME, $value),
            sprintf('Path=%s', $cookiePath),
            sprintf('Max-Age=%d', $maxAge),
            'HttpOnly',
            'SameSite=Strict',
        ];
        if ($this->config->cookieSecure) {
            $parts[] = 'Secure';
        }

        return implode('; ', $parts);
    }
}
