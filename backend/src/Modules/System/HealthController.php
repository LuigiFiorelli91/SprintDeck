<?php

declare(strict_types=1);

namespace SprintDeck\Modules\System;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use SprintDeck\Common\Database;
use SprintDeck\Common\JsonResponder;
use SprintDeck\Config\VersionProvider;

final readonly class HealthController
{
    public function __construct(
        private VersionProvider $versionProvider,
        private Database $database,
    ) {
    }

    public function live(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return JsonResponder::raw($response, [
            'status' => 'ok',
            'version' => $this->versionProvider->getVersion(),
        ], 200);
    }

    public function ready(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $dbOk = $this->database->ping();
        $status = $dbOk ? 200 : 503;

        return JsonResponder::raw($response, [
            'status' => $dbOk ? 'ready' : 'degraded',
            'version' => $this->versionProvider->getVersion(),
            'checks' => [
                'database' => $dbOk ? 'ok' : 'error',
            ],
        ], $status);
    }
}
