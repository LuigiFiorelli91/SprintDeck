<?php

declare(strict_types=1);

namespace SprintDeck\Modules\Session;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use SprintDeck\Common\Exception\AppException;
use SprintDeck\Common\JsonResponder;
use SprintDeck\Common\Security\InputSanitizer;

final readonly class SessionController
{
    public function __construct(
        private SessionService $sessionService,
        private ExportService $exportService,
    ) {
    }

    public function create(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $body = $this->parseJsonBody($request);
        $incomingUserToken = trim($request->getHeaderLine('X-User-Token'));
        $result = $this->sessionService->createSession(
            $body,
            $incomingUserToken !== '' ? $incomingUserToken : null,
            $this->clientIp($request),
        );

        return JsonResponder::ok($request, $response, $result, 201);
    }

    /**
     * @param array<string, string> $args
     */
    public function join(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $sessionToken = $args['sessionToken'] ?? '';
        $userToken = $this->requireUserToken($request);
        $body = $this->parseJsonBody($request);

        $state = $this->sessionService->joinSession(
            $sessionToken,
            $userToken,
            $body['displayName'] ?? null,
            $this->clientIp($request),
        );

        return JsonResponder::ok($request, $response, $state, 200);
    }

    /**
     * @param array<string, string> $args
     */
    public function state(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $sessionToken = $args['sessionToken'] ?? '';
        $userToken = $this->requireUserToken($request);

        $state = $this->sessionService->getState($sessionToken, $userToken);

        return JsonResponder::ok($request, $response, $state, 200);
    }

    /**
     * @param array<string, string> $args
     */
    public function realtimeToken(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $sessionToken = $args['sessionToken'] ?? '';
        $userToken = $this->requireUserToken($request);

        $tokenPayload = $this->sessionService->issueRealtimeToken($sessionToken, $userToken);

        return JsonResponder::ok($request, $response, $tokenPayload, 200);
    }

    /**
     * @param array<string, string> $args
     */
    public function heartbeat(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $sessionToken = $args['sessionToken'] ?? '';
        $userToken = $this->requireUserToken($request);

        $result = $this->sessionService->heartbeat($sessionToken, $userToken);

        return JsonResponder::ok($request, $response, $result, 200);
    }

    /**
     * @param array<string, string> $args
     */
    public function ban(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $sessionToken = $args['sessionToken'] ?? '';
        $participantId = $this->requirePositiveInt($args['participantId'] ?? '', 'participantId');
        $userToken = $this->requireUserToken($request);

        $state = $this->sessionService->banParticipant(
            $sessionToken,
            $userToken,
            $participantId,
            $this->clientIp($request),
        );

        return JsonResponder::ok($request, $response, $state, 200);
    }

    /**
     * @param array<string, string> $args
     */
    public function export(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $sessionToken = $args['sessionToken'] ?? '';
        $userToken = $this->requireUserToken($request);
        $query = $request->getQueryParams();
        $format = is_string($query['format'] ?? null) ? strtolower(trim($query['format'])) : 'json';

        $result = $this->exportService->export($sessionToken, $userToken, $format);
        $response->getBody()->write($result['body']);

        return $response
            ->withStatus(200)
            ->withHeader('Content-Type', $result['contentType'])
            ->withHeader('Content-Disposition', sprintf('attachment; filename="%s"', $result['filename']));
    }

    private function requireUserToken(ServerRequestInterface $request): string
    {
        return InputSanitizer::requireUuid($request->getHeaderLine('X-User-Token'), 'X-User-Token', 401);
    }

    private function requirePositiveInt(string $raw, string $field): int
    {
        if (!ctype_digit($raw) || (int) $raw <= 0) {
            throw new AppException(400, 'BAD_REQUEST', sprintf('Invalid integer for %s.', $field));
        }

        return (int) $raw;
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
}
