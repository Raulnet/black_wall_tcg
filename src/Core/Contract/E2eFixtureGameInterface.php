<?php

declare(strict_types=1);

namespace App\Core\Contract;

use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Fixture\E2eFixtureCopy;
use App\Core\Session\SeatRequest;
use App\Core\Session\StartedSession;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Les parties de fixture des scénarios e2e (task 242, ADR 0492, 0494, 0505) : ce qu'un jeu offre pour qu'une partie
 * DÉCLARÉE soit jouée et enregistrée en fixture, puis recopiée dans la base de l'e2e.
 *
 * Un contrat OPTIONNEL, de la forme de `GameSessionConcedeInterface` : ne pas l'implémenter dit « ce jeu n'a pas de
 * partie de fixture ». Le Core transporte la déclaration et les états sans les lire — leur vocabulaire est celui du
 * plugin, comme `game_snapshots.state`.
 */
#[AutoconfigureTag('app.e2e_fixture_game')]
interface E2eFixtureGameInterface
{
    /** Ce jeu a-t-il des parties de fixture ? Comparé sur `Game::getSlug()`. */
    public function supports(Game $game): bool;

    /**
     * Monte une partie sans graine, ses tirages et ses réponses déclarés — la fabrique du jeu, réservée à
     * l'environnement où elle l'est (`test` pour One Piece, ADR 0495).
     *
     * @param list<SeatRequest>    $seats
     * @param array<string, mixed> $declaration la déclaration, opaque au Core
     */
    public function start(Game $game, array $seats, array $declaration, string $matchId): StartedSession;

    /**
     * <a id="porte-de-copie"></a>
     * LA PORTE DE COPIE (ADR 0505) : écrit une partie de fixture enregistrée — sa session, ses sièges, ses états et sa
     * déclaration — comme une partie neuve de la base courante. Copier n'est pas créer : aucun tirage, aucune réponse,
     * rien n'est joué. Réservée à la construction de la base de l'e2e ; refusée partout ailleurs.
     *
     * @param list<SeatRequest> $seats
     */
    public function copy(Game $game, array $seats, E2eFixtureCopy $copy): GameSession;
}
