<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * WHAT an effect in progress modifies — the values fiche 3.1 derives, each by its rule.
 *
 * <a id="ce-qui-est-modifie"></a>
 * - `power` — the power is raised or reduced by a signed amount (2.6.3: `power_increase`, `power_decrease`);
 * - `cost` — the cost is raised or reduced by a signed amount (2.7.6: `cost_increase`, `cost_decrease`);
 * - `base_power` — the BASE power is set to a value (4.9.2: « de base » is the number as printed); several such
 *   effects on one card: the highest value applies (4.9.2.1);
 * - `base_cost` — the same for the cost (4.9.2.2);
 * - `keyword` — an effect keyword is GRANTED (10.1, « gains [Rush] »): read by `Effect/CurrentKeywords` as a keyword
 *   the card carries (fiche 3.3); the keyword is the modification's, there is no amount;
 * - `negate` — the effects of one window of a PLAYER are invalidated (8.2.1.1, « Your opponent's [On Play] effects are
 *   negated until … »): the window is the modification's name, the player the effect's (`ActiveEffect::$player`);
 *   read by `Resolve/Interference::negated()` (fiche 3.6.5);
 * - `cannot` — the cards it applies to cannot perform a verb (1.3.3, « … cannot attack during this turn »): the verb
 *   is the modification's name; read by `Battle/AttackRights` for `attack` (fiche 3.6.5);
 * - `deferred` — an instruction of a resolved effect is retained for a later window of this turn (6.6.1.1, « Then, at
 *   the end of this turn, … », `Resolve/DeferredInstructions`): the window is the modification's name, the
 *   instruction its source, the player the effect's (`ActiveEffect::$player`) — no value of a card is modified, the
 *   one form an effect in progress lends to an obligation that outlives its card (fiche 3.6.15).
 *
 * - `can` — the card it applies to MAY also perform a verb the rules would refuse it (« This Character can also
 *   attack active Characters »): the verb is the modification's name, read by `Battle/AttackRights` for `attack`. Only
 *   a permanent of the text produces it (`Effect/PermanentReading#peut-aussi-attaquer`), recomputed at each read and
 *   never stored (ADR 0341).
 *
 * <a id="ce-qui-n-est-pas-ici"></a>
 * **Not here**: a Counter value given (`counter_value`, 2.10.3) is fiche 3.5 — the power a Counter adds for a battle
 * IS a `power` effect lasting `this_battle`. « Passez la puissance à 0 » (`set_value`, 4.12.1) reduces the power « au
 * nombre … stipulé au moment de l'activation », and does nothing to a power already negative (4.12.2): read literally,
 * it RESOLVES into a `power` reduction whose amount is fixed at activation (current power minus the value, never below
 * zero), which the executor (fiche 3.2) computes — no case of its own.
 */
#[Draft]
enum ModifiedValue: string implements CitesRule
{
    case Power = 'power';
    case Cost = 'cost';
    case BasePower = 'base_power';
    case BaseCost = 'base_cost';
    case Keyword = 'keyword';
    case Negate = 'negate';
    case Cannot = 'cannot';
    case Deferred = 'deferred';
    case Can = 'can';

    public function rule(): string
    {
        return match ($this) {
            self::Power => '2.6.3',
            self::Cost => '2.7.6',
            self::BasePower => '4.9.2.1',
            self::BaseCost => '4.9.2.2',
            self::Keyword => '10.1',
            self::Negate => '8.2.1.1',
            self::Cannot => '1.3.3',
            self::Deferred => '6.6.1.1',
            self::Can => '7.1.1.2',
        };
    }
}
