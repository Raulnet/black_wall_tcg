<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;

/**
 * Ce qu'une partie démarrée rend : la session persistée, son snapshot 0, et **le résultat de
 * règle qui les a produits**.
 *
 * Les trois voyagent ensemble parce que les appelants n'en veulent pas les mêmes morceaux : la
 * commande imprime le `Boardgame` et le détail des mulligans, la route HTTP rend l'identifiant et
 * l'état. Rendre seulement la session obligerait chacun à re-dériver le reste — et re-sérialiser
 * un `Boardgame` déjà sérialisé est la façon la plus simple d'obtenir deux états qui divergent.
 */
final readonly class RiftboundStartedSession
{
    public function __construct(
        public GameSession $session,
        public GameSnapshot $snapshot,
        public RiftboundSetupResult $result,
    ) {
    }
}
