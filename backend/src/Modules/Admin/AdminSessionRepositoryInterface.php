<?php

declare(strict_types=1);

namespace SprintDeck\Modules\Admin;

use DateTimeImmutable;

interface AdminSessionRepositoryInterface
{
    public function create(
        string $tokenHash,
        string $csrfToken,
        string $ipAddress,
        string $userAgent,
        DateTimeImmutable $expiresAt,
    ): void;

    /**
     * @return array{id: int, csrfToken: string, expiresAt: string}|null
     */
    public function findValidByTokenHash(string $tokenHash, DateTimeImmutable $now): ?array;

    public function deleteByTokenHash(string $tokenHash): void;

    public function purgeExpired(DateTimeImmutable $now): int;
}
