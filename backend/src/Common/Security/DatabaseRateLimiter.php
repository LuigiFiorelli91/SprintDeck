<?php

declare(strict_types=1);

namespace SprintDeck\Common\Security;

use DateInterval;
use PDO;
use SprintDeck\Common\ClockInterface;
use SprintDeck\Common\Database;
use SprintDeck\Common\Exception\AppException;

final readonly class DatabaseRateLimiter implements RateLimiterInterface
{
    public function __construct(
        private Database $database,
        private ClockInterface $clock,
    ) {
    }

    public function hit(string $bucketKey, int $maxHits, int $windowSeconds): void
    {
        $now = $this->clock->now();
        $nowStr = $now->format('Y-m-d H:i:s.u');
        $resetAt = $now->add(new DateInterval('PT' . $windowSeconds . 'S'));
        $resetStr = $resetAt->format('Y-m-d H:i:s.u');

        $retryAfter = $this->database->transaction(static function (PDO $pdo) use ($bucketKey, $maxHits, $nowStr, $resetStr, $now): ?int {
            $stmt = $pdo->prepare('SELECT id, hits, window_reset_at FROM rate_limits WHERE bucket_key = :key FOR UPDATE');
            $stmt->execute(['key' => $bucketKey]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!is_array($row)) {
                $ins = $pdo->prepare(
                    'INSERT INTO rate_limits (bucket_key, hits, window_reset_at) VALUES (:key, 1, :reset_at)',
                );
                $ins->execute(['key' => $bucketKey, 'reset_at' => $resetStr]);

                return null;
            }

            $windowReset = is_string($row['window_reset_at'] ?? null) ? $row['window_reset_at'] : '';
            if ($windowReset <= $nowStr) {
                $upd = $pdo->prepare(
                    'UPDATE rate_limits SET hits = 1, window_reset_at = :reset_at WHERE id = :id',
                );
                $upd->execute(['reset_at' => $resetStr, 'id' => (int) $row['id']]);

                return null;
            }

            $hits = (int) $row['hits'] + 1;
            $upd = $pdo->prepare('UPDATE rate_limits SET hits = :hits WHERE id = :id');
            $upd->execute(['hits' => $hits, 'id' => (int) $row['id']]);

            if ($hits > $maxHits) {
                $resetTs = strtotime($windowReset . ' UTC');
                $diff = $resetTs !== false ? max(1, $resetTs - $now->getTimestamp()) : 60;

                return $diff;
            }

            return null;
        });

        if ($retryAfter !== null) {
            throw new AppException(
                429,
                'RATE_LIMIT_EXCEEDED',
                'Too many requests. Please try again later.',
                [],
                $retryAfter,
            );
        }
    }
}
