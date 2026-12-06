<?php

declare(strict_types=1);

namespace SprintDeck\Common;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class JsonResponder
{
    /**
     * @param array<string, mixed>|list<mixed>|null $data
     * @param array<string, mixed> $extraMeta
     */
    public static function ok(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array|null $data,
        int $status = 200,
        array $extraMeta = [],
    ): ResponseInterface {
        $requestId = $request->getAttribute('requestId');
        $meta = array_merge(['requestId' => is_string($requestId) ? $requestId : ''], $extraMeta);

        return self::raw($response, ['data' => $data, 'meta' => $meta], $status);
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function raw(ResponseInterface $response, array $payload, int $status = 200): ResponseInterface
    {
        $json = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $response->getBody()->write($json);

        return $response
            ->withStatus($status)
            ->withHeader('Content-Type', 'application/json; charset=utf-8');
    }
}
