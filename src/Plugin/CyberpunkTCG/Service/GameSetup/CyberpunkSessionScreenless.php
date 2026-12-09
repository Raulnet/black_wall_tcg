<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Contract\GameSessionScreenlessInterface;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;

/**
 * A game of Cyberpunk TCG has no screen yet — cyberpunk E8/4.1.1 (ADR 0686): until its board (E9), the site does not
 * offer to create one; a game starts by `cyberpunk:game:init` or by `POST /api/sessions`, which stay open, and
 * `CyberpunkSessionSetup::supports()` keeps its meaning. Remove this class the day E9 gives the plugin its game page.
 */
final readonly class CyberpunkSessionScreenless implements GameSessionScreenlessInterface
{
    public function supports(Game $game): bool
    {
        return CyberpunkGame::SLUG === $game->getSlug();
    }
}
