<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Replacement;

/**
 * **Ce qu'une politique voit d'une entrée remplaçable** (371.2.a, task-210, ADR 0065) : qui décide, l'objet qui
 * entre, et les deux réponses offertes. Jamais le plateau.
 */
final readonly class EntryStateView
{
    public function __construct(
        public int $seatIndex,
        /** l'instance qui entre sur le Board (359.2) */
        public string $enteringInstanceId,
        public string $acceptActionId,
        public string $declineActionId,
    ) {
    }
}
