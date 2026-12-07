<?php

declare(strict_types=1);

namespace SprintDeck\Integrations\Realtime;

use Psr\Log\LoggerInterface;
use SprintDeck\Config\AppConfig;
use Throwable;

final class CentrifugoPublisher implements RealtimePublisherInterface
{
    /**
     * @var null|callable(string, string, array<string, string>, float): array{status: int, body: string}
     */
    private $httpSender;

    /**
     * @param null|callable(string, string, array<string, string>, float): array{status: int, body: string} $httpSender
     */
    public function __construct(
        private readonly AppConfig $config,
        private readonly LoggerInterface $logger,
        ?callable $httpSender = null,
    ) {
        $this->httpSender = $httpSender;
    }

    public function channelForSession(string $sessionToken): string
    {
        return sprintf(
            '%s:room_%s',
            $this->config->realtimeChannelNamespace,
            hash('sha256', strtolower(trim($sessionToken))),
        );
    }

    public function publishRoomChanged(string $sessionToken, string $reason): void
    {
        if (!$this->config->isRealtimeEnabled()) {
            return;
        }

        $channel = $this->channelForSession($sessionToken);
        $url = rtrim($this->config->realtimeApiUrl, '/') . '/publish';

        try {
            $payload = json_encode([
                'channel' => $channel,
                'data' => [
                    'type' => 'state_changed',
                    'reason' => $reason,
                    'ts' => gmdate('Y-m-d\TH:i:s\Z'),
                ],
            ], JSON_THROW_ON_ERROR);

            $headers = [
                'Content-Type' => 'application/json',
                'X-API-Key' => $this->config->realtimeApiKey,
            ];

            $result = $this->httpSender !== null
                ? ($this->httpSender)($url, $payload, $headers, $this->config->realtimeTimeoutSeconds)
                : $this->sendHttpPost($url, $payload, $headers, $this->config->realtimeTimeoutSeconds);

            if ($result['status'] < 200 || $result['status'] >= 300) {
                $this->logger->warning('Centrifugo publish returned non-2xx status.', [
                    'status' => $result['status'],
                    'reason' => $reason,
                    'channelPrefix' => substr($channel, 0, 24),
                ]);
            }
        } catch (Throwable $e) {
            $this->logger->warning('Centrifugo publish failed (falling back to client polling).', [
                'reason' => $reason,
                'channelPrefix' => substr($channel, 0, 24),
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @param array<string, string> $headers
     * @return array{status: int, body: string}
     */
    private function sendHttpPost(string $url, string $body, array $headers, float $timeoutSeconds): array
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            if ($ch === false) {
                return ['status' => 0, 'body' => ''];
            }

            $headerLines = [];
            foreach ($headers as $k => $v) {
                $headerLines[] = $k . ': ' . $v;
            }

            $timeoutMs = max(200, (int) round($timeoutSeconds * 1000));
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_HTTPHEADER => $headerLines,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT_MS => min($timeoutMs, 1000),
                CURLOPT_TIMEOUT_MS => $timeoutMs,
            ]);

            $response = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            return [
                'status' => $status,
                'body' => is_string($response) ? $response : '',
            ];
        }

        $headerBlock = '';
        foreach ($headers as $k => $v) {
            $headerBlock .= $k . ': ' . $v . "\r\n";
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => $headerBlock,
                'content' => $body,
                'timeout' => $timeoutSeconds,
                'ignore_errors' => true,
            ],
        ]);

        $response = @file_get_contents($url, false, $context);
        $status = 0;
        foreach ($http_response_header as $line) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $matches) === 1) {
                $status = (int) $matches[1];
                break;
            }
        }

        return [
            'status' => $status,
            'body' => is_string($response) ? $response : '',
        ];
    }
}
