<?php

declare(strict_types=1);

namespace SprintDeck\Config;

use RuntimeException;

final readonly class AppConfig
{
    /**
     * @param list<string> $corsAllowedOrigins
     */
    public function __construct(
        public string $env,
        public string $basePath,
        public string $baseUrl,
        public string $timezone,
        public string $dbHost,
        public int $dbPort,
        public string $dbName,
        public string $dbUser,
        public string $dbPassword,
        public int $pollingIntervalSeconds,
        public int $offlineTimeoutSeconds,
        public int $sessionExpirationDays,
        public string $adminUsername,
        public string $adminPasswordHash,
        public int $adminSessionTtlHours,
        public array $corsAllowedOrigins,
        public bool $cookieSecure,
        public string $mailDriver,
        public string $smtpHost,
        public int $smtpPort,
        public string $smtpEncryption,
        public string $smtpUsername,
        public string $smtpPassword,
        public string $mailFromAddress,
        public string $mailFromName,
        public string $mailContactRecipient,
        public string $realtimeDriver = 'none',
        public string $realtimeApiUrl = 'http://127.0.0.1:8000/api',
        public string $realtimeApiKey = '',
        public string $realtimeTokenHmacSecret = '',
        public string $realtimePublicWsUrl = '/realtime/connection/websocket',
        public string $realtimeChannelNamespace = 'sprintdeck',
        public float $realtimeTimeoutSeconds = 1.5,
    ) {
    }

    public function isRealtimeEnabled(): bool
    {
        return $this->realtimeDriver === 'centrifugo'
            && $this->realtimeApiUrl !== ''
            && $this->realtimeApiKey !== ''
            && $this->realtimeTokenHmacSecret !== ''
            && $this->realtimePublicWsUrl !== '';
    }

    public static function fromFile(string $path): self
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException(sprintf('Configuration file not found or unreadable: %s', $path));
        }

        $raw = file_get_contents($path);
        if ($raw === false) {
            throw new RuntimeException(sprintf('Failed to read configuration file: %s', $path));
        }

        try {
            $decoded = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new RuntimeException('Invalid JSON in configuration file: ' . $e->getMessage(), 0, $e);
        }

        if (!is_array($decoded)) {
            throw new RuntimeException('Configuration root must be a JSON object.');
        }

        return self::fromArray($decoded);
    }

    /**
     * @param array<mixed, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $app = self::requireSection($data, 'app');
        $db = self::requireSection($data, 'database');
        $poker = self::requireSection($data, 'poker');
        $admin = self::requireSection($data, 'admin');
        $security = self::requireSection($data, 'security');
        $mail = self::requireSection($data, 'mail');

        $env = self::requireString($app, 'env', 'app.env');
        if (!in_array($env, ['development', 'test', 'production'], true)) {
            throw new RuntimeException('Invalid app.env value; expected development, test, or production.');
        }

        $polling = self::requireInt($poker, 'polling_interval_seconds', 'poker.polling_interval_seconds', 1, 30);
        $offline = self::requireInt($poker, 'offline_timeout_seconds', 'poker.offline_timeout_seconds', 5, 120);
        $expiration = self::requireInt($poker, 'session_expiration_days', 'poker.session_expiration_days', 1, 365);
        $ttlHours = self::requireInt($admin, 'session_ttl_hours', 'admin.session_ttl_hours', 1, 72);

        $rawOrigins = $security['cors_allowed_origins'] ?? null;
        if (!is_array($rawOrigins)) {
            throw new RuntimeException('Missing or invalid security.cors_allowed_origins array.');
        }
        $origins = [];
        foreach ($rawOrigins as $origin) {
            if (!is_string($origin) || trim($origin) === '') {
                throw new RuntimeException('Each entry in security.cors_allowed_origins must be a non-empty string.');
            }
            $origins[] = rtrim(trim($origin), '/');
        }

        $cookieSecure = $security['cookie_secure'] ?? null;
        if (!is_bool($cookieSecure)) {
            throw new RuntimeException('Missing or invalid boolean security.cookie_secure.');
        }

        $mailDriver = self::requireString($mail, 'driver', 'mail.driver');
        if (!in_array($mailDriver, ['smtp', 'mail', 'null'], true)) {
            throw new RuntimeException('Invalid mail.driver; expected smtp, mail, or null.');
        }

        $smtpEncryption = self::optionalString($mail, 'smtp_encryption', 'tls');
        if (!in_array($smtpEncryption, ['tls', 'ssl', 'none', ''], true)) {
            throw new RuntimeException('Invalid mail.smtp_encryption; expected tls, ssl, or none.');
        }

        $rawBasePath = trim(self::optionalString($app, 'base_path', ''));
        $basePath = $rawBasePath === '' || $rawBasePath === '/'
            ? ''
            : '/' . trim($rawBasePath, '/');

        $realtime = is_array($data['realtime'] ?? null) ? $data['realtime'] : [];
        $realtimeDriver = trim(self::optionalString($realtime, 'driver', 'none'));
        if (!in_array($realtimeDriver, ['none', 'centrifugo'], true)) {
            throw new RuntimeException('Invalid realtime.driver; expected none or centrifugo.');
        }

        $realtimeApiUrl = rtrim(trim(self::optionalString($realtime, 'api_url', 'http://127.0.0.1:8000/api')), '/');
        $realtimeApiKey = trim(self::optionalString($realtime, 'api_key', ''));
        $realtimeTokenHmacSecret = trim(self::optionalString($realtime, 'token_hmac_secret', ''));
        $realtimePublicWsUrl = trim(self::optionalString($realtime, 'public_ws_url', '/realtime/connection/websocket'));
        $realtimeChannelNamespace = trim(self::optionalString($realtime, 'channel_namespace', 'sprintdeck'));
        if ($realtimeChannelNamespace === '' || preg_match('/^[a-z0-9_-]{1,32}$/', $realtimeChannelNamespace) !== 1) {
            throw new RuntimeException('Invalid realtime.channel_namespace; expected 1-32 lowercase alphanumeric, _ or - characters.');
        }

        $rawTimeout = $realtime['timeout_seconds'] ?? 1.5;
        if ((!is_int($rawTimeout) && !is_float($rawTimeout)) || (float) $rawTimeout < 0.2 || (float) $rawTimeout > 10.0) {
            throw new RuntimeException('Configuration number realtime.timeout_seconds must be between 0.2 and 10.0.');
        }
        $realtimeTimeoutSeconds = (float) $rawTimeout;

        if ($realtimeDriver === 'centrifugo') {
            if ($realtimeApiUrl === '' || $realtimeApiKey === '' || $realtimeTokenHmacSecret === '' || $realtimePublicWsUrl === '') {
                throw new RuntimeException('When realtime.driver is centrifugo, api_url, api_key, token_hmac_secret, and public_ws_url are required.');
            }
        }

        return new self(
            env: $env,
            basePath: $basePath,
            baseUrl: rtrim(self::requireString($app, 'base_url', 'app.base_url'), '/'),
            timezone: self::requireString($app, 'timezone', 'app.timezone'),
            dbHost: self::requireString($db, 'host', 'database.host'),
            dbPort: self::requireInt($db, 'port', 'database.port', 1, 65535),
            dbName: self::requireString($db, 'name', 'database.name'),
            dbUser: self::requireString($db, 'user', 'database.user'),
            dbPassword: self::optionalString($db, 'password', ''),
            pollingIntervalSeconds: $polling,
            offlineTimeoutSeconds: $offline,
            sessionExpirationDays: $expiration,
            adminUsername: self::requireString($admin, 'username', 'admin.username'),
            adminPasswordHash: self::requireString($admin, 'password_hash', 'admin.password_hash'),
            adminSessionTtlHours: $ttlHours,
            corsAllowedOrigins: $origins,
            cookieSecure: $cookieSecure,
            mailDriver: $mailDriver,
            smtpHost: self::optionalString($mail, 'smtp_host', 'localhost'),
            smtpPort: self::requireInt($mail, 'smtp_port', 'mail.smtp_port', 1, 65535),
            smtpEncryption: $smtpEncryption === '' ? 'none' : $smtpEncryption,
            smtpUsername: self::optionalString($mail, 'smtp_username', ''),
            smtpPassword: self::optionalString($mail, 'smtp_password', ''),
            mailFromAddress: self::requireString($mail, 'from_address', 'mail.from_address'),
            mailFromName: self::requireString($mail, 'from_name', 'mail.from_name'),
            mailContactRecipient: self::requireString($mail, 'contact_recipient', 'mail.contact_recipient'),
            realtimeDriver: $realtimeDriver,
            realtimeApiUrl: $realtimeApiUrl,
            realtimeApiKey: $realtimeApiKey,
            realtimeTokenHmacSecret: $realtimeTokenHmacSecret,
            realtimePublicWsUrl: $realtimePublicWsUrl,
            realtimeChannelNamespace: $realtimeChannelNamespace,
            realtimeTimeoutSeconds: $realtimeTimeoutSeconds,
        );
    }

    /**
     * @param array<mixed, mixed> $root
     * @return array<mixed, mixed>
     */
    private static function requireSection(array $root, string $key): array
    {
        $val = $root[$key] ?? null;
        if (!is_array($val)) {
            throw new RuntimeException(sprintf('Missing or invalid configuration section: %s', $key));
        }

        return $val;
    }

    /**
     * @param array<mixed, mixed> $section
     */
    private static function requireString(array $section, string $key, string $path): string
    {
        $val = $section[$key] ?? null;
        if (!is_string($val) || trim($val) === '') {
            throw new RuntimeException(sprintf('Missing or empty configuration string: %s', $path));
        }

        return trim($val);
    }

    /**
     * @param array<mixed, mixed> $section
     */
    private static function optionalString(array $section, string $key, string $default): string
    {
        $val = $section[$key] ?? null;
        if ($val === null) {
            return $default;
        }
        if (!is_string($val)) {
            throw new RuntimeException(sprintf('Configuration field %s must be a string.', $key));
        }

        return $val;
    }

    /**
     * @param array<mixed, mixed> $section
     */
    private static function requireInt(array $section, string $key, string $path, int $min, int $max): int
    {
        $val = $section[$key] ?? null;
        if (!is_int($val) || $val < $min || $val > $max) {
            throw new RuntimeException(sprintf('Configuration integer %s must be between %d and %d.', $path, $min, $max));
        }

        return $val;
    }
}
