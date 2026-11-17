<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Coverage;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * What the engine would do with ONE card, read without a game (fiche 4.2): its effects, the ones it would not execute
 * in full (`Remainder`, one per effect, the first gap found), and its state.
 */
#[Draft]
final readonly class CardCoverage
{
    /** @param list<Remainder> $remainders */
    public function __construct(
        public string $number,
        public int $effects,
        public array $remainders,
    ) {
    }

    public function executable(): int
    {
        return $this->effects - count($this->remainders);
    }

    public function state(): CardState
    {
        return CardState::of($this->effects, $this->executable());
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'state' => $this->state()->value,
            'effects' => $this->effects,
            'executable' => $this->executable(),
            'remainders' => array_map(static fn (Remainder $rest): array => $rest->toArray(), $this->remainders),
        ];
    }
}
