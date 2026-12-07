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
use SprintDeck\Integrations\Mail\MailerInterface;
use SprintDeck\Integrations\Mail\PhpMailerAdapter;
use SprintDeck\Integrations\Realtime\CentrifugoPublisher;
use SprintDeck\Integrations\Realtime\NullRealtimePublisher;
use SprintDeck\Integrations\Realtime\RealtimePublisherInterface;
use SprintDeck\Modules\Admin\AdminAuthController;
use SprintDeck\Modules\Admin\AdminAuthMiddleware;
use SprintDeck\Modules\Admin\AdminAuthService;
use SprintDeck\Modules\Admin\AdminDashboardController;
use SprintDeck\Modules\Admin\AdminRepositoryInterface;
use SprintDeck\Modules\Admin\AdminSessionRepositoryInterface;
use SprintDeck\Modules\Admin\DatabaseAdminRepository;
use SprintDeck\Modules\Admin\DatabaseAdminSessionRepository;
use SprintDeck\Modules\Audit\AuditRepository;
use SprintDeck\Modules\Contact\ContactController;
use SprintDeck\Modules\Contact\ContactRepositoryInterface;
use SprintDeck\Modules\Contact\ContactService;
use SprintDeck\Modules\Contact\DatabaseContactRepository;
use SprintDeck\Modules\Round\RoundController;
use SprintDeck\Modules\Round\RoundService;
use SprintDeck\Modules\Session\DatabasePlanningPokerRepository;
use SprintDeck\Modules\Session\ExportService;
use SprintDeck\Modules\Session\PlanningPokerRepositoryInterface;
use SprintDeck\Modules\Session\SessionController;
use SprintDeck\Modules\Session\SessionService;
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
        ?PlanningPokerRepositoryInterface $pokerRepo = null,
        ?ContactRepositoryInterface $contactRepo = null,
        ?AdminRepositoryInterface $adminRepo = null,
        ?MailerInterface $mailer = null,
        ?RealtimePublisherInterface $realtime = null,
    ): App {
        $app = SlimAppFactory::create();
        if ($config->basePath !== '') {
            $app->setBasePath($config->basePath);
        }

        $logger = LoggerFactory::create($config->env, $projectRoot . '/backend/logs');
        $versionProvider = new VersionProvider(
            $projectRoot . '/VERSION',
            $projectRoot . '/changelog.json',
        );
        $db = $database ?? new Database($config);
        $clk = $clock ?? new SystemClock();
        $limiter = $rateLimiter ?? new DatabaseRateLimiter($db, $clk);
        $adminSessionRepo = $adminSessions ?? new DatabaseAdminSessionRepository($db);
        $ppRepo = $pokerRepo ?? new DatabasePlanningPokerRepository($db);
        $contacts = $contactRepo ?? new DatabaseContactRepository($db);
        $adminDataRepo = $adminRepo ?? new DatabaseAdminRepository($db);
        $mailAdapter = $mailer ?? new PhpMailerAdapter($config);
        $realtimePublisher = $realtime ?? ($config->isRealtimeEnabled()
            ? new CentrifugoPublisher($config, $logger)
            : new NullRealtimePublisher($config->realtimeChannelNamespace));

        $usesInMemoryDoubles = $adminSessions !== null || $pokerRepo !== null || $contactRepo !== null || $adminRepo !== null;
        $audit = $auditRepository ?? ($usesInMemoryDoubles ? null : new AuditRepository($db));

        $healthController = new HealthController($versionProvider, $db);
        $publicConfigController = new PublicConfigController($config, $versionProvider);
        $changelogController = new ChangelogController($versionProvider);

        $sessionService = new SessionService($ppRepo, $config, $clk, $audit, $realtimePublisher);
        $exportService = new ExportService($ppRepo, $sessionService);
        $sessionController = new SessionController($sessionService, $exportService);

        $roundService = new RoundService($ppRepo, $sessionService, $config, $clk, $audit, $realtimePublisher);
        $roundController = new RoundController($roundService);

        $contactService = new ContactService($contacts, $mailAdapter, $limiter, $logger, $audit);
        $contactController = new ContactController($contactService);

        $adminAuthService = new AdminAuthService($config, $adminSessionRepo, $limiter, $clk, $audit);
        $adminAuthController = new AdminAuthController($adminAuthService, $config);
        $adminDashboardController = new AdminDashboardController($adminDataRepo, $contacts, $config, $clk, $audit);
        $adminAuthMiddleware = new AdminAuthMiddleware($adminAuthService);

        // System & Public routes
        $app->get('/api/v1/health/live', [$healthController, 'live']);
        $app->get('/api/v1/health/ready', [$healthController, 'ready']);
        $app->get('/api/v1/config/public', [$publicConfigController, 'show']);
        $app->get('/api/v1/changelog', [$changelogController, 'index']);
        $app->post('/api/v1/contact', [$contactController, 'submit']);

        // Planning Poker Session & Round routes
        $app->post('/api/v1/sessions', [$sessionController, 'create']);
        $app->post('/api/v1/sessions/{sessionToken}/join', [$sessionController, 'join']);
        $app->get('/api/v1/sessions/{sessionToken}/state', [$sessionController, 'state']);
        $app->get('/api/v1/sessions/{sessionToken}/realtime-token', [$sessionController, 'realtimeToken']);
        $app->post('/api/v1/sessions/{sessionToken}/heartbeat', [$sessionController, 'heartbeat']);
        $app->post('/api/v1/sessions/{sessionToken}/participants/{participantId}/ban', [$sessionController, 'ban']);
        $app->get('/api/v1/sessions/{sessionToken}/export', [$sessionController, 'export']);

        $app->post('/api/v1/sessions/{sessionToken}/rounds', [$roundController, 'create']);
        $app->put('/api/v1/sessions/{sessionToken}/rounds/{roundId}/vote', [$roundController, 'vote']);
        $app->post('/api/v1/sessions/{sessionToken}/rounds/{roundId}/reveal', [$roundController, 'reveal']);
        $app->post('/api/v1/sessions/{sessionToken}/rounds/{roundId}/reset', [$roundController, 'reset']);
        $app->post('/api/v1/sessions/{sessionToken}/rounds/{roundId}/activate', [$roundController, 'activate']);
        $app->post('/api/v1/sessions/{sessionToken}/rounds/{roundId}/accept', [$roundController, 'accept']);

        // Admin Auth & Dashboard routes
        $app->post('/api/v1/admin/login', [$adminAuthController, 'login']);
        $app->group('/api/v1/admin', static function (RouteCollectorProxy $group) use ($adminAuthController, $adminDashboardController): void {
            $group->get('/me', [$adminAuthController, 'me']);
            $group->post('/logout', [$adminAuthController, 'logout']);
            $group->get('/dashboard', [$adminDashboardController, 'dashboard']);
            $group->get('/sessions', [$adminDashboardController, 'sessions']);
            $group->get('/sessions/{id}', [$adminDashboardController, 'sessionDetail']);
            $group->post('/sessions/cleanup', [$adminDashboardController, 'cleanupSessions']);
            $group->get('/contacts', [$adminDashboardController, 'contacts']);
            $group->patch('/contacts/{id}', [$adminDashboardController, 'updateContactStatus']);
            $group->delete('/contacts/{id}', [$adminDashboardController, 'deleteContact']);
            $group->get('/audit-logs', [$adminDashboardController, 'auditLogs']);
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
