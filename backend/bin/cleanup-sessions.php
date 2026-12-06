#!/usr/bin/env php
<?php

declare(strict_types=1);

use SprintDeck\Common\Database;
use SprintDeck\Common\SystemClock;
use SprintDeck\Config\AppConfig;
use SprintDeck\Modules\Admin\DatabaseAdminRepository;
use SprintDeck\Modules\Audit\AuditRepository;

require dirname(__DIR__) . '/vendor/autoload.php';

$dryRun = in_array('--dry-run', $argv, true);
$configPath = dirname(__DIR__) . '/config/config.json';
for ($i = 1; $i < $argc; $i++) {
    if ($argv[$i] === '--config' && isset($argv[$i + 1])) {
        $configPath = $argv[$i + 1];
        $i++;
    }
}

try {
    $config = AppConfig::fromFile($configPath);
    $db = new Database($config);
    $clock = new SystemClock();
    $adminRepo = new DatabaseAdminRepository($db);

    if ($dryRun) {
        $count = $adminRepo->countExpiredSessions($clock->now(), $config->sessionExpirationDays);
        echo sprintf("[DRY-RUN] %d expired session(s) older than %d days would be deleted.\n", $count, $config->sessionExpirationDays);
        exit(0);
    }

    $deleted = $adminRepo->cleanupExpiredSessions($clock->now(), $config->sessionExpirationDays);
    (new AuditRepository($db))->record('admin.sessions_cleanup', 'system', 'cli', null, null, [
        'deletedCount' => $deleted,
    ]);
    echo sprintf("Cleanup complete: %d expired session(s) deleted.\n", $deleted);
    exit(0);
} catch (\Throwable $e) {
    fwrite(STDERR, 'Cleanup error: ' . $e->getMessage() . "\n");
    exit(1);
}
