<?php

declare(strict_types=1);

namespace App\Core\Card\Legality;

use App\Core\Card\Entity\Card;

/**
 * The three answers of one format's list, carried together — ADR 0185.
 *
 * `$banned` is exactly the `BannedCards` that `CardLegalityResolver::forGame()` returns for the
 * same question: the banned half of a list does not change shape because the list gained two
 * other notions, so every caller that reads bans reads the same object it always did.
 *
 * Beside it, the two answers a published list adds: the cards **restricted** to a number of
 * copies, and the **pairs** of cards that may not share a deck. Both are empty when the answer
 * comes from the `Card::$banned` flag — the flag names no format and has never said anything
 * but "banned" — and `$banned->format` stays `null` then, the same avowal as before.
 */
final readonly class FormatLegality
{
    /**
     * @param array<int, int>             $restricted copies allowed, keyed by card id
     * @param list<array{0: int, 1: int}> $pairs      forbidden pairs, each as (smaller id, larger id)
     */
    public function __construct(
        public BannedCards $banned,
        private array $restricted = [],
        private array $pairs = [],
    ) {
    }

    /** The number of copies a restricted card is legal in; `null` when this list does not restrict it. */
    public function copiesAllowed(Card $card): ?int
    {
        $id = $card->getId();

        return $id === null ? null : ($this->restricted[$id] ?? null);
    }

    /** Whether the two cards may not share a deck — in either order, since a pair is unordered. */
    public function isForbiddenPair(Card $one, Card $two): bool
    {
        $first = $one->getId();
        $second = $two->getId();
        if ($first === null || $second === null || $first === $second) {
            return false;
        }

        return \in_array([min($first, $second), max($first, $second)], $this->pairs, true);
    }

    /**
     * @return array<int, int> copies allowed, keyed by card id
     */
    public function restricted(): array
    {
        return $this->restricted;
    }

    /**
     * @return list<array{0: int, 1: int}>
     */
    public function pairs(): array
    {
        return $this->pairs;
    }
}
