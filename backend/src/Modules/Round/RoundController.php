<?php

declare(strict_types=1);

namespace SprintDeck\Modules\Round;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use SprintDeck\Common\Exception\AppException;
use SprintDeck\Common\JsonResponder;
use SprintDeck\Common\Security\InputSanitizer;

final readonly class RoundController
{
    public function __construct(private RoundService $roundService)
    {
    }

    /**
     * @param array<string, string> $args
     */
    public function vote(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $sessionToken = $args['sessionToken'] ?? '';
        $roundId = $this->requirePositiveInt($args['roundId'] ?? '', 'roundId');
        $userToken = $this->requireUserToken($request);
        $body = $this->parseJsonBody($request);

        $state = $this->roundService->castVote(
            $sessionToken,
            $userToken,
            $roundId,
            $body['cardValue'] ?? null,
            $this->clientIp($request),
        );

        return JsonResponder::ok($request, $response, $state, 200);
    }

    /**
     * @param array<string, string> $args
     */
    public function reveal(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $sessionToken = $args['sessionToken'] ?? '';
        $roundId = $this->requirePositiveInt($args['roundId'] ?? '', 'roundId');
        $userToken = $this->requireUserToken($request);

        $state = $this->roundService->revealRound($sessionToken, $userToken, $roundId, $this->clientIp($request));

        return JsonResponder::ok($request, $response, $state, 200);
    }

    /**
     * @param array<string, string> $args
     */
    public function reset(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $sessionToken = $args['sessionToken'] ?? '';
        $roundId = $this->requirePositiveInt($args['roundId'] ?? '', 'roundId');
        $userToken = $this->requireUserToken($request);

        $state = $this->roundService->resetRound($sessionToken, $userToken, $roundId, $this->clientIp($request));

        return JsonResponder::ok($request, $response, $state, 200);
    }

    /**
     * @param array<string, string> $args
     */
    public function create(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $sessionToken = $args['sessionToken'] ?? '';
        $userToken = $this->requireUserToken($request);
        $body = $this->parseJsonBody($request);

        $state = $this->roundService->addRound(
            $sessionToken,
            $userToken,
            $body['title'] ?? null,
            $body['description'] ?? null,
        );

        return JsonResponder::ok($request, $response, $state, 201);
    }

    /**
     * @param array<string, string> $args
     */
    public function activate(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $sessionToken = $args['sessionToken'] ?? '';
        $roundId = $this->requirePositiveInt($args['roundId'] ?? '', 'roundId');
        $userToken = $this->requireUserToken($request);

        $state = $this->roundService->activateRound($sessionToken, $userToken, $roundId);

        return JsonResponder::ok($request, $response, $state, 200);
    }

    /**
     * @param array<string, string> $args
     */
    public function accept(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $sessionToken = $args['sessionToken'] ?? '';
        $roundId = $this->requirePositiveInt($args['roundId'] ?? '', 'roundId');
        $userToken = $this->requireUserToken($request);
        $body = $this->parseJsonBody($request);

        $state = $this->roundService->acceptRound(
            $sessionToken,
            $userToken,
            $roundId,
            $body['acceptedVote'] ?? null,
            $this->clientIp($request),
        );

        return JsonResponder::ok($request, $response, $state, 200);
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
