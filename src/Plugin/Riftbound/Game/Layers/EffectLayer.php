<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

/**
 * **477 — la couche dans laquelle un effet s'applique**, et il n'y en a qu'une d'écrite.
 *
 * ```
 * 477.   Layers are applied in the following order:
 * 477.1.     1. Trait-Altering Effects
 * 477.2.     2. Ability-Altering Effects
 * 477.3.     3. Arithmetic
 * ```
 *
 * <a id="une-seule"></a>
 * ## Un seul `case`, et c'est la doctrine du dépôt et non une paresse
 *
 * « Une valeur sans producteur **lève** plutôt que de figurer dans un `match` qui ne s'exécute
 * jamais » (`.agent/moteur.md`) : les deux autres couches sont nommées ci-dessus par le règlement,
 * aucun effet du corpus ne les atteint, et les écrire ici ferait croire à un `LayersResolver` qui
 * les applique. Le compilateur les refuse **par leur nom** (`modifier:layer:trait`,
 * `modifier:layer:ability`), donc leur absence ici est comptée quelque part.
 *
 * Elles arrivent chacune avec son producteur : la couche Ability (477.2) à la tranche 4 de la
 * task-23, avec `grant_keyword` et le point fixe de la 476 ; la couche Trait (477.1) n'a pas de
 * tranche — `set_trait` et `become_copy_of` sont hors périmètre de la task.
 *
 * @see ActiveEffect   ce qui la porte
 * @see LayersResolver ce qui l'applique (`#arithmetique`)
 */
enum EffectLayer: string
{
    /**
     * **477.3** — « *This layer deals with the mathematics of increasing and decreasing the numeric
     * values of the traits of Game Objects.* »
     *
     * C'est la couche où vivent les trois seules choses que ce moteur sache appliquer à une Might :
     * les mots-clefs `[Assault]`/`[Shield]` (tranche 1, dérivés et jamais stockés), et le `modifier`
     * à durée de la tranche 2, qui est le premier à demander un état.
     */
    case Arithmetic = 'arithmetic';

    /** La règle qui la définit — citée par le refus comme par le docblock, jamais recopiée. */
    public function rule(): string
    {
        return match ($this) {
            self::Arithmetic => '477.3',
        };
    }
}
