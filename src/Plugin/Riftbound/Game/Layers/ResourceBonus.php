<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;

/**
 * **« *Your Gold [Add] an additional [1]* »** (`Chem-Baroness`, task-170) — ce qu'une passive (363)
 * ajoute à chaque `[Add]` (430) qu'accomplit un objet d'une catégorie.
 *
 * ```
 * 365.1. Passive Abilities of Permanents are typically only active while on the Board.
 * 430.1. Adding is the action of putting resources into a player's Rune Pool.
 * ```
 *
 * <a id="une-analogie-nommee"></a>
 * ## Une analogie, et elle est nommée
 *
 * Le règlement n'a pas de règle « *additional* » pour un `[Add]` : la 712-715 réserve le Bonus Damage
 * aux Deals. La lecture est celle du texte — l'`[Add]` d'un objet que `$source` admet crédite en plus
 * `$amount` de `$resource` —, posée au site unique où un `[Add]` résout
 * ({@see \App\Plugin\Riftbound\Game\Effect\EffectExecutor} `#ladd-et-son-bonus`). Rien n'est
 * stocké : la passive se relit du Board à chaque `[Add]`, la stance de `BonusDamage`.
 */
final readonly class ResourceBonus
{
    /**
     * @param TargetRequirement   $source    « *your Gold* » — l'objet dont l'`[Add]` est augmenté
     * @param string              $resource  `energy` ou `power` (430.5)
     * @param string|null         $domain    le domaine d'un Power, `null` pour de l'Energy
     * @param BoardPredicate|null $condition « *While …* » (363), relue au moment de l'`[Add]`
     * @param string|null         $tokenCardId 187.5 — « *Gold* » est le NOM d'un token et non un tag :
     *                                         la carte du corpus qui le décrit, `null` quand le
     *                                         filtre ne nomme aucun token
     */
    public function __construct(
        public TargetRequirement $source,
        public string $resource,
        public ?string $domain,
        public int $amount,
        public ?BoardPredicate $condition = null,
        public ?string $tokenCardId = null,
    ) {
    }
}
