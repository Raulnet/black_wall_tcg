<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **356.3 / 356.4 — dans quel sens un modificateur de coût pousse.**
 *
 * ```
 * 356.3. Apply cost increases.
 * 356.4. Apply discounts.
 * ```
 *
 * Deux étapes NUMÉROTÉES du Process of Play, donc deux valeurs et pas un entier signé : l'ordre
 * dans lequel elles s'appliquent est écrit par le règlement (les surcoûts d'abord), et un montant
 * négatif aurait laissé `CostResolver` les additionner dans n'importe quel ordre sans que rien ne
 * le dise. C'est aussi ce que l'artefact porte — `CostModifierNode.direction`, `decrease` ou
 * `increase` —, donc la lecture ne traduit rien.
 *
 * **Un plancher n'a de sens que pour une remise** (356.4.e, et le schéma CardAst le dit aussi :
 * « *minimumCost is meaningless (and null) when direction='increase'* »), ce que `CostModifier`
 * vérifie à la construction plutôt que de l'ignorer en silence.
 */
enum CostDirection: string
{
    /** 356.4 — « *Apply discounts.* » */
    case Decrease = 'decrease';

    /** 356.3 — « *Apply cost increases.* » */
    case Increase = 'increase';

    /** La règle que ce sens applique, citée telle quelle par un refus ou un journal. */
    public function rule(): string
    {
        return match ($this) {
            self::Decrease => '356.4',
            self::Increase => '356.3',
        };
    }
}
