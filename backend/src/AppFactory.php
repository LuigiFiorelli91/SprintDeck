<?php

declare(strict_types=1);

namespace SprintDeck;

use Psr\Container\ContainerInterface;
use Slim\App;
use Slim\Factory\AppFactory as SlimAppFactory;
use SprintDeck\Common\Database;
use SprintDeck\Common\LoggerFactory;
use SprintDeck\Common\Middleware\CorsMiddleware;
use SprintDeck\Common\Middleware\ErrorHandlerMiddleware;
use SprintDeck\Common\Middleware\JsonBodyLimitMiddleware;
use SprintDeck\Common\Middleware\RequestIdMiddleware;
use SprintDeck\Common\Middleware\SecurityHeadersMiddleware;
use SprintDeck\Config\AppConfig;
use SprintDeck\Config\VersionProvider;
use SprintDeck\Modules\System\ChangelogController;
use SprintDeck\Modules\System\HealthController;
use SprintDeck\Modules\System\PublicConfigController;

final class AppFactory
{
    /**
     * @return App<ContainerInterface|null>
     */
    public static function create(
        AppConfig $config,
        string $projectRoot,
        ?Database $database = null,
    ): App {
        $app = SlimAppFactory::create();

        $logger = LoggerFactory::create($config->env, $projectRoot . '/backend/logs');
        $versionProvider = new VersionProvider(
            $projectRoot . '/VERSION',
            $projectRoot . '/changelog.json',
        );
        $db = $database ?? new Database($config);

        $healthController = new HealthController($versionProvider, $db);
        $publicConfigController = new PublicConfigController($config, $versionProvider);
        $changelogController = new ChangelogController($versionProvider);

        $app->get('/api/v1/health/live', [$healthController, 'live']);
        $app->get('/api/v1/health/ready', [$healthController, 'ready']);
        $app->get('/api/v1/config/public', [$publicConfigController, 'show']);
        $app->get('/api/v1/changelog', [$changelogController, 'index']);

        $app->addRoutingMiddleware();
        $app->add(new JsonBodyLimitMiddleware(65536));
        $app->add(new CorsMiddleware($config));
        $app->add(new SecurityHeadersMiddleware($config));
        $app->add(new ErrorHandlerMiddleware($logger));
        $app->add(new RequestIdMiddleware());

        return $app;
    }
}
