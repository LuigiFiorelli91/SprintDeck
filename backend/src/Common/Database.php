<?php

declare(strict_types=1);

namespace SprintDeck\Common;

use PDO;
use SprintDeck\Config\AppConfig;

final class Database
{
    private ?PDO $pdo = null;

    public function __construct(
        private readonly AppConfig $config,
        ?PDO $existingPdo = null,
    ) {
        $this->pdo = $existingPdo;
    }

    public function pdo(): PDO
    {
        if ($this->pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $this->config->dbHost,
                $this->config->dbPort,
                $this->config->dbName,
            );

            $pdo = new PDO($dsn, $this->config->dbUser, $this->config->dbPassword, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $pdo->exec("SET time_zone = '+00:00'");
            $this->pdo = $pdo;
        }

        return $this->pdo;
    }

    public function ping(): bool
    {
        try {
            $stmt = $this->pdo()->query('SELECT 1');

            return $stmt !== false;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @template T
     * @param callable(PDO): T $callback
     * @return T
     */
    public function transaction(callable $callback): mixed
    {
        $pdo = $this->pdo();
        $pdo->beginTransaction();

        try {
            $result = $callback($pdo);
            $pdo->commit();

            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
