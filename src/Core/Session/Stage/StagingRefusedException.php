<?php

declare(strict_types=1);

namespace App\Core\Session\Stage;

/**
 * Une production de plateau pré-monté qui s'arrête, et **elle s'arrête toujours bruyamment**.
 *
 * Les quatre refus qu'elle porte ont la même nature : ils disent qu'on allait produire quelque
 * chose de faux, jamais qu'un pas a échoué au hasard.
 *
 * - un scénario mal formé (une graine tirée, un siège sans contrôleur, un compte inconnu) ;
 * - un `matchId` déjà monté dont l'empreinte diffère — la partie existe, le fichier a changé, et
 *   une partie jouée **ne se rejoue pas par-dessus** (le message dit `make db-e2e`) ;
 * - un checkpoint dont l'`expect` est faux : c'est le point du mécanisme, et pas une précaution.
 *   Un moteur qui déplace la partie fait échouer `db-e2e` **au moment où il la déplace**, plutôt
 *   que de laisser un parcours rougir plus tard sur un état qui n'est plus celui que son nom
 *   promet ;
 * - un déroulé qui n'atteint pas ce qu'il déclare (un `act` refusé par la règle).
 */
final class StagingRefusedException extends \RuntimeException
{
}
