<?php

declare(strict_types=1);

namespace SprintDeck\Modules\Stats;

use SprintDeck\Modules\Deck\DeckConfig;

/**
 * Pure calculator for Planning Poker reveal statistics and discreet advice (BR-005, BR-006).
 */
final class RoundStatisticsCalculator
{
    /**
     * @param list<string> $votes
     * @return array{
     *   totalVotes: int,
     *   numericVotesCount: int,
     *   average: float|null,
     *   nearestDeckValue: string|null,
     *   mode: list<string>,
     *   distribution: array<string, int>,
     *   spreadSteps: int,
     *   adviceCode: string
     * }
     */
    public static function calculate(DeckConfig $deck, array $votes): array
    {
        $totalVotes = count($votes);
        /** @var array<string, int> $distribution */
        $distribution = [];
        foreach ($votes as $v) {
            $distribution[$v] = ($distribution[$v] ?? 0) + 1;
        }

        $scaleCards = $deck->scaleCards();
        $hasQuestion = isset($distribution['?']);
        $hasCoffee = isset($distribution['coffee']);

        $scaleVotes = [];
        $scaleIndices = [];
        foreach ($votes as $v) {
            if ($v === '?' || $v === 'coffee') {
                continue;
            }
            $idx = array_search($v, $scaleCards, true);
            if ($idx !== false) {
                $scaleVotes[] = $v;
                $scaleIndices[] = (int) $idx;
            }
        }

        $mode = self::computeMode($distribution, $scaleVotes);
        $spreadSteps = count($scaleIndices) >= 2
            ? max($scaleIndices) - min($scaleIndices)
            : 0;

        $average = null;
        $nearest = null;
        $numericVotesCount = 0;

        if ($deck->isNumericDeck() && $scaleVotes !== []) {
            $numericValues = array_map(static fn (string $v): float => (float) $v, $scaleVotes);
            $numericVotesCount = count($numericValues);
            $rawAvg = array_sum($numericValues) / $numericVotesCount;
            $average = round($rawAvg, 2);
            $nearest = self::findNearestDeckValue($scaleCards, $rawAvg);
        }

        $adviceCode = self::determineAdvice(
            totalVotes: $totalVotes,
            scaleVotesCount: count($scaleVotes),
            spreadSteps: $spreadSteps,
            hasQuestion: $hasQuestion,
            hasCoffee: $hasCoffee,
        );

        return [
            'totalVotes' => $totalVotes,
            'numericVotesCount' => $numericVotesCount,
            'average' => $average,
            'nearestDeckValue' => $nearest,
            'mode' => $mode,
            'distribution' => $distribution,
            'spreadSteps' => $spreadSteps,
            'adviceCode' => $adviceCode,
        ];
    }

    /**
     * Tie-breaking rule (BR-005 / ASM-003): if average is equidistant between two scale cards,
     * pick the higher card (conservative estimate).
     *
     * @param list<string> $scaleCards
     */
    private static function findNearestDeckValue(array $scaleCards, float $average): ?string
    {
        if ($scaleCards === []) {
            return null;
        }

        $bestCard = $scaleCards[0];
        $bestDiff = abs((float) $bestCard - $average);

        foreach ($scaleCards as $card) {
            $num = (float) $card;
            $diff = abs($num - $average);
            // `<=` with ascending scale ensures higher card wins exact ties (within float epsilon)
            if ($diff < $bestDiff - 1e-9 || (abs($diff - $bestDiff) <= 1e-9 && $num > (float) $bestCard)) {
                $bestCard = $card;
                $bestDiff = $diff;
            }
        }

        return $bestCard;
    }

    /**
     * @param array<string, int> $distribution
     * @param list<string> $scaleVotes
     * @return list<string>
     */
    private static function computeMode(array $distribution, array $scaleVotes): array
    {
        if ($distribution === []) {
            return [];
        }

        // Prefer mode among actual scale votes if any exist; otherwise use full distribution
        $counts = [];
        if ($scaleVotes !== []) {
            foreach ($scaleVotes as $v) {
                $counts[$v] = ($counts[$v] ?? 0) + 1;
            }
        } else {
            $counts = $distribution;
        }

        $maxCount = max($counts);
        $modes = [];
        foreach ($counts as $card => $cnt) {
            if ($cnt === $maxCount) {
                $modes[] = (string) $card;
            }
        }

        return $modes;
    }

    private static function determineAdvice(
        int $totalVotes,
        int $scaleVotesCount,
        int $spreadSteps,
        bool $hasQuestion,
        bool $hasCoffee,
    ): string {
        if ($totalVotes === 0) {
            return 'NO_VOTES';
        }
        if ($hasCoffee && $scaleVotesCount === 0) {
            return 'TAKE_A_BREAK';
        }
        if ($scaleVotesCount === 0 && $hasQuestion) {
            return 'CLARIFY_REQUIREMENTS';
        }
        if ($spreadSteps >= 2) {
            return 'DISCUSS_SPREAD_AND_REVOTE';
        }
        if ($hasCoffee) {
            return 'CONSIDER_SHORT_BREAK';
        }
        if ($hasQuestion) {
            return 'CLARIFY_UNCERTAINTY';
        }
        if ($spreadSteps === 0) {
            return 'UNANIMOUS_CONSENSUS';
        }

        return 'CLOSE_CONSENSUS';
    }
}
