<?php

declare(strict_types=1);

namespace SprintDeck\Integrations\Realtime;

interface RealtimePublisherInterface
{
    public function channelForSession(string $sessionToken): string;

    public function publishRoomChanged(string $sessionToken, string $reason): void;
}
