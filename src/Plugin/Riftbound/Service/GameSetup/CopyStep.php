<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Plugin\Riftbound\Game\Boardgame;

/**
 * **Un pas joué sur une copie d'un plateau** — ce que {@see TerminalSweep} demande à l'arbitre (task E3/3.5). Une seule
 * implémentation, {@see RiftboundLookahead::step()} (`#un-pas-de-sequence`) ; l'interface existe pour qu'un test compte
 * les copies jouées sans que le balayage porte un compteur (RFT-IA-007).
 */
interface CopyStep
{
    /** Le plateau retombé après ce geste sur une copie, `null` quand le moteur le refuse. */
    public function step(GameSession $session, Boardgame $board, int $seat, string $actionId): ?Boardgame;
}
