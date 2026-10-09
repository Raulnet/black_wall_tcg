<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

/**
 * **829 — un mot-clef à COÛT ALTERNATIF accordé** (479.3, task-198, schéma 1.87,
 * [ADR 0124](../../../../../docs/adr/0124-schema-1-87-un-flow-accorde-au-trash.md)).
 *
 * ```
 * 829.1.b.   "You may play this from your trash for its flow cost. Then banish it."
 * 829.1.c.   Flow is formatted "Flow [Cost]".
 * 829.1.c.1. This is an alternative cost, replacing the base cost of the card, paid during finalization
 *            of playing the card.
 * 124.1.     Whenever a Game Object changes zones to or from a Non-Board Zone, all Temporary
 *            Modifications of all kinds cease to be tracked on it in all capacities.
 * ```
 *
 * <a id="la-septieme-famille"></a>
 * ## La SEPTIÈME famille, et la seule dont la cible n'est pas sur le Board
 *
 * `Kennen, Storm of Shuriken` (ven-113-166) — « *give a spell in your trash [Flow] equal to its cost this
 * turn* » — accorde à une carte du TRASH une permission de jeu ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayableCards}
 * `#troisieme-origine`) : la carte ne quitte pas le Trash, donc la 124.1 n'a rien à faire cesser tant
 * qu'elle y reste, et le Cleanup garde l'effet sur une carte de cette zone
 * ({@see \App\Plugin\Riftbound\Game\Cleanup\Cleanup} `#effets-tombes`). Le coût n'est pas porté par
 * l'effet : « *equal to its cost* » est le coût IMPRIMÉ de la carte (CardAst 2.173 `grantedCost`), relu
 * par l'offre au moment de jouer.
 *
 * **Aucune valeur** (`GrantableKeywords` `#un-x-ou-pas`) : la 829 ne somme rien, un second Flow est un
 * second coût au choix (829.1.c.3) et aucune carte n'en accorde deux.
 */
enum AlternateCostKeyword: string implements GrantableKeyword
{
    /** 829 — « *You may play this from your trash for its flow cost. Then banish it.* » */
    case Flow = 'flow';

    public function rule(): string
    {
        return match ($this) {
            self::Flow => '829',
        };
    }
}
