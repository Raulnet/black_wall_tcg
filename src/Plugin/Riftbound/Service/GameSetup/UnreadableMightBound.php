<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * **Ce qu'une comparaison de Might porte et que {@see MightBoundShape} ne sait pas lire** — le
 * DÉTAIL du refus, sans sa famille.
 *
 * La forme d'{@see UnreadableExistence} `#pourquoi-pas-effectnotcompilable` mot pour mot, et pour
 * la même raison : la même comparaison est lue par **trois** appelants qui ne nomment pas leurs
 * refus pareil — un filtre de cible répond `targeting_effect: kill:filter:statComparisons:…`, une
 * population de restriction `unsupported_ability: static:permission:target:filter:…`, un compte
 * dérivé `unsupported_node: count:filter:…`. Le lecteur partagé rend le détail nu et laisse chacun
 * le préfixer.
 */
final class UnreadableMightBound extends \DomainException
{
    public function __construct(
        /** Le détail nu — `statComparisons:energy_cost`, `statComparisons:might:equals`… */
        public readonly string $detail,
    ) {
        parent::__construct($detail);
    }
}
