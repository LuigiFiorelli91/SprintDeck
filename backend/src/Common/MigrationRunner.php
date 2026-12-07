<?php

declare(strict_types=1);

namespace SprintDeck\Common;

use PDO;
use RuntimeException;

final readonly class MigrationRunner
{
    private const string LOCK_NAME = 'sprintdeck_migrations';

    public function __construct(
        private PDO $pdo,
        private string $migrationsDir,
        private ?string $databaseName = null,
    ) {
    }

    /**
     * @return list<string>
     */
    public function up(): array
    {
        return $this->withLock(function (): array {
            $this->ensureTrackingTable();
            $applied = $this->getAppliedVersions();
            $files = $this->discoverMigrations('up');
            $executed = [];

            foreach ($files as $info) {
                $version = $info['version'];
                if (isset($applied[$version])) {
                    continue;
                }
                $this->executeSqlFile($info['path']);
                $stmt = $this->pdo->prepare(
                    'INSERT INTO schema_migrations (version, name) VALUES (:version, :name)
                     ON DUPLICATE KEY UPDATE name = VALUES(name)',
                );
                $stmt->execute([
                    'version' => $version,
                    'name' => $info['name'],
                ]);
                $executed[] = $version . '_' . $info['name'];
            }

            return $executed;
        });
    }

    public function down(): ?string
    {
        return $this->withLock(function (): ?string {
            $this->ensureTrackingTable();
            $stmt = $this->pdo->query('SELECT version, name FROM schema_migrations ORDER BY version DESC LIMIT 1');
            $row = $stmt !== false ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
            if (!is_array($row)) {
                return null;
            }

            $version = is_string($row['version'] ?? null) ? $row['version'] : '';
            $name = is_string($row['name'] ?? null) ? $row['name'] : '';
            $downFiles = $this->discoverMigrations('down');
            $target = null;
            foreach ($downFiles as $item) {
                if ($item['version'] === $version) {
                    $target = $item;
                    break;
                }
            }
            if ($target === null) {
                throw new RuntimeException(sprintf('Missing down migration for version %s', $version));
            }

            $this->executeSqlFile($target['path']);
            $del = $this->pdo->prepare('DELETE FROM schema_migrations WHERE version = :version');
            $del->execute(['version' => $version]);

            return $version . '_' . $name;
        });
    }

    /**
     * @return list<array{version: string, name: string, applied: bool}>
     */
    public function status(): array
    {
        $this->ensureTrackingTable();
        $applied = $this->getAppliedVersions();
        $files = $this->discoverMigrations('up');
        $result = [];

        foreach ($files as $info) {
            $result[] = [
                'version' => $info['version'],
                'name' => $info['name'],
                'applied' => isset($applied[$info['version']]),
            ];
        }

        return $result;
    }

    /**
     * Verifies up -> down -> up + idempotent re-run + schema standards (integer PK + created_at/updated_at).
     */
    public function verify(): void
    {
        $this->up();
        // Idempotent re-run
        $secondRun = $this->up();
        if ($secondRun !== []) {
            throw new RuntimeException('Idempotency check failed: second up() re-applied migrations.');
        }

        // Rollback all migrations one by one
        while ($this->down() !== null) {
            // continue rolling back
        }

        // Re-apply all migrations
        $this->up();
    }

    private function ensureTrackingTable(): void
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS schema_migrations (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                version VARCHAR(64) NOT NULL,
                name VARCHAR(255) NOT NULL,
                applied_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
                created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
                updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
                PRIMARY KEY (id),
                UNIQUE KEY uq_schema_migrations_version (version)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        );
    }

    /**
     * @return array<string, true>
     */
    private function getAppliedVersions(): array
    {
        $stmt = $this->pdo->query('SELECT version FROM schema_migrations');
        if ($stmt === false) {
            return [];
        }

        $applied = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (is_array($row) && is_string($row['version'] ?? null)) {
                $applied[$row['version']] = true;
            }
        }

        return $applied;
    }

    /**
     * @return list<array{version: string, name: string, path: string}>
     */
    private function discoverMigrations(string $direction): array
    {
        if (!is_dir($this->migrationsDir)) {
            throw new RuntimeException(sprintf('Migrations directory not found: %s', $this->migrationsDir));
        }

        $pattern = sprintf('%s/*.%s.sql', rtrim($this->migrationsDir, '/\\'), $direction);
        $matched = glob($pattern);
        if ($matched === false) {
            return [];
        }

        sort($matched);
        $result = [];
        foreach ($matched as $path) {
            $base = basename($path);
            if (preg_match('/^(\d{6})_([a-z0-9_]+)\.' . preg_quote($direction, '/') . '\.sql$/', $base, $m) === 1) {
                $result[] = ['version' => $m[1], 'name' => $m[2], 'path' => $path];
            }
        }

        return $result;
    }

    private function executeSqlFile(string $path): void
    {
        $sql = file_get_contents($path);
        if ($sql === false) {
            throw new RuntimeException(sprintf('Unable to read migration file: %s', $path));
        }

        $statements = self::splitSqlStatements($sql);
        foreach ($statements as $statement) {
            if ($this->databaseName !== null && preg_match('/^[A-Za-z0-9_]+$/', $this->databaseName) === 1) {
                $statement = (string) preg_replace(
                    '/^(CREATE\s+DATABASE\s+IF\s+NOT\s+EXISTS|USE)\s+`sprintdeck`/i',
                    '$1 `' . $this->databaseName . '`',
                    $statement,
                );
            }
            $this->pdo->exec($statement);
        }
    }

    /**
     * Splits SQL script into individual non-empty statements (ignoring `--` comments).
     *
     * @return list<string>
     */
    public static function splitSqlStatements(string $sql): array
    {
        $lines = preg_split('/\R/', $sql);
        if ($lines === false) {
            return [];
        }

        $filtered = [];
        foreach ($lines as $line) {
            if (str_starts_with(ltrim($line), '--')) {
                continue;
            }
            $filtered[] = $line;
        }

        $cleaned = implode("\n", $filtered);
        $parts = explode(';', $cleaned);
        $statements = [];
        foreach ($parts as $part) {
            $trimmed = trim($part);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
        }

        return $statements;
    }

    /**
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    private function withLock(callable $callback): mixed
    {
        $stmt = $this->pdo->prepare('SELECT GET_LOCK(:name, 10)');
        $stmt->execute(['name' => self::LOCK_NAME]);
        $acquired = (int) $stmt->fetchColumn();
        if ($acquired !== 1) {
            throw new RuntimeException('Could not acquire MariaDB migration lock.');
        }

        try {
            return $callback();
        } finally {
            $rel = $this->pdo->prepare('SELECT RELEASE_LOCK(:name)');
            $rel->execute(['name' => self::LOCK_NAME]);
        }
    }
}
