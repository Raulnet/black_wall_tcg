<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State;

/**
 * The step an attack in progress has reached (9.4: « the game process of attacking begins immediately »), one per
 * moment the screen animates (`cp-anim-kit.html`, B6 and B8: « Attaque », « React », « Fight », « Steal »).
 *
 * - `declare` — the attack is declared (9.3) and the effects it triggers are pending (9.5, 9.6);
 * - `react` — the defending player's React Step (9.7 → 9.14);
 * - `fight` — the attacker and the defending Unit fight (9.15 → 9.17), only against a Unit;
 * - `steal` — the attacker steals from the defending Gig area (9.18 → 9.20), only against the Gig area.
 *
 * An attack that ends (9.21 → 9.24) is no attack any more: the state then carries none.
 */
enum AttackStep: string
{
    case Declare = 'declare';
    case React = 'react';
    case Fight = 'fight';
    case Steal = 'steal';

    public function rule(): string
    {
        return match ($this) {
            self::Declare => '9.3',
            self::React => '9.7',
            self::Fight => '9.16',
            self::Steal => '9.20',
        };
    }
}
