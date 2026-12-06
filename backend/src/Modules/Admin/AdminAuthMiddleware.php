<?php

declare(strict_types=1);

namespace SprintDeck\Modules\Admin;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use SprintDeck\Common\Exception\AppException;

final readonly class AdminAuthMiddleware implements MiddlewareInterface
{
    private const array MUTATION_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    public function __construct(private AdminAuthService $authService)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $cookies = $request->getCookieParams();
        $rawCookie = $cookies[AdminAuthService::COOKIE_NAME] ?? null;
        $token = is_string($rawCookie) ? $rawCookie : null;

        $session = $this->authService->authenticateCookie($token);
        if ($session === null) {
            throw new AppException(401, 'UNAUTHORIZED', 'Admin authentication required.');
        }

        $method = strtoupper($request->getMethod());
        if (in_array($method, self::MUTATION_METHODS, true)) {
            $incomingCsrf = trim($request->getHeaderLine('X-CSRF-Token'));
            if ($incomingCsrf === '' || !hash_equals($session['csrfToken'], $incomingCsrf)) {
                throw new AppException(403, 'FORBIDDEN', 'Invalid or missing CSRF token.');
            }
        }

        return $handler->handle($request->withAttribute('adminSession', $session));
    }
}
