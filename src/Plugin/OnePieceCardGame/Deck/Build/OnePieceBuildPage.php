<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build;

use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;

/**
 * One page of the deck builder's catalogue — one-piece E2/3.3. `toArray()` is the shape the builder's API (E2/4.2)
 * serves as is; its keys are stable.
 *
 * `total` counts the entries SHOWN under every criterion; `hidden` what the implicit rules keep out
 * ({@see OnePieceBuildHidden}). `leaderColors` is `null` without a Leader, the colours the screen leaves enabled
 * otherwise (specification §3). `criteria` is the canonical query of the state, `discarded` what it set aside.
 */
final readonly class OnePieceBuildPage
{
    /**
     * @param list<OnePieceBuildEntry> $entries
     * @param list<OnePieceColor>|null $leaderColours
     */
    public function __construct(
        public array $entries,
        public int $total,
        public int $page,
        public int $perPage,
        public OnePieceBuildHidden $hidden,
        public ?array $leaderColours,
        public OnePieceBuildCriteria $criteria,
    ) {
    }

    public function pages(): int
    {
        return max(1, (int) ceil($this->total / $this->perPage));
    }

    /**
     * @return array{
     *     entries: list<array<string, mixed>>, total: int, page: int, perPage: int, pages: int,
     *     hidden: array<string, mixed>, leaderColors: list<string>|null,
     *     criteria: array<string, int|string|list<int|string>>, discarded: array<string, list<string>>
     * }
     */
    public function toArray(): array
    {
        return [
            'entries' => array_map(static fn (OnePieceBuildEntry $e): array => $e->toArray(), $this->entries),
            'total' => $this->total,
            'page' => $this->page,
            'perPage' => $this->perPage,
            'pages' => $this->pages(),
            'hidden' => $this->hidden->toArray(),
            'leaderColors' => $this->leaderColours === null
                ? null
                : array_map(static fn (OnePieceColor $c): string => $c->value, $this->leaderColours),
            'criteria' => $this->criteria->toQuery(),
            'discarded' => $this->criteria->discarded(),
        ];
    }
}
