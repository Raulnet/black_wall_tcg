<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * Ce que l'arbitre de la chaîne rend à `RiftboundAdvanceSession::mainPhase()` (E3/3.7) : l'action retenue (`null`
 * pour finir la phase, 305), le nom qui a répondu (`chain:{profil}` ou `chain_fallback:{profil}`), et ce que
 * `session_decisions.detail` porte de plus — `chain`, `versions` et, sous un repli, `chain_fallback`.
 */
final readonly class ChainTurn
{
    /**
     * @param array<string, mixed> $detail
     */
    public function __construct(
        public ?string $chosen,
        public string $decidedBy,
        public array $detail,
    ) {
    }
}
