<?php

declare(strict_types=1);

namespace App\Core\Session\Exception;

/**
 * Ce jeu ne sait pas démarrer de partie — il n'a aucune implémentation de
 * `GameSessionSetupInterface`.
 *
 * **Ce n'est pas un défaut**, et l'exception existe pour que la différence reste dite : deux
 * des trois jeux chargés ici n'ont qu'un règlement et aucun code. Un jeu en attente et un jeu
 * cassé rendraient tous deux une erreur ; celle-ci nomme le premier.
 */
final class UnsupportedGameSessionException extends \RuntimeException
{
}
