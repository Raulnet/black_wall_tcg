<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Chain;

/**
 * L'état d'un Chain Item (règle 329) — **un enum et jamais un booléen**.
 *
 * ```
 * 329.   Cards, tokens, and abilities added to the chain are added as Pending Chain Items that
 *        become Finalized Chain Items.
 * 329.2. Chain Items are Pending until the "Check Legality" step of playing a card.
 * 329.3. When a Pending Chain Item is no longer Pending it is finalized and becomes a Finalized
 *        Chain Item.
 * ```
 *
 * **Deux valeurs aujourd'hui, et l'enum reste le bon type quand même.** Un `bool $finalized`
 * dirait la même chose et coûterait deux fois : il ne se cite pas (`329.2` n'a nulle part où
 * s'écrire) et il ne s'étend pas — or le règlement fait déjà sortir un item de la Chain sans
 * qu'il soit finalisé (806.4.b, 813.4.b : les actions sont annulées et la carte retourne à sa
 * zone), ce que « finalisé : non » raconterait mal.
 *
 * C'est aussi la discipline du dépôt pour tout vocabulaire qui traverse une frontière HTTP :
 * `AwaitingKind`, `TurnTaskId`, `RefusalCode` sont des enums pour que le navigateur ne reçoive
 * jamais un nom dont il puisse être surpris.
 */
enum ChainItemStatus: string
{
    /** 329.1 — l'item est sur la Chain et n'a pas fini les étapes de son jeu. */
    case Pending = 'pending';

    /** 329.3 — les étapes sont finies : l'item attend sa résolution (340.1). */
    case Finalized = 'finalized';

    /** Le numéro de règle qui définit cet état. */
    public function rule(): string
    {
        return match ($this) {
            self::Pending => '329.1',
            self::Finalized => '329.3',
        };
    }
}
