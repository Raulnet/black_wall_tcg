<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * **Ce qu'un corps de Replacement porte et que {@see ReplacementBodyShape} ne sait pas lire** — le
 * DÉTAIL du refus, sans sa famille.
 *
 * La forme d'{@see UnreadableExistence} `#pourquoi-pas-effectnotcompilable` mot pour mot : la même
 * grammaire — « *ce qui arrive à la place* » (370.1.b) — est lue par DEUX appelants qui ne nomment
 * pas leurs refus de la même façon, un Replacement de passive (`would_instead:die:…`, 370) et un
 * Replacement RETARDÉ (`delayed:replacement:…`, 391.3). Le lecteur partagé rend donc le détail nu
 * et laisse chacun le préfixer.
 */
final class UnreadableReplacementBody extends \DomainException
{
    public function __construct(
        /** Le détail nu — `recall:amount`, `effect:buff`, `optional`… — que l'appelant préfixe. */
        public readonly string $detail,
    ) {
        parent::__construct($detail);
    }
}
