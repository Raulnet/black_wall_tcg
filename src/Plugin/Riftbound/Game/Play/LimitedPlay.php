<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **419.3 — ce qu'un pas de résolution qui JOUE une carte porte**, à côté de la cible qui dit
 * laquelle.
 *
 * ```
 * 419.3.   Game effects may result in cards being played as part of their resolution.
 * 419.3.a. This treats Play as a Limited Action.
 * 419.3.b. Treat all steps of Play as normal, except as noted by the game effect creating this
 *          Limited Play Effect.
 * 419.3.c. If there are no eligible cards to Play when instructed to Play in this manner, then
 *          nothing happens and resolution continues.
 * ```
 *
 * <a id="le-perimetre"></a>
 * ## Un PERMANENT seulement, et c'est une borne de STRUCTURE (⚖️ n°1 de la task-88)
 *
 * La 337.2 fait résoudre une Unit ou un Gear **dès sa finalisation** : jouer un permanent est donc
 * un seul pas, qui tient tout entier dans la boucle de résolution extérieure sans rendre la main à
 * personne. Un **sort**, lui, « *lingers on the Chain* » (359.3) et ouvre la fenêtre de la 359.3.c :
 * la résolution extérieure devrait rendre la parole à l'autre siège au milieu d'un pas, ce qu'un
 * {@see SuspendedResolution} — un enregistrement plat, un seul rang — ne porte pas. Un sort joué
 * par effet reste donc refusé sous `play:spell`, et ce qui le débloquerait est la **pile de
 * continuations** que `SuspendedResolution` nomme depuis la task-04.
 *
 * <a id="deux-questions-un-rang"></a>
 * ## Le pas pose jusqu'à DEUX questions, l'une après l'autre et jamais ensemble
 *
 * Un « *you may play …* » demande d'abord un oui/non (383.3.a.3, l'arrêt de la task-83), puis une
 * **case** quand la carte acceptée en offre plusieurs (355.2.a). Les deux vivent au **même rang**,
 * et c'est licite parce qu'elles sont **séquentielles** : le plateau ne porte jamais qu'une
 * suspension à la fois, la seconde remplaçant la première une fois celle-ci répondue. C'est
 * exactement ce que le refus `optional:…:suspends` empêchait — un pas dont la question serait
 * ouverte **en même temps** que celle de l'enveloppe.
 *
 * <a id="rien-nest-stocke"></a>
 * **Rien n'est stocké et aucun schéma ne monte** : la carte choisie est un choix de la 355.15 que
 * le `ChainItem` porte déjà, la case se relit du Board à chaque question ({@see PlayDestinations}),
 * et le prix se recalcule ({@see LimitedPlayCost} `#jamais-stocke`).
 */
final readonly class LimitedPlay
{
    /**
     * @param LimitedPlayCost $cost              419.3.b — ce que l'instruction change au prix
     * @param bool            $friendlyBattlefieldOnly 355.2.a — « *to a battlefield you control* » :
     *                                          la Base est retirée de l'offre. `false` veut dire
     *                                          « la carte ne dit pas où », donc toutes les Locations
     *                                          valides, jamais « à la Base »
     */
    public function __construct(
        public LimitedPlayCost $cost,
        public bool $friendlyBattlefieldOnly = false,
    ) {
    }
}
