<?php

declare(strict_types=1);

namespace SprintDeck\Common\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;
use SprintDeck\Config\AppConfig;

final readonly class CorsMiddleware implements MiddlewareInterface
{
    public function __construct(private AppConfig $config)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $origin = rtrim(trim($request->getHeaderLine('Origin')), '/');
        $allowed = $origin !== '' && in_array($origin, $this->config->corsAllowedOrigins, true);

        if (strtoupper($request->getMethod()) === 'OPTIONS') {
            $response = new Response(204);

            return $allowed ? $this->applyCorsHeaders($response, $origin) : $response;
        }

        $response = $handler->handle($request);

        return $allowed ? $this->applyCorsHeaders($response, $origin) : $response;
    }

    private function applyCorsHeaders(ResponseInterface $response, string $origin): ResponseInterface
    {
        return $response
            ->withHeader('Access-Control-Allow-Origin', $origin)
            ->withHeader('Vary', 'Origin')
            ->withHeader('Access-Control-Allow-Credentials', 'true')
            ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS')
            ->withHeader('Access-Control-Allow-Headers', 'Content-Type, X-User-Token, X-Session-Token, X-CSRF-Token, X-Request-Id, Accept-Language');
    }
}
