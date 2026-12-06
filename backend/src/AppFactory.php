<?php

declare(strict_types=1);

namespace SprintDeck;

use Psr\Container\ContainerInterface;
use Slim\App;
use Slim\Factory\AppFactory as SlimAppFactory;
use Slim\Routing\RouteCollectorProxy;
use SprintDeck\Common\ClockInterface;
use SprintDeck\Common\Database;
use SprintDeck\Common\LoggerFactory;
use SprintDeck\Common\Middleware\CorsMiddleware;
use SprintDeck\Common\Middleware\ErrorHandlerMiddleware;
use SprintDeck\Common\Middleware\JsonBodyLimitMiddleware;
use SprintDeck\Common\Middleware\RequestIdMiddleware;
use SprintDeck\Common\Middleware\SecurityHeadersMiddleware;
use SprintDeck\Common\Security\DatabaseRateLimiter;
use SprintDeck\Common\Security\RateLimiterInterface;
use SprintDeck\Common\SystemClock;
use SprintDeck\Config\AppConfig;
use SprintDeck\Config\VersionProvider;
use SprintDeck\Modules\Admin\AdminAuthController;
use SprintDeck\Modules\Admin\AdminAuthMiddleware;
use SprintDeck\Modules\Admin\AdminAuthService;
use SprintDeck\Modules\Admin\AdminSessionRepositoryInterface;
use SprintDeck\Modules\Admin\DatabaseAdminSessionRepository;
use SprintDeck\Modules\Audit\AuditRepository;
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
        ?ClockInterface $clock = null,
        ?RateLimiterInterface $rateLimiter = null,
        ?AdminSessionRepositoryInterface $adminSessions = null,
        ?AuditRepository $auditRepository = null,
    ): App {
        $app = SlimAppFactory::create();

        $logger = LoggerFactory::create($config->env, $projectRoot . '/backend/logs');
        $versionProvider = new VersionProvider(
            $projectRoot . '/VERSION',
            $projectRoot . '/changelog.json',
        );
        $db = $database ?? new Database($config);
        $clk = $clock ?? new SystemClock();
        $limiter = $rateLimiter ?? new DatabaseRateLimiter($db, $clk);
        $adminRepo = $adminSessions ?? new DatabaseAdminSessionRepository($db);
        $audit = $auditRepository ?? ($adminSessions === null ? new AuditRepository($db) : null);

        $healthController = new HealthController($versionProvider, $db);
        $publicConfigController = new PublicConfigController($config, $versionProvider);
        $changelogController = new ChangelogController($versionProvider);

        $adminAuthService = new AdminAuthService($config, $adminRepo, $limiter, $clk, $audit);
        $adminAuthController = new AdminAuthController($adminAuthService, $config);
        $adminAuthMiddleware = new AdminAuthMiddleware($adminAuthService);

        $app->get('/api/v1/health/live', [$healthController, 'live']);
        $app->get('/api/v1/health/ready', [$healthController, 'ready']);
        $app->get('/api/v1/config/public', [$publicConfigController, 'show']);
        $app->get('/api/v1/changelog', [$changelogController, 'index']);

        $app->post('/api/v1/admin/login', [$adminAuthController, 'login']);
        $app->group('/api/v1/admin', static function (RouteCollectorProxy $group) use ($adminAuthController): void {
            $group->get('/me', [$adminAuthController, 'me']);
            $group->post('/logout', [$adminAuthController, 'logout']);
        })->add($adminAuthMiddleware);

        $app->addRoutingMiddleware();
        $app->add(new JsonBodyLimitMiddleware(65536));
        $app->add(new CorsMiddleware($config));
        $app->add(new SecurityHeadersMiddleware($config));
        $app->add(new ErrorHandlerMiddleware($logger));
        $app->add(new RequestIdMiddleware());

        return $app;
    }
}
