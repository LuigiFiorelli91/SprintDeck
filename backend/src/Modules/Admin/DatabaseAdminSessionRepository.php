<?php

declare(strict_types=1);

namespace SprintDeck\Modules\Admin;

use DateTimeImmutable;
use PDO;
use SprintDeck\Common\Database;

final readonly class DatabaseAdminSessionRepository implements AdminSessionRepositoryInterface
{
    public function __construct(private Database $database)
    {
    }

    public function create(
        string $tokenHash,
        string $csrfToken,
        string $ipAddress,
        string $userAgent,
        DateTimeImmutable $expiresAt,
    ): void {
        $stmt = $this->database->pdo()->prepare(
            'INSERT INTO admin_sessions (token_hash, csrf_token, ip_address, user_agent, expires_at)
             VALUES (:token_hash, :csrf_token, :ip_address, :user_agent, :expires_at)',
        );
        $stmt->execute([
            'token_hash' => $tokenHash,
            'csrf_token' => $csrfToken,
            'ip_address' => mb_substr($ipAddress, 0, 45),
            'user_agent' => mb_substr($userAgent, 0, 255),
            'expires_at' => $expiresAt->format('Y-m-d H:i:s.u'),
        ]);
    }

    public function findValidByTokenHash(string $tokenHash, DateTimeImmutable $now): ?array
    {
        $stmt = $this->database->pdo()->prepare(
            'SELECT id, csrf_token, expires_at
             FROM admin_sessions
             WHERE token_hash = :token_hash AND expires_at > :now
             LIMIT 1',
        );
        $stmt->execute([
            'token_hash' => $tokenHash,
            'now' => $now->format('Y-m-d H:i:s.u'),
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'csrfToken' => (string) $row['csrf_token'],
            'expiresAt' => (string) $row['expires_at'],
        ];
    }

    public function deleteByTokenHash(string $tokenHash): void
    {
        $stmt = $this->database->pdo()->prepare('DELETE FROM admin_sessions WHERE token_hash = :token_hash');
        $stmt->execute(['token_hash' => $tokenHash]);
    }

    public function purgeExpired(DateTimeImmutable $now): int
    {
        $stmt = $this->database->pdo()->prepare('DELETE FROM admin_sessions WHERE expires_at <= :now');
        $stmt->execute(['now' => $now->format('Y-m-d H:i:s.u')]);

        return $stmt->rowCount();
    }
}
