<?php

declare(strict_types=1);

namespace SprintDeck\Common;

use Monolog\Formatter\JsonFormatter;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use Monolog\LogRecord;

final class LoggerFactory
{
    private const array REDACTED_KEYS = [
        'password',
        'password_hash',
        'smtp_password',
        'token',
        'user_token',
        'cookie',
        'authorization',
        'sender_email',
    ];

    public static function create(string $env, ?string $logDir = null): Logger
    {
        $logger = new Logger('sprintdeck');
        $level = $env === 'production' ? Level::Info : Level::Debug;

        if ($logDir !== null && $env !== 'test') {
            if (!is_dir($logDir)) {
                @mkdir($logDir, 0750, true);
            }
            $handler = new RotatingFileHandler($logDir . '/app.log', 30, $level);
        } else {
            $handler = new StreamHandler('php://stderr', $env === 'test' ? Level::Error : $level);
        }

        $handler->setFormatter(new JsonFormatter());
        $logger->pushHandler($handler);

        $logger->pushProcessor(static function (LogRecord $record): LogRecord {
            return $record->with(context: self::redactArray($record->context));
        });

        return $logger;
    }

    /**
     * @param array<mixed, mixed> $data
     * @return array<mixed, mixed>
     */
    private static function redactArray(array $data): array
    {
        $sanitized = [];
        foreach ($data as $key => $value) {
            $lowerKey = is_string($key) ? strtolower($key) : '';
            if ($lowerKey !== '' && self::isSensitiveKey($lowerKey)) {
                $sanitized[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $sanitized[$key] = self::redactArray($value);
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }

    private static function isSensitiveKey(string $key): bool
    {
        foreach (self::REDACTED_KEYS as $needle) {
            if (str_contains($key, $needle)) {
                return true;
            }
        }

        return false;
    }
}
