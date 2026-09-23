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
 * <a id="trois-depuis-la-149"></a>
 * ## TROIS `case` depuis la task-149 — la couche Trait a son producteur
 *
 * « *Increase its Might to the Might of another friendly unit* » (`Convergent Mutation`) et
 * « *Its Might becomes 5 this turn* » (`Dragon Form`) POSENT une Might (477.1.a.1), ce que le
 * schéma 1.59 porte ([ADR 0082](../../../../../docs/adr/0082-schema-1-59-la-couche-trait.md)).
 * Le paragraphe qui suit dit pourquoi elle manquait jusque-là, et il reste vrai de ce qui reste
 * dehors : `become_copy_of` (477.1.a.2) n'a toujours aucun lecteur.
 *
 * <a id="deux-et-pas-trois"></a>
 * ## Deux `case` et pas trois, et c'est la doctrine du dépôt et non une paresse
 *
 * « Une valeur sans producteur **lève** plutôt que de figurer dans un `match` qui ne s'exécute
 * jamais » (`.agent/moteur.md`) : la couche Trait (477.1) est nommée ci-dessus par le règlement,
 * aucun effet du corpus ne l'atteint, et l'écrire ici ferait croire à un `LayersResolver` qui
 * l'applique. Le compilateur la refuse **par son nom** (`modifier:layer:trait`, 12 nœuds), donc
 * son absence ici est comptée quelque part. `set_trait` et `become_copy_of` sont hors périmètre
 * de la task-23.
 *
 * **L'ORDRE des deux `case` est celui de la 477**, et il n'est pas décoratif : `LayersResolver`
 * applique la couche Ability **avant** l'Arithmetic parce que la seconde lit ce que la première a
 * produit (`#pourquoi-ability-d-abord`).
 *
 * <a id="pourquoi-ability-d-abord"></a>
 * ## Pourquoi la 477.2 vient avant la 477.3, et ce que ça débloque
 *
 * Un `[Assault 2]` **accordé** (477.2) ne vaut rien tant que personne ne le somme à l'imprimé
 * (807.2) et ne le confronte à la désignation ; c'est l'Arithmetic qui le fait, donc elle a besoin
 * du résultat de la couche Ability et jamais l'inverse. Lire les deux dans le désordre rendrait le
 * même nombre aujourd'hui — le mot-clef accordé est inconditionnel — et deviendrait faux au
 * premier `while_condition` (`LayersResolver` `#point-fixe`).
 *
 * @see ActiveEffect   ce qui la porte
 * @see LayersResolver ce qui l'applique (`#ability`, `#arithmetique`)
 */
enum EffectLayer: string
{
    /**
     * **477.1** — « *Trait-Altering Effects* » : la Might POSÉE à un nombre (477.1.a.1), appliquée
     * AVANT les deux autres couches (`LayersResolver` `#la-couche-trait`, task-149).
     */
    case Trait = 'trait';

    /**
     * **477.2** — « *This layer deals with effects that grant, remove, or replace the abilities of
     * Game Objects.* »
     *
     * ```
     * 477.2.b. Effects that use the words "give", "have", or "has" to describe keywords and
     *          abilities are Ability-Altering Effects.
     * ```
     *
     * Ce que ce moteur y applique est **borné aux deux mots-clefs de Might** (807, 814) : accorder
     * `[Ganking]` ou `[Tank]` demanderait respectivement une permission de Move et une règle
     * d'assignation, que rien ne porte. Le compilateur les refuse par leur nom
     * (`grant_keyword:ganking`), donc la couche n'est jamais « à moitié appliquée ».
     */
    case Ability = 'ability';

    /**
     * **477.3** — « *This layer deals with the mathematics of increasing and decreasing the numeric
     * values of the traits of Game Objects.* »
     *
     * C'est la couche où vivent les trois sources que ce moteur somme : les mots-clefs de
     * désignation (807, 814 — imprimés *ou* accordés par la couche ci-dessus depuis la tranche 4),
     * le compteur de Buff (703, tranche 3) et les `modifier` à durée de la tranche 2, qui sont les
     * seuls des trois à demander un état.
     */
    case Arithmetic = 'arithmetic';

    /** La règle qui la définit — citée par le refus comme par le docblock, jamais recopiée. */
    public function rule(): string
    {
        return match ($this) {
            self::Trait => '477.1',
            self::Ability => '477.2',
            self::Arithmetic => '477.3',
        };
    }
}
