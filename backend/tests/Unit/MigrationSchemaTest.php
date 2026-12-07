<?php

declare(strict_types=1);

namespace SprintDeck\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SprintDeck\Common\MigrationRunner;

final class MigrationSchemaTest extends TestCase
{
    public function testInitialMigrationContainsAllTablesWithIntegerPkAndAutomaticTimestamps(): void
    {
        $migrationsDir = dirname(__DIR__, 3) . '/migrations';
        $upPath = $migrationsDir . '/000001_init_schema.up.sql';
        $downPath = $migrationsDir . '/000001_init_schema.down.sql';

        self::assertFileExists($upPath);
        self::assertFileExists($downPath);

        $upSql = file_get_contents($upPath);
        $downSql = file_get_contents($downPath);
        self::assertIsString($upSql);
        self::assertIsString($downSql);

        $upStatements = MigrationRunner::splitSqlStatements($upSql);
        $downStatements = MigrationRunner::splitSqlStatements($downSql);

        self::assertCount(10, $upStatements);
        self::assertCount(8, $downStatements);

        self::assertStringContainsString('CREATE DATABASE IF NOT EXISTS `sprintdeck`', $upStatements[0]);
        self::assertStringContainsString('USE `sprintdeck`', $upStatements[1]);

        foreach (array_slice($upStatements, 2) as $stmt) {
            self::assertStringContainsString('CREATE TABLE IF NOT EXISTS', $stmt);
            self::assertStringContainsString('id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT', $stmt);
            self::assertStringContainsString('created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)', $stmt);
            self::assertStringContainsString('updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)', $stmt);
        }

        foreach ($downStatements as $stmt) {
            self::assertStringContainsString('DROP TABLE IF EXISTS', $stmt);
        }
    }

    public function testParticipantIpMigrationIsIdempotentAndReversible(): void
    {
        $migrationsDir = dirname(__DIR__, 3) . '/migrations';
        $upPath = $migrationsDir . '/000002_participant_ip_address.up.sql';
        $downPath = $migrationsDir . '/000002_participant_ip_address.down.sql';

        self::assertFileExists($upPath);
        self::assertFileExists($downPath);

        $upSql = file_get_contents($upPath);
        $downSql = file_get_contents($downPath);
        self::assertIsString($upSql);
        self::assertIsString($downSql);

        self::assertStringContainsString('ADD COLUMN IF NOT EXISTS ip_address VARCHAR(45)', $upSql);
        self::assertStringContainsString('DROP COLUMN IF EXISTS ip_address', $downSql);
    }
}
