<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * **Ce qu'un montant DÉRIVÉ porte et que {@see DerivedAmountShape} ne sait pas lire** — le DÉTAIL
 * du refus, sans sa famille.
 *
 * La forme d'{@see UnreadableMightBound} mot pour mot, et pour la même raison : la même recette est
 * lue par **deux** appelants qui ne nomment pas leurs refus pareil — un pas de résolution répond
 * `unsupported_node: {détail}`, une passive `unsupported_ability: static:amount:{détail}`. Le
 * lecteur partagé rend le détail nu et laisse chacun le préfixer.
 */
final class UnreadableDerivedAmount extends \DomainException
{
    public function __construct(
        /** Le détail nu — `binary:add`, `count:filter:type:battlefield`, `stat_ref:energy_cost`… */
        public readonly string $detail,
    ) {
        parent::__construct($detail);
    }
}
