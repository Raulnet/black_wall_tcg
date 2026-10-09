<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Replacement;

/**
 * **Ce qu'une politique voit d'une création de jeton remplaçable** (371.2.a, task-209, ADR 0065) : qui décide,
 * le jeton qui allait naître, la source qui le copie, et si les deux réponses sont offertes. Jamais le plateau.
 */
final readonly class TokenCopiesView
{
    public function __construct(
        public int $seatIndex,
        /** l'identifiant que le jeton recevra (`CreateToken::instanceIdFor()`) */
        public string $tokenInstanceId,
        /** la source du Replacement (374), `null` sur une question relue d'un état qui ne la portait pas */
        public ?string $sourceInstanceId,
        public string $acceptActionId,
        public string $declineActionId,
    ) {
    }
}
