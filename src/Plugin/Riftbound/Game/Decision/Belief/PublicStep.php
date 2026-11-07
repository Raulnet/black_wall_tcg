<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Belief;

use App\Plugin\Riftbound\Exception\InvalidPublicHistory;

/**
 * **Un pas de l'historique public d'un siège** : le rang d'un snapshot et ce que le masque de ce siège en a montré.
 *
 * `rank` est le `sequence` du `GameSnapshot` (≥ 0). `projection` est **exactement** ce que
 * `RiftboundSessionProjection::project($session, $snapshot, $forSeat)` rend pour ce siège — le tableau que le
 * navigateur reçoit. Il est porté **opaque** : rien ici ne le relit ni n'en type les clefs, parce que la seule
 * définition du public est celle du masque (⚖️ D2, fiche 1.14) et qu'une seconde, écrite dans ce type, pourrait
 * en diverger.
 */
final readonly class PublicStep
{
    /** @param array<string, mixed> $projection */
    public function __construct(
        public int $rank,
        public array $projection,
    ) {
        if ($rank < 0) {
            throw InvalidPublicHistory::negativeRank($rank);
        }
    }
}
