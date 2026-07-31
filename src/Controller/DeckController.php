<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Query\DeckListFilter;
use App\Repository\DeckCardRepository;
use App\Repository\DeckRepository;
use App\Repository\GameRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/decks')]
final class DeckController extends AbstractController
{
    /**
     * Decks collection, all games together. The filters are read from the query string,
     * so a filtered list is a shareable url — that is how the game details page links
     * here with its own game already selected (`/decks?game=1`).
     */
    #[Route('', name: 'app_deck_index', methods: ['GET'])]
    public function index(
        Request $request,
        DeckRepository $deckRepository,
        DeckCardRepository $deckCardRepository,
        GameRepository $gameRepository,
    ): Response {
        $filter = DeckListFilter::fromQuery(
            $request->query->get('game'),
            $request->query->get('q'),
            $request->query->get('ownership'),
            $request->query->get('sort'),
        );

        $decks = $deckRepository->search($filter);

        return $this->render('deck/index.html.twig', [
            'decks' => $decks,
            'summaries' => $deckCardRepository->summarizeDecks($decks),
            'games' => $gameRepository->findAllOrderedByName(),
            'filter' => $filter,
        ]);
    }

    /**
     * The shell is shared by every game; how a card is displayed is not, so the card list
     * itself is delegated to `templates/deck/{game slug}/cards.html.twig` and only falls
     * back to the generic one when the plugin ships no template. See `deck/show.html.twig`.
     */
    #[Route('/{id}', name: 'app_deck_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Deck $deck, DeckCardRepository $deckCardRepository): Response
    {
        return $this->render('deck/show.html.twig', [
            'deck' => $deck,
            'game' => $deck->getGame(),
            'sections' => $deckCardRepository->findByDeckGroupedBySection($deck),
        ]);
    }
}
