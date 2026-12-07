<?php

declare(strict_types=1);

namespace SprintDeck\Integrations\Realtime;

use RuntimeException;

final readonly class CentrifugoTokenGenerator
{
    public function __construct(private string $hmacSecret)
    {
        if (trim($hmacSecret) === '') {
            throw new RuntimeException('Centrifugo HMAC secret must not be empty.');
        }
    }

    public function generateConnectionToken(string $subject, int $nowUnix, int $ttlSeconds = 3600): string
    {
        return $this->signJwt([
            'sub' => $subject,
            'iat' => $nowUnix,
            'exp' => $nowUnix + $ttlSeconds,
        ]);
    }

    public function generateSubscriptionToken(
        string $subject,
        string $channel,
        int $nowUnix,
        int $ttlSeconds = 3600,
    ): string {
        return $this->signJwt([
            'sub' => $subject,
            'channel' => $channel,
            'iat' => $nowUnix,
            'exp' => $nowUnix + $ttlSeconds,
        ]);
    }

    /**
     * @param array<string, int|string> $claims
     */
    private function signJwt(array $claims): string
    {
        $header = $this->base64UrlEncode(json_encode(['alg' => 'HS256', 'typ' => 'JWT'], JSON_THROW_ON_ERROR));
        $payload = $this->base64UrlEncode(json_encode($claims, JSON_THROW_ON_ERROR));
        $signingInput = $header . '.' . $payload;
        $signature = hash_hmac('sha256', $signingInput, $this->hmacSecret, true);

        return $signingInput . '.' . $this->base64UrlEncode($signature);
    }

    private function base64UrlEncode(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }
}
