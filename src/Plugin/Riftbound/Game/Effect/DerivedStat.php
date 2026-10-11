<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

/**
 * **La caractéristique qu'un montant LIT au lieu de l'imprimer** (359.3.f.4) — un vocabulaire fermé
 * à deux valeurs, et le refus des autres est ce qui le garde compté.
 *
 * ```
 * 359.3.f.4. … "when I attack, deal damage equal to my Might to an enemy unit here." … This
 *            information is checked on execution of the referencing instruction.
 * 710.       Units on the board are evaluated according to their CURRENT Might.
 * ```
 *
 * <a id="une-seule-valeur"></a>
 * ## Deux valeurs, et un seul lecteur pour la seconde
 *
 * La grammaire écrit deux stats sous `amount.kind: stat_ref` — `might` (sept nœuds du corpus) et
 * `energy_cost` (un seul, `Get Excited!`). La seconde nomme la carte DÉFAUSSÉE au pas précédent, et
 * elle est lue depuis la task-144 : le geste de la 423.1.a fige désormais la carte qu'il a prise
 * dans la table de la 355.15 (`RiftboundPlayCardAction::chooseDiscard()`), et la 359.3.e.13 rend
 * légitime de lire au Trash ce qu'elle imprimait avant de changer de zone.
 *
 * ```
 * 359.3.e.13. A spell or ability that moves something to a different zone as a cost or effect can
 *             "look back" at its characteristics before it changes zones.
 * ```
 *
 * **`energy_cost` n'est lue qu'à UN endroit** — un montant de résolution lié à un pas antérieur
 * ({@see DerivedAmount::ofBoundStat()}). Les trois autres lecteurs de ce vocabulaire (une remise
 * d'activation, la plus haute stat d'une remise de coût, la stat de la source) la refusent par son
 * nom : aucune carte ne l'y écrit, et un coût imprimé n'est pas une Might que les couches calculent.
 */
enum DerivedStat: string
{
    /** 710 — la Might COURANTE, toutes couches de la 478 comprises. */
    case Might = 'might';

    /**
     * 359.3.e.13 / 163.1 — l'Energy que la carte IMPRIME (« *Ignore its Power cost* »), relue par
     * ses caractéristiques imprimées où qu'elle soit.
     */
    case EnergyCost = 'energy_cost';

    /**
     * 418.1.b / 418.1.c (task-194) — les dégâts MARQUÉS sur l'objet (« *deal damage to a unit equal to the
     * damage marked on it* », `Morgana, Vindictive`), relus à l'exécution (359.3.f.4) sur la cible désignée.
     */
    case MarkedDamage = 'marked_damage';

    /**
     * 832.1.d.1 / 163 (task-224) — le coût de Power NOTÉ de l'objet montré (« *[Predict] equal to its Power cost* »,
     * `The Empyrean`), lu sur la note ({@see \App\Plugin\Riftbound\Game\Play\ShownOffNote}) et jamais sur la carte.
     */
    case PowerCost = 'power_cost';

    /** La règle qui fonde cette lecture. */
    public function rule(): string
    {
        return match ($this) {
            self::Might => '710',
            self::EnergyCost => '359.3.e.13',
            self::MarkedDamage => '418.1.b',
            self::PowerCost => '832.1.d.1',
        };
    }
}
