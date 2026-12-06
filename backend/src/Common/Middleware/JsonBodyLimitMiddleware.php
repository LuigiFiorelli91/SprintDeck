<?php

declare(strict_types=1);

namespace SprintDeck\Common\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use SprintDeck\Common\Exception\AppException;

final readonly class JsonBodyLimitMiddleware implements MiddlewareInterface
{
    public function __construct(private int $maxBytes = 65536)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $contentLength = $request->getHeaderLine('Content-Length');
        if ($contentLength !== '' && ctype_digit($contentLength) && (int) $contentLength > $this->maxBytes) {
            throw new AppException(413, 'PAYLOAD_TOO_LARGE', 'Request payload exceeds the maximum allowed size.');
        }

        $body = $request->getBody();
        if ($body->getSize() !== null && $body->getSize() > $this->maxBytes) {
            throw new AppException(413, 'PAYLOAD_TOO_LARGE', 'Request payload exceeds the maximum allowed size.');
        }

        return $handler->handle($request);
    }
}
