<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **812.1.c — `[Legion]` hors d'une déclenchée** (task-144) : ce siège a-t-il Finalized une AUTRE
 * carte que la source, ce tour-ci ?
 *
 * ```
 * 812.1.b.1. Legion is functionally short for "If you have played another card this turn, this card
 *            gains [Text]."
 * 812.1.c.   As long as a card different than the one with the Legion ability has been Finalized
 *            by you on the same turn then the Dependent Ability is Active on the card with Legion.
 * ```
 *
 * <a id="un-predicat-trois-lecteurs"></a>
 * ## Un prédicat, et le registre qu'il lit est celui de l'oreille de la task-111
 *
 * La 111 a écrit la question pour une DÉCLENCHÉE (`TriggerListener` `#loreille-dune-legion`) ; un
 * modificateur de coût (`Noxus Hopeful`) et une passive la posent à l'instant du calcul, sur le
 * registre entier ({@see \App\Plugin\Riftbound\Game\Trigger\TurnLedger} `#la-812-1-c-hors-detection`).
 * Rien n'est stocké : la condition se relit à chaque calcul, comme toute Dependent Ability.
 *
 * **Le sujet est la source, et c'est elle qu'on exclut** (« *a card different* »). Pour une carte
 * en MAIN dont on chiffre le coût, l'exclusion ne retire rien — la carte n'est finalisée qu'après
 * l'étape 4 (329.3) — et c'est la règle elle-même qui rend la borne vraie par construction.
 */
final readonly class AnotherCardFinalizedThisTurn implements BoardPredicate
{
    public function rule(): string
    {
        return '812.1.c';
    }

    public function label(): string
    {
        return 'has_played_card_this_turn';
    }

    public function isSatisfiedBy(
        Boardgame $game,
        int $seatIndex,
        ?string $subject,
        EventFacts $facts = new EventFacts(),
    ): bool {
        return $game->turnLedger()->anotherCardFinalized($seatIndex, $subject);
    }
}
