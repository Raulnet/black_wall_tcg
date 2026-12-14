<?php

declare(strict_types=1);

namespace App\Core\Session;

use App\Core\Session\Entity\GameSession;

/**
 * <a id="le-siege-de-l-utilisateur"></a>
 * **Le siège de l'utilisateur connecté dans une partie, ou `null` s'il n'y en a pas** — ce que lisent `/state` pour sa
 * projection et `/journal` pour son journal
 * ([ADR 0819](../../../docs/adr/0819-le-journal-d-une-partie-traverse-le-plugin-par-un-contrat-optionnel-du-core.md)).
 *
 * **C'est la seule chose qui décide de ce que la réponse montre**, et elle est lue côté serveur : un champ que le client
 * remplirait serait un champ qu'il pourrait mentir. Un spectateur et une partie CPU contre CPU passent tous deux par
 * `null`, et voient la même chose. **Être connecté n'y change rien** : l'authentification ouvre la porte, le siège seul
 * donne une main.
 */
final class ViewerSeat
{
    public static function of(GameSession $session, ?object $user): ?int
    {
        if (null === $user) {
            return null;
        }
        foreach ($session->getSeats() as $seat) {
            if ($seat->getUser() === $user) {
                return $seat->getPosition();
            }
        }

        return null;
    }
}
