<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Journal;

/**
 * ONE line of the light journal before it is translated (one-piece E5/4.7): the rank that wrote it, the turn it
 * happened in, the seat it names (null when it names none), its key and the values of its holes.
 *
 * `key` is a [`JournalKey`](JournalKey.php) when the kind of line has a template, else the kind of the fact itself
 * (`play_card`, `declare_attack`…) — an admission: the line is served with `text: null` until the task of that action
 * gives its template.
 */
final readonly class JournalEntry
{
    /** @param array<string, int|string> $params */
    public function __construct(
        public int $sequence,
        public int $turn,
        public ?int $seat,
        public string $key,
        public array $params,
    ) {
    }

    /** @param array<string, int|string> $params */
    public static function of(int $sequence, int $turn, ?int $seat, JournalKey $key, array $params): self
    {
        return new self($sequence, $turn, $seat, $key->value, $params);
    }

    public function template(): ?JournalKey
    {
        return JournalKey::tryFrom($this->key);
    }
}
