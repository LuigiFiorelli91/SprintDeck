<?php

declare(strict_types=1);

namespace SprintDeck\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SprintDeck\Common\Exception\AppException;
use SprintDeck\Modules\Deck\DeckBuilder;

final class DeckBuilderTest extends TestCase
{
    public function testBuildsDefaultModifiedFibonacciDeck(): void
    {
        $deck = DeckBuilder::build('modified_fibonacci');

        self::assertSame('modified_fibonacci', $deck->type);
        self::assertTrue($deck->allowZero);
        self::assertSame('100', $deck->maxValue);
        self::assertContains('0', $deck->cards);
        self::assertContains('0.5', $deck->cards);
        self::assertContains('100', $deck->cards);
        self::assertContains('?', $deck->cards);
        self::assertContains('coffee', $deck->cards);
    }

    public function testRespectsAllowZeroMaxValueAndSpecialToggles(): void
    {
        $deck = DeckBuilder::build('powers_of_two', allowZero: false, maxValue: '16', allowQuestion: false, allowCoffee: false);

        self::assertSame(['1', '2', '4', '8', '16'], $deck->cards);
        self::assertFalse($deck->hasCard('0'));
        self::assertFalse($deck->hasCard('32'));
        self::assertFalse($deck->hasCard('?'));
        self::assertFalse($deck->hasCard('coffee'));
    }

    public function testBuildsTshirtDeckAsNonNumeric(): void
    {
        $deck = DeckBuilder::build('tshirt', allowZero: true, maxValue: 'XL', allowQuestion: true, allowCoffee: false);

        self::assertFalse($deck->isNumericDeck());
        self::assertFalse($deck->allowZero);
        self::assertSame(['XS', 'S', 'M', 'L', 'XL', '?'], $deck->cards);
    }

    public function testRejectsInvalidMaxValueForDeck(): void
    {
        $this->expectException(AppException::class);
        DeckBuilder::build('fibonacci', true, '999');
    }
}
