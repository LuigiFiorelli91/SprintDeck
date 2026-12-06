<?php

declare(strict_types=1);

namespace SprintDeck\Modules\Deck;

final readonly class DeckConfig
{
    /**
     * @param list<string> $cards
     */
    public function __construct(
        public string $type,
        public bool $allowZero,
        public string $maxValue,
        public bool $allowQuestion,
        public bool $allowCoffee,
        public array $cards,
    ) {
    }

    /**
     * @return array{type: string, allowZero: bool, maxValue: string, allowQuestion: bool, allowCoffee: bool, cards: list<string>}
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'allowZero' => $this->allowZero,
            'maxValue' => $this->maxValue,
            'allowQuestion' => $this->allowQuestion,
            'allowCoffee' => $this->allowCoffee,
            'cards' => $this->cards,
        ];
    }

    /**
     * @param array<mixed, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $type = is_string($data['type'] ?? null) ? $data['type'] : 'modified_fibonacci';
        $allowZero = (bool) ($data['allowZero'] ?? true);
        $maxValue = is_string($data['maxValue'] ?? null) ? $data['maxValue'] : '';
        $allowQuestion = (bool) ($data['allowQuestion'] ?? true);
        $allowCoffee = (bool) ($data['allowCoffee'] ?? true);
        $rawCards = is_array($data['cards'] ?? null) ? $data['cards'] : [];
        $cards = [];
        foreach ($rawCards as $card) {
            if (is_string($card) && $card !== '') {
                $cards[] = $card;
            }
        }

        return new self($type, $allowZero, $maxValue, $allowQuestion, $allowCoffee, $cards);
    }

    public function isNumericDeck(): bool
    {
        return $this->type !== 'tshirt';
    }

    public function hasCard(string $value): bool
    {
        return in_array($value, $this->cards, true);
    }

    /**
     * Returns only the ordered scale cards (excluding '?' and 'coffee').
     *
     * @return list<string>
     */
    public function scaleCards(): array
    {
        return array_values(array_filter(
            $this->cards,
            static fn (string $c): bool => $c !== '?' && $c !== 'coffee',
        ));
    }
}
