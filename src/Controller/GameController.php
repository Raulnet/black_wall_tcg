<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Game\Context\CurrentGame;
use App\Core\Game\Entity\Game;
use App\Core\Session\Service\GameSessionScreenService;
use App\Core\Session\Service\GameSessionService;
use App\Core\Simulation\Service\SimulationScreenService;
use App\Repository\CardSetRepository;
use App\Repository\DeckRepository;
use App\Repository\GameRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/games')]
final class GameController extends AbstractController
{
    #[Route('', name: 'app_game_index', methods: ['GET'])]
    public function index(GameRepository $gameRepository, DeckRepository $deckRepository): Response
    {
        return $this->render('game/index.html.twig', [
            'games' => $gameRepository->findAllOrderedByName(),
            'cardSetCounts' => $gameRepository->countCardSetsGroupedByGame(),
            'cardCounts' => $gameRepository->countCardsGroupedByGame(),
            'deckCounts' => $deckRepository->countGroupedByGame(),
        ]);
    }

    /**
     * Opening a game's page is the most explicit choice of context there is, so it sets it
     * (§8.2): the cards and decks lists reached from here are already scoped to this game.
     */
    #[Route('/{id}', name: 'app_game_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(
        Game $game,
        CardSetRepository $cardSetRepository,
        DeckRepository $deckRepository,
        CurrentGame $currentGame,
        GameSessionService $sessions,
        GameSessionScreenService $screens,
        SimulationScreenService $simulations,
    ): Response {
        return $this->render('game/show.html.twig', [
            'game' => $currentGame->remember($game),
            'cardSets' => $cardSetRepository->findByGameOrderedByName($game),
            'deckCount' => $deckRepository->countByGame($game),
            // Un jeu « règlement seul » n'a pas de moteur : le bouton « jouer » ne s'affiche
            // pas plutôt que de mener à une page qui refuse ; ni pour un jeu dont les parties n'ont pas encore
            // d'écran (`GameSessionScreenlessInterface`, ADR 0686) — son API et sa commande restent ouvertes.
            'canPlay' => $sessions->supports($game) && $screens->hasScreen($game),
            'canSimulate' => $simulations->screen($game) !== null,
        ]);
    }
}
