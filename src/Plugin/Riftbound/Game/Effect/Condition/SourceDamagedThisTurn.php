<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;

/**
 * **418.1 — « *if I haven't been dealt damage this turn* »** (`Affectionate Poro`, task-194) : la SOURCE a-t-elle
 * reçu des dégâts ce tour ?
 *
 * ```
 * 418.1.     Spells, Units, Abilities, and other game effects may Deal Damage to units.
 * 418.1.e.1. Only Valid Damage is Dealt.
 * 438.4.     Damage dealt to a Unit that has that all of that damage Prevented is not considered to have been
 *            dealt to it at all.
 * ```
 *
 * <a id="au-registre"></a>
 * **Lu au REGISTRE DU TOUR, jamais sur `CardInstance::damage()`** : un soin (le Combat Cleanup, 468.1.a.1) efface
 * les dégâts marqués, pas le fait qu'ils l'ont été. Le cri `deal_damage` (`GameEvent::DamageDealt`) est posé par
 * les trois sites qui marquent — un Deal, un Split, le Combat — avec l'unité blessée en `sourceInstanceId`, et
 * seulement pour un dégât non nul après Prevent (418.1.e.1, 438.4). Rien n'est stocké : le registre existe déjà,
 * et il se vide au tour suivant. La forme jumelle de {@see SourceMovedThisTurn}.
 */
final readonly class SourceDamagedThisTurn implements BoardPredicate
{
    public function rule(): string
    {
        return '417.1';
    }

    public function label(): string
    {
        return 'dealt_damage_this_turn';
    }

    public function isSatisfiedBy(
        Boardgame $game,
        int $seatIndex,
        ?string $subject,
        EventFacts $facts = new EventFacts(),
    ): bool {
        if ($subject === null) {
            return false;
        }

        foreach ($game->turnLedger()->entries() as $entry) {
            if ($entry->event === GameEvent::DamageDealt && $entry->sourceInstanceId === $subject) {
                return true;
            }
        }

        return false;
    }
}
