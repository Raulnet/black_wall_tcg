<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Build;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckRamLimits;
use App\Plugin\CyberpunkTCG\Query\CyberpunkCardFilter;

/**
 * One page of the deck builder's catalogue — cyberpunk E4/3.3. `toArray()` is the shape the builder's API (E4/4.2)
 * serves as is; its keys are stable.
 *
 * `total` counts CARDS (one per card, ADR 0563) under every criterion; `ramLimits` are the limits the entries were
 * judged against, colour by colour, with their rule (3.20.5.1); `criteria` is the canonical query of the filter and
 * `discarded` what its reader set aside.
 */
final readonly class CyberpunkBuildPage
{
    /** @param list<CyberpunkBuildEntry> $entries */
    public function __construct(
        public array $entries,
        public int $total,
        public int $page,
        public int $perPage,
        public CyberpunkDeckRamLimits $limits,
        public CyberpunkCardFilter $filter,
    ) {
    }

    public function pages(): int
    {
        return max(1, (int) ceil($this->total / $this->perPage));
    }

    /**
     * @return array{
     *     entries: list<array<string, mixed>>, total: int, page: int, perPage: int, pages: int,
     *     ramLimits: array{rule: string, limits: array<string, int>},
     *     criteria: array<string, int|string|list<int|string>>, discarded: array<string, list<string>>
     * }
     */
    public function toArray(): array
    {
        return [
            'entries' => array_map(static fn (CyberpunkBuildEntry $entry): array => $entry->toArray(), $this->entries),
            'total' => $this->total,
            'page' => $this->page,
            'perPage' => $this->perPage,
            'pages' => $this->pages(),
            'ramLimits' => ['rule' => $this->limits->rule, 'limits' => $this->limits->toArray()],
            'criteria' => $this->filter->toQuery(),
            'discarded' => $this->filter->discarded(),
        ];
    }
}
