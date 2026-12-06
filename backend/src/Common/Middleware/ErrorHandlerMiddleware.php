<?php

declare(strict_types=1);

namespace SprintDeck\Common\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Slim\Exception\HttpMethodNotAllowedException;
use Slim\Exception\HttpNotFoundException;
use Slim\Psr7\Response;
use SprintDeck\Common\Exception\AppException;
use SprintDeck\Common\JsonResponder;

final readonly class ErrorHandlerMiddleware implements MiddlewareInterface
{
    public function __construct(private LoggerInterface $logger)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        try {
            return $handler->handle($request);
        } catch (AppException $e) {
            $response = $this->errorResponse($request, $e->statusCode, $e->errorCode, $e->getMessage(), $e->details);
            if ($e->retryAfter !== null) {
                $response = $response->withHeader('Retry-After', (string) $e->retryAfter);
            }

            return $response;
        } catch (HttpNotFoundException) {
            return $this->errorResponse($request, 404, 'RESOURCE_NOT_FOUND', 'Endpoint or resource not found.');
        } catch (HttpMethodNotAllowedException) {
            return $this->errorResponse($request, 405, 'METHOD_NOT_ALLOWED', 'HTTP method not allowed.');
        } catch (\Throwable $e) {
            $requestId = $request->getAttribute('requestId');
            $this->logger->error('Unhandled exception', [
                'requestId' => is_string($requestId) ? $requestId : '',
                'exception' => $e::class,
                'message' => $e->getMessage(),
                'path' => $request->getUri()->getPath(),
            ]);

            return $this->errorResponse($request, 500, 'INTERNAL_ERROR', 'An unexpected internal error occurred.');
        }
    }

    /**
     * @param list<array{field: string, reason: string}> $details
     */
    private function errorResponse(
        ServerRequestInterface $request,
        int $status,
        string $code,
        string $message,
        array $details = [],
    ): ResponseInterface {
        $requestId = $request->getAttribute('requestId');

        return JsonResponder::raw(new Response(), [
            'error' => [
                'code' => $code,
                'message' => $message,
                'details' => $details,
                'requestId' => is_string($requestId) ? $requestId : '',
            ],
        ], $status);
    }
}
