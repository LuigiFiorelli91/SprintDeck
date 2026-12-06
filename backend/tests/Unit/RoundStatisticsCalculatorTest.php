<?php

declare(strict_types=1);

namespace SprintDeck\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SprintDeck\Modules\Deck\DeckBuilder;
use SprintDeck\Modules\Stats\RoundStatisticsCalculator;

final class RoundStatisticsCalculatorTest extends TestCase
{
    public function testExcludesSpecialCardsFromAverageAndDetectsSpread(): void
    {
        $deck = DeckBuilder::build('modified_fibonacci');
        $stats = RoundStatisticsCalculator::calculate($deck, ['3', '5', '5', '8', '?', 'coffee']);

        self::assertSame(6, $stats['totalVotes']);
        self::assertSame(4, $stats['numericVotesCount']);
        self::assertSame(5.25, $stats['average']);
        self::assertSame('5', $stats['nearestDeckValue']);
        self::assertSame(['5'], $stats['mode']);
        self::assertSame(2, $stats['spreadSteps']);
        self::assertSame('DISCUSS_SPREAD_AND_REVOTE', $stats['adviceCode']);
        self::assertSame(1, $stats['distribution']['?']);
        self::assertSame(1, $stats['distribution']['coffee']);
    }

    public function testTieBreakingSelectsHigherConservativeCard(): void
    {
        $deck = DeckBuilder::build('sequential', allowZero: false, maxValue: '10');
        // Average of 2 and 3 is 2.5 -> equidistant between 2 and 3 -> must pick "3"
        $stats = RoundStatisticsCalculator::calculate($deck, ['2', '3']);

        self::assertSame(2.5, $stats['average']);
        self::assertSame('3', $stats['nearestDeckValue']);
        self::assertSame(1, $stats['spreadSteps']);
        self::assertSame('CLOSE_CONSENSUS', $stats['adviceCode']);
    }

    public function testTshirtDeckComputesModeAndSpreadWithoutAverage(): void
    {
        $deck = DeckBuilder::build('tshirt');
        $stats = RoundStatisticsCalculator::calculate($deck, ['S', 'M', 'XL', 'M']);

        self::assertNull($stats['average']);
        self::assertNull($stats['nearestDeckValue']);
        self::assertSame(['M'], $stats['mode']);
        self::assertSame(3, $stats['spreadSteps']);
        self::assertSame('DISCUSS_SPREAD_AND_REVOTE', $stats['adviceCode']);
    }

    public function testUnanimousConsensusReturnsPositiveAdvice(): void
    {
        $deck = DeckBuilder::build('modified_fibonacci');
        $stats = RoundStatisticsCalculator::calculate($deck, ['5', '5', '5']);

        self::assertSame(5.0, $stats['average']);
        self::assertSame('5', $stats['nearestDeckValue']);
        self::assertSame(0, $stats['spreadSteps']);
        self::assertSame('UNANIMOUS_CONSENSUS', $stats['adviceCode']);
    }
}
