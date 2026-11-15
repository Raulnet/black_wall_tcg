<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use App\Plugin\OnePieceCardGame\Query\OnePieceLabels;

/**
 * One entry of the deck builder's catalogue: a CARD NUMBER, read on its base printing — one-piece E2/3.3, ADR 0196
 * hypotheses 2 and 3. `printings` counts every row of the number (the base included); `limit` is the number's copy
 * limit served by the server (`OnePieceCopyLimit`, E2/2.2): four, or `null` when the tracked list lifts 5.1.2.3.
 *
 * The labels are the browser's French words ({@see OnePieceLabels}); the keyword's printed form is the dictionary's,
 * in the card's language (5.1.4).
 */
final readonly class OnePieceBuildEntry
{
    /**
     * @param list<OnePieceColor>                              $colors
     * @param list<array{id: string, printed: string}>         $keywords
     */
    public function __construct(
        public string $number,
        public string $name,
        public OnePieceCardCategory $category,
        public array $colors,
        public ?int $cost,
        public ?int $power,
        public ?int $counter,
        public ?int $life,
        public array $keywords,
        public ?string $image,
        public int $printings,
        public ?int $limit,
    ) {
    }

    /**
     * @return array{
     *     number: string, name: string, category: string, categoryLabel: string,
     *     colors: list<array{value: string, label: string}>, cost: ?int, power: ?int, counter: ?int, life: ?int,
     *     keywords: list<array{id: string, printed: string}>, image: ?string, printings: int, limit: ?int
     * }
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'name' => $this->name,
            'category' => $this->category->value,
            'categoryLabel' => OnePieceLabels::category($this->category),
            'colors' => array_map(
                static fn (OnePieceColor $c): array => ['value' => $c->value, 'label' => OnePieceLabels::color($c)],
                $this->colors,
            ),
            'cost' => $this->cost,
            'power' => $this->power,
            'counter' => $this->counter,
            'life' => $this->life,
            'keywords' => $this->keywords,
            'image' => $this->image,
            'printings' => $this->printings,
            'limit' => $this->limit,
        ];
    }
}
