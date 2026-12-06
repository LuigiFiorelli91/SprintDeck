#!/usr/bin/env php
<?php

declare(strict_types=1);

use SprintDeck\Common\Database;
use SprintDeck\Config\AppConfig;

require dirname(__DIR__) . '/vendor/autoload.php';

$configPath = dirname(__DIR__) . '/config/config.json';
try {
    $config = AppConfig::fromFile($configPath);
    if ($config->env === 'production') {
        fwrite(STDERR, "Refusing to run demo seed in production environment.\n");
        exit(1);
    }

    $db = new Database($config);
    $pdo = $db->pdo();

    $demoDeck = json_encode([
        'allowZero' => true,
        'maxValue' => '100',
        'allowQuestion' => true,
        'allowCoffee' => true,
        'cards' => ['0', '0.5', '1', '2', '3', '5', '8', '13', '20', '40', '100', '?', 'coffee'],
    ], JSON_THROW_ON_ERROR);

    $db->transaction(static function (PDO $tx) use ($demoDeck): void {
        $sessions = [
            [
                'token' => '00000000-0000-4000-8000-000000000001',
                'mode' => 'simplified',
                'title' => 'Demo Sprint — Quick Estimation',
                'description' => 'Sample simplified session for local development',
            ],
            [
                'token' => '00000000-0000-4000-8000-000000000002',
                'mode' => 'complete',
                'title' => 'Demo Sprint 24 — Full Backlog',
                'description' => 'Sample multi-round complete session',
            ],
        ];

        $insertSession = $tx->prepare(
            'INSERT INTO sessions (session_token, mode, title, description, deck_type, deck_config_json)
             VALUES (:token, :mode, :title, :description, :deck_type, :deck_config_json)
             ON DUPLICATE KEY UPDATE title = VALUES(title)',
        );
        $selectSession = $tx->prepare('SELECT id FROM sessions WHERE session_token = :token');
        $insertRound = $tx->prepare(
            'INSERT INTO rounds (session_id, position, title, description, status)
             VALUES (:session_id, :position, :title, :description, :status)
             ON DUPLICATE KEY UPDATE title = VALUES(title)',
        );
        $selectRound = $tx->prepare('SELECT id FROM rounds WHERE session_id = :session_id AND position = 1');
        $updateActive = $tx->prepare('UPDATE sessions SET active_round_id = :round_id WHERE id = :id AND active_round_id IS NULL');

        foreach ($sessions as $s) {
            $insertSession->execute([
                'token' => $s['token'],
                'mode' => $s['mode'],
                'title' => $s['title'],
                'description' => $s['description'],
                'deck_type' => 'modified_fibonacci',
                'deck_config_json' => $demoDeck,
            ]);
            $selectSession->execute(['token' => $s['token']]);
            $sessionId = (int) $selectSession->fetchColumn();

            $insertRound->execute([
                'session_id' => $sessionId,
                'position' => 1,
                'title' => $s['mode'] === 'complete' ? 'US-101 User Onboarding' : 'Current Round',
                'description' => 'Demo story for estimation',
                'status' => 'voting',
            ]);
            if ($s['mode'] === 'complete') {
                $insertRound->execute([
                    'session_id' => $sessionId,
                    'position' => 2,
                    'title' => 'US-102 CSV Export',
                    'description' => 'Export results safely',
                    'status' => 'voting',
                ]);
            }

            $selectRound->execute(['session_id' => $sessionId]);
            $roundId = (int) $selectRound->fetchColumn();
            $updateActive->execute(['round_id' => $roundId, 'id' => $sessionId]);
        }
    });

    echo "Demo seed completed idempotently.\n";
    exit(0);
} catch (\Throwable $e) {
    fwrite(STDERR, 'Seed error: ' . $e->getMessage() . "\n");
    exit(1);
}
