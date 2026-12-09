<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State;

/**
 * 8.1: a turn has two phases, in this order — the Start Phase (8.6), then the Main Phase (8.8 → 8.15) —, and it
 * concludes with the automatic « End of Turn » check (8.1.1, 8.16 → 8.18).
 *
 * The End of Turn check is not a phase in the rules' words (8.1 counts two), but it is a moment the game stands in:
 * its steps — end of turn effects (8.16), the Lag lost (11.3.2), the card sold turned face down (ADR 0667), overtime
 * (8.17) — are taken one by one before the Rival's turn begins (8.18), and the screen shows it (`cp-anim-kit.html`,
 * B10 « END OF TURN »). So the state names it, `end` (contract 1.1). The pre-game setup (7.4) is not a phase: before
 * the first turn the state has no phase at all (`null`).
 */
enum Phase: string
{
    case Start = 'start';
    case Main = 'main';
    case End = 'end';

    public function rule(): string
    {
        return match ($this) {
            self::Start => '8.6',
            self::Main => '8.8',
            self::End => '8.1.1',
        };
    }
}
