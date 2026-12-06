<?php

declare(strict_types=1);

namespace SprintDeck\Modules\Contact;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use SprintDeck\Common\Exception\AppException;
use SprintDeck\Common\JsonResponder;

final readonly class ContactController
{
    public function __construct(private ContactService $contactService)
    {
    }

    public function submit(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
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

        $params = $request->getServerParams();
        $ip = is_string($params['REMOTE_ADDR'] ?? null) && $params['REMOTE_ADDR'] !== '' ? $params['REMOTE_ADDR'] : '127.0.0.1';

        $result = $this->contactService->submit($decoded, $ip);

        return JsonResponder::ok($request, $response, $result, 201);
    }
}
