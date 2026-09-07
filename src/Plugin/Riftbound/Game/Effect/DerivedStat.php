<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

/**
 * **La caractéristique qu'un montant LIT au lieu de l'imprimer** (359.3.f.4) — un vocabulaire fermé
 * à une valeur, et le refus des autres est ce qui le garde compté.
 *
 * ```
 * 359.3.f.4. … "when I attack, deal damage equal to my Might to an enemy unit here." … This
 *            information is checked on execution of the referencing instruction.
 * 710.       Units on the board are evaluated according to their CURRENT Might.
 * ```
 *
 * <a id="une-seule-valeur"></a>
 * ## Pourquoi une seule, et pourquoi un enum quand même
 *
 * La grammaire écrit deux stats sous `amount.kind: stat_ref` — `might` (sept nœuds du corpus) et
 * `energy_cost` (un seul, `Get Excited!`). La seconde n'entre pas, et pas parce qu'elle serait
 * difficile à lire : elle nomme la carte DÉFAUSSÉE au pas précédent, or une défausse ne consigne
 * rien dans la table de la 355.15 ({@see DerivedAmount} `#le-referent-doit-etre-designe`). L'enum
 * existe donc pour que ce refus porte le nom de la stat plutôt que celui de la forme.
 */
enum DerivedStat: string
{
    /** 710 — la Might COURANTE, toutes couches de la 476 comprises. */
    case Might = 'might';

    /** La règle qui fonde cette lecture. */
    public function rule(): string
    {
        return match ($this) {
            self::Might => '710',
        };
    }
}
