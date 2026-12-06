<?php

declare(strict_types=1);

use SprintDeck\AppFactory;
use SprintDeck\Config\AppConfig;

require dirname(__DIR__) . '/vendor/autoload.php';

$projectRoot = dirname(__DIR__, 2);
$configPath = dirname(__DIR__) . '/config/config.json';

if (!is_file($configPath)) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'error' => [
            'code' => 'CONFIGURATION_MISSING',
            'message' => 'Application configuration is missing. Copy backend/config/config.template.json to backend/config/config.json.',
            'details' => [],
            'requestId' => '',
        ],
    ], JSON_THROW_ON_ERROR);
    exit(1);
}

$config = AppConfig::fromFile($configPath);
$app = AppFactory::create($config, $projectRoot);
$app->run();
