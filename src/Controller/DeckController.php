<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Card\Query\CardCatalogService;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Health\DeckAnalysisFreshness;
use App\Core\Deck\Query\DeckAnalysisSummary;
use App\Core\Deck\Query\DeckListFilter;
use App\Core\Deck\Service\DeckAnalyseService;
use App\Core\Deck\Service\DeckBuilderService;
use App\Core\Deck\Service\DeckChainsService;
use App\Core\Deck\Service\DeckLegalityService;
use App\Core\Deck\Service\DeckSheetService;
use App\Core\Game\Context\CurrentGame;
use App\Core\Game\Entity\Classification;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Query\Kpi\RiftboundKpiPage;
use App\Plugin\Riftbound\Query\RiftboundCatalogFilter;
use App\Plugin\Riftbound\Query\RiftboundMechanicVocabulary;
use App\Repository\CardSetRepository;
use App\Repository\ClassificationRepository;
use App\Repository\DeckAnalyseRepository;
use App\Repository\DeckCardRepository;
use App\Repository\DeckRepository;
use App\Repository\DomainRepository;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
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
     * Le jeu du constructeur PAR DÉFAUT — voir `build()`. Un autre jeu a un constructeur s'il en fournit un
     * (`DeckBuilderInterface`, ADR 0197), sinon il n'en a pas.
     */
    private const BUILDABLE_GAME = 'riftbound';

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
        DeckAnalysisFreshness $freshness,
        DeckBuilderService $builders,
    ): Response {
        // Same contract as the cards list: the url wins, the session fills in, and the
        // resolved game goes through the filter so it stays visible as a criterion (§8.2).
        $currentGameEntity = $currentGame->apply($request);

        $filter = DeckListFilter::fromQuery(
            $currentGameEntity?->getId(),
            $request->query->get('q'),
            $request->query->get('ownership'),
            $request->query->get('sort'),
            $request->query->get('analysis'),
            $request->query->get('page'),
            $request->query->get('per'),
        );

        // Le relevé n'est fait que s'il est demandé : il coûte deux requêtes de plus, pour un
        // critère qui n'est actif que quand on arrive depuis la ligne de santé de l'accueil.
        $decks = $deckRepository->search($filter, $this->deckIdsMatching($filter, $freshness));
        $games = $gameRepository->findAllOrderedByName();

        return $this->render('deck/index.html.twig', [
            'decks' => $decks,
            // Les sections de la page affichée seulement, jamais de toute la liste.
            'summaries' => $deckCardRepository->summarizeDecks($decks->items),
            'games' => $games,
            'filter' => $filter,
            // Null on a cross-game list — a state this page legitimately has, and the one the
            // selector renders as "All games".
            'game' => $currentGameEntity,
            // « New deck » crée un deck du jeu courant quand il a un constructeur, celui par défaut sans jeu
            // courant : l'offrir sur la liste d'un jeu qui n'en a pas ne mènerait qu'à un 404 (ADR 0197).
            'buildable' => $currentGameEntity === null || $this->hasBuilder($currentGameEntity, $builders),
            // Le lien « Build » d'une ligne suit la même règle, par le jeu du deck.
            'buildableGameIds' => array_values(array_map(
                static fn (Game $game): ?int => $game->getId(),
                array_filter($games, fn (Game $game): bool => $this->hasBuilder($game, $builders)),
            )),
        ]);
    }

    /** Ce jeu a-t-il un constructeur : celui par défaut, ou le sien (ADR 0197) ? */
    private function hasBuilder(?Game $game, DeckBuilderService $builders): bool
    {
        return $game?->getSlug() === self::BUILDABLE_GAME || $builders->supports($game);
    }

    /**
     * Les ids que le critère d'analyse retient, ou `null` quand il n'y en a pas.
     *
     * `null` et `[]` disent deux choses opposées et le repository les traite comme telles :
     * pas de critère, contre un critère qui ne retient rien. Rendre `[]` dans les deux cas
     * afficherait une liste vide dès qu'on ne filtre pas.
     *
     * @return int[]|null
     */
    private function deckIdsMatching(DeckListFilter $filter, DeckAnalysisFreshness $freshness): ?array
    {
        if (!$filter->needsFreshnessSurvey()) {
            return null;
        }

        $survey = $freshness->survey();

        return $filter->analysis === DeckListFilter::ANALYSIS_MISSING
            ? $survey->unanalysedDeckIds
            : $survey->outdatedDeckIds();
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
        DeckLegalityService $legality,
        DeckAnalyseService $analyser,
        CardCatalogService $catalogs,
        CurrentGame $currentGame,
        RiftboundKpiPage $page,
        DeckBuilderService $builders,
        DeckSheetService $sheets,
    ): Response {
        $sections = $deckCardRepository->findByDeckGroupedBySection($deck);
        // `null` quand le jeu n'a pas de fournisseur : la page dit « ce jeu ne sait pas juger »,
        // jamais une checklist vide qui se lirait « légal » (ADR 0194).
        $provider = $legality->provider($deck->getGame());
        // Savoir analyser un deck ne donne pas un écran pour le montrer : seule la page de Riftbound lit une analyse
        // stockée, et celle d'un autre jeu y rendrait un résumé vide (one-piece E3/4.1, ADR 0204).
        $shown = $page->supports($deck->getGame()) && $analyser->supports($deck);
        $analysis = $shown ? $analyseRepository->findLatestByDeck($deck) : null;
        $view = $request->query->get('view');

        return $this->render('deck/show.html.twig', [
            'deck' => $deck,
            // Opening a deck sets the context, like opening a card does.
            'game' => $currentGame->remember($deck->getGame()),
            'sections' => $sections,
            'legality' => $provider?->checks($deck, $sections),
            // Pas d'analyse = pas de colonne inventée : la vue affiche l'état « jamais
            // analysé » avec la commande, comme l'impose §14.3 pour un artefact absent.
            'analysis' => $analysis !== null ? DeckAnalysisSummary::fromAnalysis($analysis) : null,
            // Un jeu sans page d'analyse n'offre ni « Analyse complète » ni « jamais analysé », qu'il sache ou non
            // analyser un deck : le lien mènerait à un 404 (one-piece E2/5.1, E3/4.1).
            'analysable' => $shown,
            // Le critère `deck` de `/cards` n'est lu que par la liste commune : la branche d'un catalogue de
            // plugin le perd (`CardController::renderCatalog()`), et « Browse this deck's cards » y montrerait
            // tout le corpus. Aucun contrat ne dit encore qu'un catalogue le lit (one-piece E2/5.1).
            'browsable' => $deck->getGame() !== null && $catalogs->catalog($deck->getGame()) === null,
            // « Edit » suit la règle du lien « Build » de la liste, par le jeu du deck : un jeu sans constructeur
            // n'offre pas de lien vers un 404 (ADR 0623). Un deck importé s'y ouvre en lecture seule.
            'editable' => $this->hasBuilder($deck->getGame(), $builders),
            'view' => in_array($view, self::VIEWS, true) ? $view : self::VIEWS[0],
            // Les morceaux que le jeu du deck dépose dans cette fiche, `null` sans fournisseur : la fiche reste alors
            // à l'octet celle d'avant le contrat (ADR 0634).
            'sheet' => $sheets->pieces($deck),
        ]);
    }

    /**
     * Crée un brouillon vide et ouvre le builder dessus.
     *
     * **`POST` et non `GET`**, contrairement au `/decks/new` de la spécification : une route
     * qui écrit en base ne peut pas être un `GET`, que les navigateurs déclenchent au
     * préchargement d'un lien et que n'importe quel crawler suivrait. Le lien qui y mène est
     * donc un petit formulaire, pas un `<a>`.
     *
     * Le deck naît **avec un propriétaire** : c'est ce qui le distingue des seize listes
     * préconstruites, qu'aucune écriture ne doit atteindre (`Deck::$imported`).
     *
     * **Le jeu du brouillon est le jeu courant quand il a son propre constructeur** (`DeckBuilderInterface`,
     * ADR 0197) ; sans jeu courant, ou sous le jeu du constructeur par défaut, c'est ce dernier, comme avant.
     * Un jeu courant sans constructeur répond 404 : le brouillon serait d'un jeu que personne n'a choisi.
     */
    #[Route('/new', name: 'app_deck_new', methods: ['POST'])]
    public function create(
        Request $request,
        GameRepository $gameRepository,
        EntityManagerInterface $entityManager,
        CurrentGame $currentGame,
        DeckBuilderService $builders,
    ): Response {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        $current = $currentGame->get();
        if ($current !== null && !$this->hasBuilder($current, $builders)) {
            throw $this->createNotFoundException(sprintf('No deck builder for "%s".', $current->getSlug()));
        }

        $game = $builders->supports($current)
            ? $current
            : $gameRepository->findOneBy(['slug' => self::BUILDABLE_GAME]);
        if ($game === null) {
            throw $this->createNotFoundException('No Riftbound game — run `make db` first.');
        }

        $deck = new Deck();
        $deck->setName($this->draftName($request));
        $deck->setGame($game);
        $deck->setOwner($user);

        $entityManager->persist($deck);
        $entityManager->flush();

        $currentGame->remember($game);

        return $this->redirectToRoute('app_deck_build', ['id' => $deck->getId()]);
    }

    /** Un nom donné, sinon un nom neutre : un deck sans nom ne se retrouve pas dans une liste. */
    private function draftName(Request $request): string
    {
        $name = trim((string) $request->request->get('name', ''));

        return $name !== '' ? mb_substr($name, 0, 255) : 'New deck';
    }

    /**
     * Deck builder — `docs/getdesign.md` §8.1, archétype composite : un catalogue à gauche,
     * l'objet en cours d'édition à droite.
     *
     * **Le jeu n'est pas un segment d'url**, contrairement au `/{game}/decks/{id}/build` que
     * la spécification proposait : `.agent/routing.md` en fait une affaire de session et de
     * query string, et il est de toute façon plus sûr de le lire sur le deck — un deck *a*
     * un jeu, il ne le choisit pas.
     *
     * La coque est volontairement vide de cartes : tout ce que l'écran affiche est chargé en
     * async par `public/js/deckbuilder/`. Ce qui est rendu ici, ce sont les **vocabulaires
     * fermés** (domaines, types, sets) dont les boutons-bascule ont besoin, et les
     * `<template>` que le JS clone — jamais du HTML construit par concaténation.
     *
     * **Un jeu qui a son propre constructeur** (`DeckBuilderInterface`, ADR 0197) rend le gabarit et le contexte
     * de son fournisseur ; ce qui suit est le chemin par défaut, inchangé. Un deck importé s'ouvre comme sous
     * le chemin par défaut : l'écran se rend, et c'est l'écriture qui est refusée.
     */
    #[Route('/{id}/build', name: 'app_deck_build', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function build(
        Deck $deck,
        CardSetRepository $cardSetRepository,
        DomainRepository $domainRepository,
        ClassificationRepository $classificationRepository,
        CurrentGame $currentGame,
        RiftboundMechanicVocabulary $mechanicVocabulary,
        DeckBuilderService $builders,
    ): Response {
        $game = $deck->getGame();

        $builder = $builders->builder($game);
        if ($builder !== null) {
            return $this->render($builder->template(), [
                'deck' => $deck,
                'game' => $currentGame->remember($game),
            ] + $builder->context($deck));
        }

        // Un seul plugin sert un catalogue aujourd'hui, et l'écran le dit plutôt que de
        // rendre une coque qui resterait vide sans expliquer pourquoi (`.agent/plugin.md`).
        if ($game === null || $game->getSlug() !== self::BUILDABLE_GAME) {
            throw $this->createNotFoundException(
                sprintf('No deck builder for "%s" yet.', $game?->getSlug() ?? 'unknown game'),
            );
        }

        // Le vocabulaire du jeu du deck, et de lui seul (ADR 0512) : un type d'un autre jeu n'est pas un bouton ici.
        $classifications = $classificationRepository->findByGameGroupedByCategory($game);

        return $this->render('deck/build.html.twig', [
            'deck' => $deck,
            'game' => $currentGame->remember($game),
            'domains' => $domainRepository->findAllOrdered(),
            // Seuls les types de carte alimentent les boutons-bascule : les super-types et
            // les 200 tags ne sont pas un groupe de six valeurs fermées (`getdesign.md`
            // §10.2), ils demanderaient un autre contrôle.
            'cardTypes' => $classifications[Classification::CATEGORY_CARD_TYPE] ?? [],
            'cardSets' => $cardSetRepository->findBy(['game' => $game], ['name' => 'ASC']),
            'costCeiling' => RiftboundCatalogFilter::COST_CEILING,
            // Les valeurs que l'index d'interactions publie, libellées par les dictionnaires du plugin (task-234) :
            // vides sur un clone frais, et l'écran ne rend alors pas le sélecteur.
            'mechanics' => $mechanicVocabulary->options(),
        ]);
    }

    /**
     * Analyse complète — les vingt-sept KPI, groupés par famille (`getdesign.md` §12.7).
     *
     * **Une page et non un tiroir**, et c'est le point tranché avant tous les autres : vingt-
     * sept KPI dans un offcanvas de 560 px sont illisibles, tandis qu'une page qu'il faut
     * ouvrir pour vérifier une seule probabilité fait perdre le contexte du deck. Les deux
     * existent donc avec des périmètres disjoints — ici, le parcours des vingt-sept.
     *
     * **Rien n'est recalculé.** La page rend la dernière analyse stockée telle qu'elle a été
     * produite, avec les paramètres qui l'ont produite : c'est ce qui rend le déterminisme
     * vérifiable, et c'est aussi pourquoi un `GET` peut la servir sans effet de bord. Le
     * recalcul reste l'affaire de `POST /api/decks/{id}/analysis`.
     *
     * Jamais analysé n'est pas une erreur mais l'état d'un deck qu'on vient de créer : le
     * gabarit affiche la commande à lancer, comme §14.3 l'impose pour un artefact absent.
     *
     * <a id="chaines"></a>
     * **La section « Chaînes » ne dépend pas de cette analyse stockée**, et c'est pourquoi elle
     * est rendue même sans elle : une chaîne se dérive de la liste et de l'index d'interactions,
     * pas des vingt-sept KPI. Le gabarit ne reçoit qu'un booléen — un jeu « règlement seul » n'a
     * ni corpus ni index, donc la section n'est pas rendue du tout plutôt que rendue vide, ce qui
     * se lirait comme un deck sans chaîne.
     */
    #[Route('/{id}/analyse', name: 'app_deck_analyse', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function analyse(
        Deck $deck,
        DeckAnalyseRepository $analyseRepository,
        RiftboundKpiPage $page,
        CurrentGame $currentGame,
        DeckChainsService $chains,
        DeckAnalyseService $analyser,
    ): Response {
        // La page lit les colonnes nommées de Riftbound : l'analyse qu'un autre jeu SAIT produire y serait une page à
        // moitié vide (one-piece E3/4.1), d'où un 404, comme le constructeur d'un jeu qui n'en a pas. Un jeu sans
        // analyseur n'a aucune analyse stockée à mal lire, et garde la page « jamais analysé » d'avant.
        if ($analyser->supports($deck) && !$page->supports($deck->getGame())) {
            throw $this->createNotFoundException(
                sprintf('No analysis page for "%s" yet.', $deck->getGame()?->getSlug() ?? 'unknown game'),
            );
        }

        $analysis = $analyseRepository->findLatestByDeck($deck);

        return $this->render('deck/analyse.html.twig', [
            'deck' => $deck,
            'game' => $currentGame->remember($deck->getGame()),
            'analysis' => $analysis,
            // Périmée dès que le deck a bougé depuis le calcul. Des chiffres légèrement
            // anciens et **marqués comme tels** valent mieux qu'un trou (§6.1).
            'stale' => $analysis !== null && $analysis->getDeckRevision() !== $deck->getRevision(),
            'page' => $analysis === null ? null : $page->build($analysis),
            'hasChains' => $chains->supports($deck),
        ]);
    }
}
