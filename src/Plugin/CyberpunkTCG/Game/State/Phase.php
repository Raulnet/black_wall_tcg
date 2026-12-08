<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State;

/**
 * 8.1: a turn has two phases, in this order — the Start Phase (8.6), then the Main Phase (8.8 → 8.15).
 *
 * The End of Turn check (8.9, 8.16 → 8.18) is not a phase in the rules: it is what passing the turn starts. The
 * pre-game setup (7.4) is not a phase either — before the first turn the state has no phase at all (`null`).
 */
enum Phase: string
{
    case Start = 'start';
    case Main = 'main';

    public function rule(): string
    {
        return match ($this) {
            self::Start => '8.6',
            self::Main => '8.8',
        };
    }
}
