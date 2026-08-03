<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Contract\DeckLegalityInterface;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Query\DeckAnalysisSummary;
use App\Core\Deck\Query\DeckListFilter;
use App\Core\Game\Context\CurrentGame;
use App\Repository\DeckAnalyseRepository;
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
    /** Les trois vues de la composition (§12.3) ; la première est la vue par défaut. */
    private const VIEWS = ['list', 'grid', 'text'];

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
        CurrentGame $currentGame,
    ): Response {
        // Same contract as the cards list: the url wins, the session fills in, and the
        // resolved game goes through the filter so it stays visible as a criterion (§8.2).
        $currentGameEntity = $currentGame->apply($request);

        $filter = DeckListFilter::fromQuery(
            $currentGameEntity?->getId(),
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
            // Null on a cross-game list — a state this page legitimately has, and the one the
            // selector renders as "All games".
            'game' => $currentGameEntity,
        ]);
    }

    /**
     * Fiche de deck — archétype B, `docs/getdesign.md` §12.3 : l'écran de travail principal.
     *
     * The shell is shared by every game; how a card is displayed is not, so the card list
     * itself is delegated to `templates/deck/{game slug}/cards.html.twig` and only falls
     * back to the generic one when the plugin ships no template. See `deck/show.html.twig`.
     *
     * La vue (grille / liste / texte) est dans la query string et non en session : §12.3 en
     * fait trois usages distincts — parcourir, vérifier, réimporter — et une url qui porte
     * la vue Texte est un export partageable.
     */
    #[Route('/{id}', name: 'app_deck_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(
        Deck $deck,
        Request $request,
        DeckCardRepository $deckCardRepository,
        DeckAnalyseRepository $analyseRepository,
        DeckLegalityInterface $legality,
        CurrentGame $currentGame,
    ): Response {
        $sections = $deckCardRepository->findByDeckGroupedBySection($deck);
        $analysis = $analyseRepository->findLatestByDeck($deck);
        $view = $request->query->get('view');

        return $this->render('deck/show.html.twig', [
            'deck' => $deck,
            // Opening a deck sets the context, like opening a card does.
            'game' => $currentGame->remember($deck->getGame()),
            'sections' => $sections,
            'legality' => $legality->checks($deck, $sections),
            // Pas d'analyse = pas de colonne inventée : la vue affiche l'état « jamais
            // analysé » avec la commande, comme l'impose §14.3 pour un artefact absent.
            'analysis' => $analysis !== null ? DeckAnalysisSummary::fromAnalysis($analysis) : null,
            'view' => in_array($view, self::VIEWS, true) ? $view : self::VIEWS[0],
        ]);
    }
}
