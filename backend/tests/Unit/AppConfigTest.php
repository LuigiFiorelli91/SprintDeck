<?php

declare(strict_types=1);

namespace SprintDeck\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use SprintDeck\Config\AppConfig;

final class AppConfigTest extends TestCase
{
    public function testLoadsValidTemplateConfiguration(): void
    {
        $templatePath = dirname(__DIR__, 2) . '/config/config.template.json';
        $config = AppConfig::fromFile($templatePath);

        self::assertSame('development', $config->env);
        self::assertSame(3, $config->pollingIntervalSeconds);
        self::assertSame(15, $config->offlineTimeoutSeconds);
        self::assertSame(60, $config->sessionExpirationDays);
        self::assertSame('admin', $config->adminUsername);
    }

    public function testRejectsInvalidPollingInterval(): void
    {
        $raw = file_get_contents(dirname(__DIR__, 2) . '/config/config.template.json');
        self::assertIsString($raw);
        $data = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
        self::assertIsArray($data);
        $data['poker']['polling_interval_seconds'] = 0;

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('poker.polling_interval_seconds');

        AppConfig::fromArray($data);
    }
}
