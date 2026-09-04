<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;

/**
 * **824.1.c — un accord continu et le SEUIL D'XP sous lequel il s'applique.**
 *
 * ```
 * 824.1.b.1. It is functionally short for "While you have [N] or more XP, this card gains '[Text]'."
 * 824.1.c.   As long as the controlling player has [N] XP, then the Dependent Ability will be Active.
 * ```
 *
 * <a id="pourquoi-une-enveloppe"></a>
 * ## Le pendant exact de `FriendlyGrant`, sur l'autre question
 *
 * `FriendlyGrant` enveloppe un `ContinuousGrant` d'un **QUI** (740.1.a, quels objets sont visés) ;
 * celui-ci l'enveloppe d'un **QUAND** (824.1.c, sous quelle condition il est actif). Les deux
 * laissent l'accord intact — ce que le résolveur applique une fois la question tranchée est
 * exactement un `ContinuousGrant`, avec sa couche, son opération et sa cohérence
 * (`ContinuousGrant` `#coherence`).
 *
 * <a id="pourquoi-pas-sur-la-carte"></a>
 * ## La condition est par ACCORD et non par carte, et c'est une mesure
 *
 * `EmpoweredAbility` n'a besoin de rien de tel : la 828.1.c se lit sur l'objet, le résolveur la
 * vérifie lui-même, et un `[Empowered] >` d'une carte a la même condition que tous les autres. Un
 * niveau porte un **N écrit sur la carte**, et une même carte en porte plusieurs — `Master Yi,
 * Tempered` a 6 et 11, `Master Yi, Unstoppable` 3/6/11/16. Poser la condition sur la carte
 * appliquerait les quatre au premier seuil franchi.
 *
 * <a id="derive-jamais-stocke"></a>
 * ## Rien n'est stocké — la relecture EST le mécanisme
 *
 * `ContinuousGrant` `#derive-jamais-stocke` vaut ici mot pour mot, et un cran plus fort : un
 * `ActiveEffect` n'a pas de champ condition, et l'XP peut **baisser** (730.2, une dépense) sans
 * qu'aucun chemin n'ait à retirer quoi que ce soit. La 824.1.c.1 (le changement de contrôleur) est
 * vraie pour la même raison — le résolveur lit le contrôleur COURANT de la carte à chaque calcul.
 */
final readonly class LevelGrant
{
    public function __construct(
        /** 824.1.c — la condition, évaluée sur le **contrôleur courant** de la carte portante. */
        public BoardPredicate $condition,
        /** Le `[Text]` (824.1.b.2), qui ne sait rien du seuil qui le rend actif. */
        public ContinuousGrant $grant,
    ) {
    }
}
