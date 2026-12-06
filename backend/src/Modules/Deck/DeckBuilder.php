<?php

declare(strict_types=1);

namespace SprintDeck\Modules\Deck;

use SprintDeck\Common\Exception\AppException;

/**
 * Builds and validates the 5 Planning Poker voting decks (BR-004).
 */
final class DeckBuilder
{
    /** @var array<string, list<string>> */
    public const array PRESETS = [
        'modified_fibonacci' => ['0', '0.5', '1', '2', '3', '5', '8', '13', '20', '40', '100'],
        'fibonacci' => ['0', '1', '2', '3', '5', '8', '13', '21', '34', '55', '89'],
        'powers_of_two' => ['0', '1', '2', '4', '8', '16', '32', '64'],
        'sequential' => ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '10'],
        'tshirt' => ['XS', 'S', 'M', 'L', 'XL', 'XXL'],
    ];

    public static function build(
        string $type,
        bool $allowZero = true,
        ?string $maxValue = null,
        bool $allowQuestion = true,
        bool $allowCoffee = true,
    ): DeckConfig {
        if (!isset(self::PRESETS[$type])) {
            throw new AppException(422, 'VALIDATION_ERROR', 'Validation failed.', [
                ['field' => 'deck.type', 'reason' => 'Unsupported voting deck type.'],
            ]);
        }

        $base = self::PRESETS[$type];
        $effectiveMax = ($maxValue !== null && trim($maxValue) !== '') ? trim($maxValue) : $base[count($base) - 1];

        $maxIndex = array_search($effectiveMax, $base, true);
        if ($maxIndex === false) {
            throw new AppException(422, 'VALIDATION_ERROR', 'Validation failed.', [
                ['field' => 'deck.maxValue', 'reason' => 'Selected maxValue does not belong to the chosen deck.'],
            ]);
        }

        $cards = [];
        for ($i = 0; $i <= (int) $maxIndex; $i++) {
            $card = $base[$i];
            if ($type !== 'tshirt' && !$allowZero && $card === '0') {
                continue;
            }
            $cards[] = $card;
        }

        if (count($cards) < 2) {
            throw new AppException(422, 'VALIDATION_ERROR', 'Validation failed.', [
                ['field' => 'deck', 'reason' => 'Deck must contain at least 2 scale cards.'],
            ]);
        }

        if ($allowQuestion) {
            $cards[] = '?';
        }
        if ($allowCoffee) {
            $cards[] = 'coffee';
        }

        return new DeckConfig(
            type: $type,
            allowZero: $type === 'tshirt' ? false : $allowZero,
            maxValue: $effectiveMax,
            allowQuestion: $allowQuestion,
            allowCoffee: $allowCoffee,
            cards: $cards,
        );
    }
}
