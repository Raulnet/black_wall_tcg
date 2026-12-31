<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook\Trial;

/**
 * What a hand is said to be worth over a redraw, and what it was, in points (cyberpunk E18/3.3,
 * `document/playbook/README.md#confronter-valeur`).
 */
final readonly class HandValue
{
    public function __construct(
        public int $pieces,
        public bool $repeats,
        public int $games,
        public int|float $predicted,
        public int|float $measured,
    ) {
    }
}
