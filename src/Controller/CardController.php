<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Card\Entity\Card;
use App\Core\Card\Query\CardCatalogService;
use App\Core\Card\Query\CardFilterChip;
use App\Core\Card\Query\CardListFilter;
use App\Core\Card\Query\CardListOptionsResolver;
use App\Core\Contract\CardCatalogInterface;
use App\Core\Game\Context\CurrentGame;
use App\Core\Game\Entity\Game;
use App\Repository\CardRepository;
use App\Repository\CardSetRepository;
use App\Repository\DeckRepository;
use App\Repository\GameRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/cards')]
final class CardController extends AbstractController
{
    /**
     * Cards collection, all games together, paginated. Like the decks view the criteria
     * live in the query string, so a filtered list is a shareable url — that is how the
     * game details page links here with one of its sets already selected
     * (`/cards?game=1&set=3`), no javascript involved.
     *
     * **A game whose plugin ships a card catalogue gets it** (`CardCatalogService`, ADR 0189):
     * its own filter, page, chips and filter bar, read from the same query string. A game
     * without one — and the cross-game list — keeps the path below. Nothing here names a
     * game: the service answers, or it does not.
     *
     * **On that path, a game chosen offers its own options only** (one-piece E1/4.5.1): its
     * sets, its decks, the domains and types its cards carry — and a criterion of the url it
     * does not have is set aside and said (`CardListOptionsResolver`).
     */
    #[Route('', name: 'app_card_index', methods: ['GET'])]
    public function index(
        Request $request,
        CardRepository $cardRepository,
        CardSetRepository $cardSetRepository,
        GameRepository $gameRepository,
        DeckRepository $deckRepository,
        CurrentGame $currentGame,
        CardCatalogService $cardCatalogService,
        CardListOptionsResolver $optionsResolver,
    ): Response {
        // The game comes from the url when it names one, from the session otherwise (§8.2).
        // It goes back **through the filter** rather than around it, so a game inherited from
        // the context produces the same removable chip and the same "N of 1181" counter as
        // one the reader picked here — an implicit filter has to look like a filter.
        $query = $currentGame->applyToQuery($request);
        $filter = CardListFilter::fromQuery($query);
        $cardSet = $filter->cardSetId !== null ? $cardSetRepository->find($filter->cardSetId) : null;
        $deck = $filter->deckId !== null ? $deckRepository->find($filter->deckId) : null;
        // A set names its game, and so does a deck: arriving by either link switches
        // the context to it.
        $game = $currentGame->remember(
            $this->resolveGame($filter, $gameRepository, $cardSet?->getGame(), $deck?->getGame()),
        );

        $catalog = $game !== null ? $cardCatalogService->catalog($game) : null;
        if ($catalog !== null) {
            return $this->renderCatalog($catalog, $game, $query, $request->query->getInt('page', 1));
        }

        $games = $gameRepository->findAllOrderedByName();
        $options = $optionsResolver->resolve($game, $filter, $query);
        $filter = $options->filter;
        $cardSetGroups = $options->cardSetGroups;
        $deckGroups = $options->deckGroups;
        $domains = $options->domains;
        $classificationGroups = $options->classificationGroups;

        return $this->render('card/index.html.twig', [
            'cards' => $cardRepository->search($filter),
            // Dénominateur du compteur d'en-tête : « 288 of 1181 » (§10.2). Sans le total
            // absolu, un chiffre seul ne dit pas si la liste est filtrée. C'est celui du jeu
            // AFFICHÉ, et celui de tous les jeux sur la liste inter-jeux.
            'total' => $cardRepository->count($game !== null ? ['game' => $game] : []),
            'filter' => $filter,
            // Les critères actifs en puces supprimables : la barre de filtres est repliée
            // par défaut, donc c'est la seule chose qui explique une liste courte (§10.2).
            'chips' => CardFilterChip::fromFilter($filter, [
                'game' => $this->labels($games),
                'set' => $this->labels(array_merge(...array_values($cardSetGroups) ?: [[]])),
                'deck' => $this->labels(array_merge(...array_values($deckGroups) ?: [[]])),
                'domain' => $this->labels($domains),
                'type' => $this->labels(array_merge(...array_values($classificationGroups) ?: [[]])),
            ]),
            // `game: 0` et non une url nue : sans paramètre, le jeu courant se réappliquerait
            // et « tout effacer » paraîtrait sans effet (cf. `CardFilterChip::without`).
            'clearQuery' => ['game' => 0],
            'filtersTemplate' => null,
            'filtersContext' => [],
            'game' => $game,
            // Un Set ou un deck écarté ne nomme plus l'en-tête : la liste ne le filtre pas.
            'cardSet' => isset($options->discarded['set']) ? null : $cardSet,
            'deck' => isset($options->discarded['deck']) ? null : $deck,
            'discarded' => $options->discarded,
            'games' => $games,
            'cardSetGroups' => $cardSetGroups,
            'deckGroups' => $deckGroups,
            'domains' => $domains,
            'classificationGroups' => $classificationGroups,
        ]);
    }

