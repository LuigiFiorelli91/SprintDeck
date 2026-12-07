<?php

declare(strict_types=1);

namespace SprintDeck\Modules\System;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use SprintDeck\Common\JsonResponder;
use SprintDeck\Config\AppConfig;
use SprintDeck\Config\VersionProvider;

final readonly class PublicConfigController
{
    public function __construct(
        private AppConfig $config,
        private VersionProvider $versionProvider,
    ) {
    }

    public function show(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return JsonResponder::ok($request, $response, [
            'version' => $this->versionProvider->getVersion(),
            'pollingIntervalSeconds' => $this->config->pollingIntervalSeconds,
            'offlineTimeoutSeconds' => $this->config->offlineTimeoutSeconds,
            'sessionExpirationDays' => $this->config->sessionExpirationDays,
            'realtime' => [
                'enabled' => $this->config->isRealtimeEnabled(),
                'wsUrl' => $this->config->isRealtimeEnabled() ? $this->config->realtimePublicWsUrl : null,
            ],
            'supportedLanguages' => ['it', 'en', 'es', 'fr'],
            'deckPresets' => [
                'modified_fibonacci' => ['0', '0.5', '1', '2', '3', '5', '8', '13', '20', '40', '100'],
                'fibonacci' => ['0', '1', '2', '3', '5', '8', '13', '21', '34', '55', '89'],
                'powers_of_two' => ['0', '1', '2', '4', '8', '16', '32', '64'],
                'sequential' => ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '10'],
                'tshirt' => ['XS', 'S', 'M', 'L', 'XL', 'XXL'],
            ],
        ]);
    }
}
