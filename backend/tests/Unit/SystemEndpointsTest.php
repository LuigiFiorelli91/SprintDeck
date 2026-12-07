<?php

declare(strict_types=1);

namespace SprintDeck\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ServerRequestFactory;
use SprintDeck\AppFactory;
use SprintDeck\Config\AppConfig;

final class SystemEndpointsTest extends TestCase
{
    private function createTestConfig(): AppConfig
    {
        $raw = file_get_contents(dirname(__DIR__, 2) . '/config/config.template.json');
        self::assertIsString($raw);
        $data = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
        self::assertIsArray($data);
        $data['app']['env'] = 'test';

        return AppConfig::fromArray($data);
    }

    public function testHealthLiveReturnsOkWithVersionAndSecurityHeaders(): void
    {
        $app = AppFactory::create($this->createTestConfig(), dirname(__DIR__, 3));
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/api/v1/health/live');
        $response = $app->handle($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('nosniff', $response->getHeaderLine('X-Content-Type-Options'));
        self::assertSame('DENY', $response->getHeaderLine('X-Frame-Options'));
        self::assertNotSame('', $response->getHeaderLine('X-Request-Id'));

        $body = json_decode((string) $response->getBody(), true, 16, JSON_THROW_ON_ERROR);
        self::assertIsArray($body);
        $expectedVersion = trim((string) file_get_contents(dirname(__DIR__, 3) . '/VERSION'));
        self::assertSame('ok', $body['status']);
        self::assertSame($expectedVersion, $body['version']);
    }

    public function testPublicConfigReturnsPollingAndPresets(): void
    {
        $app = AppFactory::create($this->createTestConfig(), dirname(__DIR__, 3));
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/api/v1/config/public');
        $response = $app->handle($request);

        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true, 16, JSON_THROW_ON_ERROR);
        self::assertIsArray($body);
        self::assertSame(3, $body['data']['pollingIntervalSeconds']);
        self::assertSame(15, $body['data']['offlineTimeoutSeconds']);
        self::assertCount(5, $body['data']['deckPresets']);
    }

    public function testChangelogReturnsStructuredEntries(): void
    {
        $app = AppFactory::create($this->createTestConfig(), dirname(__DIR__, 3));
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/api/v1/changelog');
        $response = $app->handle($request);

        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true, 16, JSON_THROW_ON_ERROR);
        self::assertIsArray($body);
        $expectedVersion = trim((string) file_get_contents(dirname(__DIR__, 3) . '/VERSION'));
        self::assertNotEmpty($body['data']);
        self::assertSame($expectedVersion, $body['data'][0]['version']);
    }

    public function testUnknownRouteReturnsStandard404Envelope(): void
    {
        $app = AppFactory::create($this->createTestConfig(), dirname(__DIR__, 3));
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/api/v1/does-not-exist');
        $response = $app->handle($request);

        self::assertSame(404, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true, 16, JSON_THROW_ON_ERROR);
        self::assertIsArray($body);
        self::assertSame('RESOURCE_NOT_FOUND', $body['error']['code']);
    }

    public function testSubpathBasePathRoutesCorrectly(): void
    {
        $raw = file_get_contents(dirname(__DIR__, 2) . '/config/config.template.json');
        self::assertIsString($raw);
        $data = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
        self::assertIsArray($data);
        $data['app']['env'] = 'test';
        $data['app']['base_path'] = '/app/sprintdeck';

        $app = AppFactory::create(AppConfig::fromArray($data), dirname(__DIR__, 3));
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/app/sprintdeck/api/v1/health/live');
        $response = $app->handle($request);

        self::assertSame(200, $response->getStatusCode());
    }
}
