<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\Boardgame;

/**
 * **Un pas sur une copie qui DIT le refus du moteur** — ce que la porte 3 de `ChainViewFactory` demande (task E3/3.6) :
 * une séquence trouvée par le balayage est rejouée, et un refus la ferme avec son code et sa règle. Une seule
 * implémentation, {@see RiftboundLookahead::attempt()} (`#un-pas-qui-dit-son-refus`) ; l'interface existe, comme
 * {@see CopyStep}, pour qu'un test compte les copies jouées sans que l'arbitre porte un compteur.
 */
interface CopyAttempt extends CopyStep
{
    /**
     * Le plateau retombé après ce geste sur une copie.
     *
     * @throws SessionActionRefusedException le moteur refuse ce geste sur la copie
     */
    public function attempt(GameSession $session, Boardgame $board, int $seat, string $actionId): Boardgame;
}
