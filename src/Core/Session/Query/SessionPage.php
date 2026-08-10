<?php

declare(strict_types=1);

namespace App\Core\Session\Query;

use App\Core\Query\ResultPage;
use App\Core\Session\Entity\GameSession;

/**
 * Une page de la liste des parties.
 *
 * Elle n'ajoute rien à `ResultPage` et c'est le but : toute l'arithmétique de pagination est
 * générique, et la seule chose que la classe générique ne peut pas dire est que ces lignes sont
 * des parties. `templates/_pagination.html.twig` s'en sert sans savoir laquelle des deux il tient.
 *
 * @extends ResultPage<GameSession>
 */
final readonly class SessionPage extends ResultPage
{
}
