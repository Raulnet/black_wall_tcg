<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\Keyword;

/**
 * What {@see OnePieceKeywordDiscovery} measured on a corpus (one-piece E1/4.3): every undeclared bracketed form and
 * its class, the cards printing each dictionary keyword (every id, zero included: a keyword no card prints is a
 * measure too), and the same per Set.
 */
final readonly class KeywordDiscoveryReport
{
    /**
     * @param list<UndeclaredBracket>                                                  $brackets  most cards first
     * @param array<string, int>                                                       $keywords  id => cards
     * @param array<string, array{code: string, cards: int, withKeyword: int, keywords: int}> $sets seriesId => counts
     */
    public function __construct(
        public int $cards,
        public ?string $retrievedOn,
        public array $brackets,
        public array $keywords,
        public array $sets,
    ) {
    }

    /**
     * @return list<UndeclaredBracket>
     */
    public function of(BracketClass $class): array
    {
        return array_values(array_filter(
            $this->brackets,
            static fn (UndeclaredBracket $b): bool => $b->class === $class,
        ));
    }

    /**
     * Class value => number of distinct forms, every class present.
     *
     * @return array<string, int>
     */
    public function countsByClass(): array
    {
        $counts = [];
        foreach (BracketClass::cases() as $class) {
            $counts[$class->value] = \count($this->of($class));
        }

        return $counts;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'cards' => $this->cards,
            'retrievedOn' => $this->retrievedOn,
            'counts' => $this->countsByClass() + ['total' => \count($this->brackets)],
            'brackets' => array_map(static fn (UndeclaredBracket $b): array => $b->toArray(), $this->brackets),
            'keywords' => $this->keywords,
            'sets' => $this->sets,
        ];
    }
}
