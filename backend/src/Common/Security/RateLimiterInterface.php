<?php

declare(strict_types=1);

namespace SprintDeck\Common\Security;

use SprintDeck\Common\Exception\AppException;

interface RateLimiterInterface
{
    /**
     * Increments the bucket hit counter and throws 429 RATE_LIMIT_EXCEEDED if over limit.
     *
     * @throws AppException
     */
    public function hit(string $bucketKey, int $maxHits, int $windowSeconds): void;
}
