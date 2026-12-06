<?php

declare(strict_types=1);

namespace SprintDeck\Common\Exception;

use RuntimeException;

class AppException extends RuntimeException
{
    /**
     * @param list<array{field: string, reason: string}> $details
     */
    public function __construct(
        public readonly int $statusCode,
        public readonly string $errorCode,
        string $message,
        public readonly array $details = [],
        public readonly ?int $retryAfter = null,
    ) {
        parent::__construct($message);
    }
}
