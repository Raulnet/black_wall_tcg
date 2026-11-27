<?php

declare(strict_types=1);

namespace App\Core\Contract;

use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * **Concéder** une partie en cours pour un siège — un contrat de siège OPTIONNEL, à côté des trois obligatoires
 * d'un jeu jouable (`GameSessionSetupInterface`, `GameSessionLifecycleInterface`, `GameSessionPlayInterface`)
 * ([ADR 0425](../../../docs/adr/0425-la-concession-passe-par-une-route-du-core-utilisable-a-tout-moment.md)).
 *
 * <a id="hors-de-l-offre"></a>
 * **Une concession ne répond à aucune demande**, d'où un contrat à part et non un identifiant de plus dans l'offre
 * de `GameSessionPlayInterface::apply()` : un siège qui n'est pas interrogé n'a pas d'offre, et c'est justement
 * hors de son tour, ou pendant une demande posée à l'autre siège, qu'il doit pouvoir concéder.
 *
 * <a id="deux-reponses"></a>
 * **Ne pas l'implémenter est une réponse** : « ce jeu ne sait pas concéder » n'est pas « ce siège ne peut pas
 * concéder maintenant ». L'appelant demande `supports()` d'abord
 * ({@see \App\Core\Session\Service\GameSessionConcedeService::supports()}) ; le second refus, qui vient de la règle
 * du jeu, est une `SessionActionRefusedException` dont le code appartient au plugin.
 *
 * **Le Core transporte, il ne lit pas** : le snapshot écrit, sa ligne de journal et ce que la partie devient sont
 * ceux du plugin, et le Core ne nomme aucun fait.
 */
#[AutoconfigureTag('app.game_session_concede')]
interface GameSessionConcedeInterface
{
    /** Ce jeu sait-il concéder une partie ? Comparé sur `Game::getSlug()`. */
    public function supports(Game $game): bool;

    /**
     * Le siège `$bySeat` concède : le plugin écrit l'état qui en résulte et le rend.
     *
     * **`$bySeat` vient du serveur**, déduit de l'utilisateur authentifié comme pour `apply()` — un siège que le
     * client nommerait serait un siège dont il pourrait mentir.
     *
     * @throws \App\Core\Session\Exception\SessionActionRefusedException la règle du jeu refuse : la partie est
     *                                                                  finie, ou pas encore commencée
     */
    public function concede(GameSession $session, int $bySeat): GameSnapshot;
}