    /**
     * The list of a game that has its own catalogue: the same page, the same variable names
     * (`cards`, `total`, `filter`, `chips`), and the plugin's filter bar in place of the
     * default one — the only branch `card/index.html.twig` takes on them.
     *
     * The game is not a chip (its filter does not count it, 2.4), so « clear all » keeps it.
     *
     * @param array<string, mixed> $query
     */
    private function renderCatalog(CardCatalogInterface $catalog, Game $game, array $query, int $page): Response
    {
        $filter = $catalog->filter($query);

        return $this->render('card/index.html.twig', [
            'cards' => $catalog->page($game, $filter, max(1, $page)),
            'total' => $catalog->total($game, $filter),
            'filter' => $filter,
            'chips' => $catalog->chips($game, $filter),
            'clearQuery' => ['game' => $game->getId()],
            'filtersTemplate' => $catalog->filtersTemplate(),
            'filtersContext' => $catalog->filtersContext($game, $filter),
            'game' => $game,
            'cardSet' => null,
            'deck' => null,
        ]);
    }

    /**
     * `[id => nom]` d'une liste d'entités de vocabulaire, pour que `CardFilterChip` affiche
     * « Set : Origins » et non « Set : 3 ».
     *
     * @param array<int, object> $entities toute entité exposant `getId()` et `getName()`
     * @return array<int, string>
     */
    private function labels(array $entities): array
    {
        $labels = [];
        foreach ($entities as $entity) {
            $labels[(int) $entity->getId()] = (string) $entity->getName();
        }

        return $labels;
    }

    /**
     * A single card. The grid shows the printed image and nothing else, so this is where
     * everything a game has to say about a card is said — and *what* it says belongs to the
     * plugin, hence the delegated panel in `card/show.html.twig`.
     */
    #[Route('/{id}', name: 'app_card_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Card $card, CurrentGame $currentGame): Response
    {
        return $this->render('card/show.html.twig', [
            'card' => $card,
            // Opening a card is as explicit a choice of game as using the selector: the list
            // you go back to should be that game's, not the one you came from.
            'game' => $currentGame->remember($card->getGame()),
        ]);
    }

    /**
     * Le contenu de la modale de prévisualisation : un **fragment**, sans layout.
     *
     * Une route à part plutôt qu'un rendu de tous les aperçus dans la page : une fiche de
     * deck compte une soixantaine de cartes, et les pré-rendre toutes alourdirait chaque
     * chargement pour les zéro à trois qu'on ouvrira réellement.
     *
     * `show()` reste la page complète et la cible réelle du lien — la modale l'améliore,
     * elle ne la remplace pas (Ctrl+clic, clic milieu et JS désactivé y mènent toujours).
     */
    #[Route('/{id}/preview', name: 'app_card_preview', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function preview(Card $card): Response
    {
        return $this->render('card/_preview.html.twig', ['card' => $card]);
    }

    /**
     * Le même aperçu, désigné par l'identifiant du **corpus** et non par la clef primaire.
     *
     * Une seconde route et non un second gabarit : c'est `preview()` qui rend, à l'identique.
     * Elle existe parce qu'un snapshot de partie ne connaît pas les clefs primaires — un
     * `CardInstance` porte l'`originId` (`ogn-007a-298`), et rien d'autre. L'alternative
     * aurait été de faire porter à la vue de jeu une table de correspondance de la centaine
     * de cartes des deux decks, c'est-à-dire de rendre des données de référence dans un HTML
     * que `.agent/routing.md` veut réduit à l'identifiant de session et à l'URL d'état.
     *
     * L'identifiant est unique par jeu et non globalement : sans jeu courant, on prend la
     * première correspondance, ce qui est exact tant qu'un seul jeu a un corpus.
     */
    #[Route(
        '/origin/{originId}/preview',
        name: 'app_card_preview_by_origin',
        methods: ['GET'],
        requirements: ['originId' => '[A-Za-z0-9_.-]+'],
    )]
    public function previewByOrigin(string $originId, CardRepository $cardRepository): Response
    {
        $card = $cardRepository->findOneBy(['originId' => $originId]);
        if ($card === null) {
            throw $this->createNotFoundException(sprintf('No card has origin id "%s".', $originId));
        }

        return $this->render('card/_preview.html.twig', ['card' => $card]);
    }

    /**
     * The game the list is currently scoped to, if any — it names itself in the heading,
     * and a cross-game list has none to name.
     *
     * A set implies its game, so arriving from a set link is enough even when the `game`
     * parameter was left out of the url — **and a deck implies its own** (task-103), which is
     * how the deck sheet's "Browse this deck's cards" button lands on a list that names the
     * right game in its heading.
     *
     * A `game` that CONTRADICTS the deck or the set wins: the deck or set of another game is set
     * aside and said above the bar (`CardListOptionsResolver`, one-piece E1/4.5.1) — the §10.2
     * contract, never an empty list without a reason, kept by saying it rather than by an empty
     * grid under two chips.
     */
    private function resolveGame(
        CardListFilter $filter,
        GameRepository $gameRepository,
        ?Game $fromCardSet,
        ?Game $fromDeck,
    ): ?Game {
        if ($filter->gameId === null) {
            return $fromCardSet ?? $fromDeck;
        }

        return $gameRepository->find($filter->gameId);
    }
}
