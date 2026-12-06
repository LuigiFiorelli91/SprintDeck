<?php

declare(strict_types=1);

namespace SprintDeck\Common\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Ramsey\Uuid\Uuid;

final class RequestIdMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $incoming = trim($request->getHeaderLine('X-Request-Id'));
        $requestId = ($incoming !== '' && Uuid::isValid($incoming))
            ? $incoming
            : Uuid::uuid4()->toString();

        $response = $handler->handle($request->withAttribute('requestId', $requestId));

        return $response->withHeader('X-Request-Id', $requestId);
    }
}
