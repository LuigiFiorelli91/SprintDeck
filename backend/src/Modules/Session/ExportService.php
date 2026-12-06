<?php

declare(strict_types=1);

namespace SprintDeck\Modules\Session;

use SprintDeck\Common\Exception\AppException;
use SprintDeck\Common\Security\CsvSanitizer;
use SprintDeck\Modules\Stats\RoundStatisticsCalculator;

/**
 * Exports Complete Mode session results in CSV (BR-012 formula-safe) and JSON (FR-009).
 */
final readonly class ExportService
{
    public function __construct(
        private PlanningPokerRepositoryInterface $repo,
        private SessionService $sessionService,
    ) {
    }

    /**
     * @return array{contentType: string, filename: string, body: string}
     */
    public function export(string $sessionToken, string $userToken, string $format): array
    {
        $session = $this->sessionService->requireActiveSession($sessionToken);
        $this->sessionService->requireJoinedParticipant($session['id'], $userToken);

        if ($session['mode'] !== 'complete') {
            throw new AppException(409, 'MODE_NOT_COMPLETE', 'Export is only available for Complete mode sessions.');
        }

        if (!in_array($format, ['csv', 'json'], true)) {
            throw new AppException(422, 'VALIDATION_ERROR', 'Validation failed.', [
                ['field' => 'format', 'reason' => 'Format must be csv or json.'],
            ]);
        }

        $rounds = $this->repo->listRounds($session['id']);
        $participants = $this->repo->listParticipants($session['id']);
        $votesByRound = $this->repo->listVotesForSession($session['id']);

        $participantNames = [];
        foreach ($participants as $p) {
            $participantNames[$p['id']] = $p['displayName'];
        }

        $shortToken = substr($session['sessionToken'], 0, 8);

        if ($format === 'json') {
            return [
                'contentType' => 'application/json; charset=utf-8',
                'filename' => "sprintdeck-session-{$shortToken}.json",
                'body' => $this->buildJson($session, $rounds, $votesByRound, $participantNames),
            ];
        }

        return [
            'contentType' => 'text/csv; charset=utf-8',
            'filename' => "sprintdeck-session-{$shortToken}.csv",
            'body' => $this->buildCsv($session, $rounds, $votesByRound, $participantNames),
        ];
    }

    /**
     * @param array<string, mixed> $session
     * @param list<array<string, mixed>> $rounds
     * @param array<int, array<int, string>> $votesByRound
     * @param array<int, string> $participantNames
     */
    private function buildJson(array $session, array $rounds, array $votesByRound, array $participantNames): string
    {
        /** @var \SprintDeck\Modules\Deck\DeckConfig $deck */
        $deck = $session['deck'];
        $exportRounds = [];

        foreach ($rounds as $r) {
            $roundId = (int) $r['id'];
            $isOpen = $r['status'] === 'voting';
            $rawVotes = $isOpen ? [] : ($votesByRound[$roundId] ?? []);
            $namedVotes = [];
            foreach ($rawVotes as $pid => $val) {
                $namedVotes[] = [
                    'participant' => $participantNames[$pid] ?? ('#' . $pid),
                    'vote' => $val,
                ];
            }

            $stats = null;
            if (!$isOpen) {
                $stats = is_array($r['statsSnapshot'] ?? null)
                    ? $r['statsSnapshot']
                    : RoundStatisticsCalculator::calculate($deck, array_values($rawVotes));
            }

            $exportRounds[] = [
                'position' => (int) $r['position'],
                'title' => (string) $r['title'],
                'description' => $r['description'],
                'status' => (string) $r['status'],
                'acceptedVote' => $isOpen ? null : $r['acceptedVote'],
                'statistics' => $stats,
                'votes' => $namedVotes,
            ];
        }

        $payload = [
            'session' => [
                'sessionToken' => $session['sessionToken'],
                'title' => $session['title'],
                'description' => $session['description'],
                'mode' => $session['mode'],
                'deck' => $deck->toArray(),
                'createdAt' => $session['createdAt'],
            ],
            'rounds' => $exportRounds,
        ];

        return json_encode($payload, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    /**
     * @param array<string, mixed> $session
     * @param list<array<string, mixed>> $rounds
     * @param array<int, array<int, string>> $votesByRound
     * @param array<int, string> $participantNames
     */
    private function buildCsv(array $session, array $rounds, array $votesByRound, array $participantNames): string
    {
        /** @var \SprintDeck\Modules\Deck\DeckConfig $deck */
        $deck = $session['deck'];
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            throw new AppException(500, 'INTERNAL_ERROR', 'Failed to initialize CSV stream.');
        }

        // UTF-8 BOM for Excel compatibility
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, ['Position', 'Title', 'Description', 'Status', 'Accepted Vote', 'Average', 'Nearest Value', 'Mode', 'Votes'], ',', '"', '');

        foreach ($rounds as $r) {
            $roundId = (int) $r['id'];
            $isOpen = $r['status'] === 'voting';
            $rawVotes = $isOpen ? [] : ($votesByRound[$roundId] ?? []);
            $stats = !$isOpen
                ? (is_array($r['statsSnapshot'] ?? null)
                    ? $r['statsSnapshot']
                    : RoundStatisticsCalculator::calculate($deck, array_values($rawVotes)))
                : null;

            $votePairs = [];
            foreach ($rawVotes as $pid => $val) {
                $votePairs[] = ($participantNames[$pid] ?? ('#' . $pid)) . ': ' . $val;
            }

            $avg = is_array($stats) && $stats['average'] !== null ? (string) $stats['average'] : '';
            $nearest = is_array($stats) && is_string($stats['nearestDeckValue'] ?? null) ? $stats['nearestDeckValue'] : '';
            $modeArr = is_array($stats) && is_array($stats['mode'] ?? null) ? $stats['mode'] : [];
            $modeStr = implode(' / ', array_map(static fn (mixed $m): string => (string) $m, $modeArr));

            fputcsv($handle, [
                (string) $r['position'],
                CsvSanitizer::sanitizeCell((string) $r['title']),
                CsvSanitizer::sanitizeCell(is_string($r['description'] ?? null) ? $r['description'] : ''),
                (string) $r['status'],
                CsvSanitizer::sanitizeCell(!$isOpen && is_string($r['acceptedVote'] ?? null) ? $r['acceptedVote'] : ''),
                $avg,
                CsvSanitizer::sanitizeCell($nearest),
                CsvSanitizer::sanitizeCell($modeStr),
                CsvSanitizer::sanitizeCell(implode('; ', $votePairs)),
            ], ',', '"', '');
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return is_string($csv) ? $csv : '';
    }
}
