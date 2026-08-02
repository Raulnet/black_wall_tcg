<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Contract\PipelineHealthInterface;
use App\Repository\CardRepository;
use App\Repository\CardSetRepository;
use App\Repository\DeckRepository;
use App\Repository\GameRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    /**
     * Écran d'accueil, archétype G (`docs/getdesign.md` §8.4) — une console, pas une page
     * d'atterrissage : « la seule personne qui ouvre cet écran est celle qui l'a construit,
     * et elle l'ouvre pour reprendre un travail ».
     *
     * D'où la nature des données ci-dessous : **que des chiffres réels, tous menant à leur
     * source**. Le bandeau n'a droit à ses 260 px que parce qu'il porte de l'état ; s'il ne
     * portait qu'un titre et un bouton, ce serait le jumbotron que §8.4 remplace.
     */
    #[Route('/', name: 'app_home')]
    public function index(
        CardRepository $cardRepository,
        CardSetRepository $cardSetRepository,
        DeckRepository $deckRepository,
        GameRepository $gameRepository,
        PipelineHealthInterface $pipelineHealth,
    ): Response {
        $games = $gameRepository->findAllOrderedByName();

        return $this->render('home/index.html.twig', [
            // Un seul jeu chargé : c'est le contexte de l'écran. Plusieurs : l'accueil ne
            // choisit pas à la place de l'utilisateur et n'affiche aucun jeu courant.
            'game' => count($games) === 1 ? $games[0] : null,
            'cardCount' => $cardRepository->count([]),
            'cardSetCount' => count($cardSetRepository->findAll()),
            'deckCount' => array_sum($deckRepository->countGroupedByGame()),
            'analysedDeckCount' => $deckRepository->countAnalysed(),
            'recentDecks' => $deckRepository->findRecentlyAnalysed(4),
            'health' => $pipelineHealth->checks(),
        ]);
    }
}
