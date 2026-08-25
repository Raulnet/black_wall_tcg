<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;

/**
 * **« Une unité gagne +2 [M] ce tour »** — l'instruction qui pose un effet de couche, par
 * opposition à celles qui effectuent une Game Action.
 *
 * ```
 * 477.3.a. This layer deals with the mathematics of increasing and decreasing the numeric values
 *          of the traits of Game Objects.
 * 710.     Units on the board are evaluated according to their current Might. Example: A unit with
 *          a base Might of 3 is targeted by a spell that reads "A unit gets +3 [M] this turn." As
 *          that spell resolves, its Might changes from 3 to 6…
 * ```
 *
 * <a id="pas-un-effet"></a>
 * ## Elle n'exécute rien, elle POSE quelque chose
 *
 * C'est ce qui la sépare des sept autres instructions de ce moteur, et la distinction est celle du
 * principe qui découpe la task-23 : une Game Action change le plateau une fois et n'a rien à
 * laisser derrière elle (une carte piochée est dans une main, des dégâts sont marqués), un
 * `modifier` ajoute un **effet actif** qui devra encore s'appliquer à chaque lecture suivante.
 * L'exécution d'un `modifier` est donc l'écriture d'un `ActiveEffect` sur le plateau, et rien
 * d'autre — le calcul, lui, appartient au `LayersResolver`.
 *
 * <a id="ferme"></a>
 * ## Ce qu'elle peut être est fermé par ses trois énumérations
 *
 * Couche, opération et durée sont des `enum` à cases comptées, chacun refusant ce qu'il ne sait pas
 * porter, et le compilateur nomme le refus (`modifier:layer:ability`,
 * `modifier:duration:while_condition`). L'attribut, lui, n'est **pas** un champ : `might` est le
 * seul que le résolveur sache lire, tout autre fait refuser la carte par son nom
 * (`modifier:attribute:bonus_damage`), donc chaque instruction construite ici en est une de Might
 * par construction — voir `ActiveEffect` `#pas-d-attribut`, qui tient la même absence pour la même
 * raison.
 *
 * @see \App\Plugin\Riftbound\Game\Layers\ActiveEffect ce que son exécution laisse sur le plateau
 * @see EffectExecutor                                 `#modifier`, qui l'exécute
 */
final readonly class ModifierInstruction implements CompiledInstruction
{
    public function __construct(
        public EffectLayer $layer,
        public ModifierOperation $operation,
        public EffectDuration $duration,
    ) {
    }

    /** La couche, et non une Game Action — c'est ce que `#pas-un-effet` dit en un numéro. */
    public function rule(): string
    {
        return $this->layer->rule();
    }

    /**
     * `modifier:might+2:this_turn` — l'opération dans le signe, la durée en toutes lettres.
     *
     * Le montant n'est pas ici : il vit sur `EffectStep::$amount` comme celui d'un `Draw`, et cette
     * classe décrit ce qui ne varie pas d'un pas à l'autre. La colonne « instructions » de
     * `riftbound:effects:coverage` compose donc le libellé complet à partir des deux, comme elle le
     * fait déjà pour tout le reste.
     */
    public function label(): string
    {
        return sprintf(
            'modifier:might:%s:%s',
            $this->operation->value,
            $this->duration->value,
        );
    }

    /**
     * 355.8 — oui, et c'est ce qui la rend jouable : le producteur de cible existe depuis la
     * task-16, donc « *a unit* » est une question que ce moteur sait poser.
     */
    public function needsTarget(): bool
    {
        return true;
    }

    /** 422.1.a — non : rien ne se désigne dans une main ici. */
    public function choosesFromHand(): bool
    {
        return false;
    }

    /** Le montant de la 477.3 — toujours présent, toujours constant. */
    public function takesAmount(): bool
    {
        return true;
    }

    public function needsAmount(): bool
    {
        return true;
    }
}
