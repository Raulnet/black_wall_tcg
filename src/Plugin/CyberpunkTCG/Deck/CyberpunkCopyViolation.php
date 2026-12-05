<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck;

/**
 * One breach of a copy rule — cyberpunk E4/2.3, found by {@see CyberpunkCopyLimit}.
 *
 * - rule `7.3.3`: `$key` is a card's `Name: Subtitle`, `$count` its copies in the counted sections, `$limit` 3;
 * - rule `7.3.1`: `$key` is a NAME two Legends share (3.9.4: the subtitle is not part of it), `$count` the Legend
 *   copies carrying it, `$limit` 1.
 *
 * `$cards` lists the displayed names involved, in the order they were first met.
 */
final readonly class CyberpunkCopyViolation
{
    /**
     * @param list<string> $cards
     */
    public function __construct(
        public string $rule,
        public string $key,
        public int $count,
        public int $limit,
        public array $cards,
    ) {
    }

    public function message(): string
    {
        $what = CyberpunkCopyLimit::RULE_COPIES === $this->rule
            ? sprintf('%d copies of « %s »', $this->count, $this->key)
            : sprintf('%d Legends named « %s » (%s)', $this->count, $this->key, implode(', ', $this->cards));

        return sprintf('%s, at most %d (rule %s)', $what, $this->limit, $this->rule);
    }
}
