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
        $additional = $this->effects->cardAdditionalCostOf($spell->cardId);

        return $this->effects->compile($spell->cardId)->isExecutable
            && $this->targets->satisfiable($game, $seatIndex, $spell->cardId)
            // 204.2.a / 357.2 (task-185) — un coût additionnel OBLIGATOIRE qui désigne sans candidate
            // (`Sacrifice` sans unité amie [Mighty]) ne peut pas être payé : le sort n'est pas joué
            // (419.3.c), la garde que l'offre de la main pose déjà (`RiftboundPlayableCards`).
            // 419.3.c / 357.2 (task-195) — et un coût OBLIGATOIRE qui désigne n'est pas demandé sur le chemin
            // d'un jeu LIMITÉ : le sort resterait Pending sans rien qui le paie (`Sacrifice` joué par
            // `Promising Future` avec une unité [Mighty], le gel de la graine 2 de `Lux Infinite 1` /
            // `Garen Proving Grounds`). Le sort n'est donc pas joué — MOINS que la carte, jamais un gel —
            // tant que ce chemin ne pose pas la désignation du coût (écart nommé de la task-195).
            && ($additional === null || $additional->optional);
    }
}
