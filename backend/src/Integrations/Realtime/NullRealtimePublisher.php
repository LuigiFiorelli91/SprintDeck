<?php

declare(strict_types=1);

namespace SprintDeck\Integrations\Realtime;

final readonly class NullRealtimePublisher implements RealtimePublisherInterface
{
    public function __construct(private string $namespace = 'sprintdeck')
    {
    }

    public function channelForSession(string $sessionToken): string
    {
        return sprintf('%s:room_%s', $this->namespace, hash('sha256', strtolower(trim($sessionToken))));
    }

    public function publishRoomChanged(string $sessionToken, string $reason): void
    {
        // No-op when real-time push is disabled.
    }
}
