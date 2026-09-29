<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Play\LimitedSpellReader;

/**
 * {@see LimitedSpellReader} lu dans le corpus : le texte du sort est exécutable (340.1, la stance
 * de `RiftboundPlayableCards` `#tout-ou-rien`) et la 355.8 lui trouve des cibles — le MÊME lecteur
 * que l'offre d'une carte de la main (`RiftboundTargetChoice::satisfiable()`).
 */
final readonly class RiftboundLimitedSpellReader implements LimitedSpellReader
{
    public function __construct(
        private RiftboundEffectCompiler $effects,
        private RiftboundTargetChoice $targets,
    ) {
    }

    public function playable(Boardgame $game, int $seatIndex, CardInstance $spell): bool
    {
        return $this->effects->compile($spell->cardId)->isExecutable
            && $this->targets->satisfiable($game, $seatIndex, $spell->cardId);
    }
}
