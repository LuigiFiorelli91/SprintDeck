#!/usr/bin/env php
<?php

declare(strict_types=1);

use SprintDeck\Common\Database;
use SprintDeck\Common\MigrationRunner;
use SprintDeck\Config\AppConfig;

require dirname(__DIR__) . '/vendor/autoload.php';

$command = $argv[1] ?? '';
if (!in_array($command, ['up', 'down', 'status', 'verify'], true)) {
    fwrite(STDERR, "Usage: php backend/bin/migrate.php <up|down|status|verify> [--config path]\n");
    exit(2);
}

$configPath = dirname(__DIR__) . '/config/config.json';
for ($i = 2; $i < $argc; $i++) {
    if ($argv[$i] === '--config' && isset($argv[$i + 1])) {
        $configPath = $argv[$i + 1];
        $i++;
    }
}

try {
    $config = AppConfig::fromFile($configPath);

    // Ensure target database exists before opening DB-scoped PDO connection
    if (preg_match('/^[A-Za-z0-9_]+$/', $config->dbName) === 1) {
        try {
            $serverDsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $config->dbHost, $config->dbPort);
            $serverPdo = new PDO($serverDsn, $config->dbUser, $config->dbPassword, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
            $serverPdo->exec(sprintf(
                'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
                $config->dbName,
            ));
        } catch (\Throwable) {
            // If user lacks global CREATE privilege and DB already exists, fall through to DB connection
        }
    }

    $db = new Database($config);
    $migrationsDir = dirname(__DIR__, 2) . '/migrations';
    $runner = new MigrationRunner($db->pdo(), $migrationsDir, $config->dbName);

    switch ($command) {
        case 'up':
            $applied = $runner->up();
            if ($applied === []) {
                echo "No pending migrations.\n";
            } else {
                foreach ($applied as $item) {
                    echo "Applied: {$item}\n";
                }
            }
            break;

        case 'down':
            $reverted = $runner->down();
            if ($reverted === null) {
                echo "No applied migrations to roll back.\n";
            } else {
                echo "Rolled back: {$reverted}\n";
            }
            break;

        case 'status':
            foreach ($runner->status() as $entry) {
                $flag = $entry['applied'] ? 'APPLIED' : 'PENDING';
                echo sprintf("[%s] %s_%s\n", $flag, $entry['version'], $entry['name']);
            }
            break;

        case 'verify':
            $runner->verify();
            echo "PASS: Migration cycle up -> down -> up + idempotency verified.\n";
            break;
    }

    exit(0);
} catch (\Throwable $e) {
    fwrite(STDERR, 'Migration error: ' . $e->getMessage() . "\n");
    exit(1);
}
