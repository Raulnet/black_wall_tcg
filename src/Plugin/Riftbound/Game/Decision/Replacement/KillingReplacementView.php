<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Replacement;

/**
 * **Ce qu'une politique voit d'un Replacement payé par un Kill** (204.3 dans 371.2, task-229, ADR 0065) : qui
 * décide, l'objet qui allait mourir, une réponse par unité que le coût peut tuer avec sa Might courante, et
 * « décliner ». Jamais le plateau.
 */
final readonly class KillingReplacementView
{
    /**
     * @param list<array{actionId: string, instanceId: string, might: int}> $kills dans l'ordre de l'offre
     */
    public function __construct(
        public int $seatIndex,
        public string $dyingInstanceId,
        public array $kills,
        public string $declineActionId,
    ) {
    }
}
