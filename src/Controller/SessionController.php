<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Game\Context\CurrentGame;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Query\SessionListFilter;
use App\Core\Session\SeatBehaviour;
use App\Core\Session\Service\GameSessionScreenService;
use App\Core\Session\Service\GameSessionService;
use App\Core\Session\Service\PlayableDecks;
use App\Repository\DeckRepository;
use App\Repository\GameRepository;
use App\Repository\GameSessionRepository;
use App\Repository\GameSnapshotRepository;
use App\User\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Twig\Environment;

/**
 * Les écrans de partie : parcourir les manches jouées, en ouvrir une, puis la jouer.
 *
 * **Thin shell, comme le reste** (`.agent/routing.md`) : le formulaire est du HTML servi une
 * fois, et tout ce qui bouge passe par `POST /api/sessions`. Le contrôleur ne fournit que ce
 * qu'un formulaire ne peut pas deviner — les decks du jeu et la liste fermée des comportements
 * que ce jeu propose à un siège CPU.
 *
 * Il ne nomme aucun jeu : `GameSessionService::supports()` répond si celui-là sait démarrer une
 * partie, et deux des trois jeux chargés ici ne le savent pas — ils n'ont qu'un règlement.
 * Proposer un bouton « jouer » à ces deux-là serait un mensonge, donc l'écran répond 404.
 *
 * <a id="tout-derriere-le-compte"></a>
 * **Les trois écrans demandent un compte** (décision Raulnet, 2026-08-16 soir), et c'est un
 * REVIREMENT : la liste et la vue de partie étaient ouvertes aux anonymes au motif qu'« une partie
 * jouée est un résultat de mesure, et ce projet publie ses mesures ». Ce qui a changé est ce que
 * ces écrans sont devenus en reprenant le plateau — la vue de partie est un **écran de jeu**, avec
 * ses gestes, sa main et son retour arrière, pas la publication d'un résultat. Publier une mesure
 * reste un objectif ; ce n'est simplement pas le travail de ces pages-là, et le faire faire à un
 * écran de jeu donnait une porte ouverte sans lecteur.
 *
 * Le refus prend ici la forme d'un `IsGranted` — donc une redirection vers `/login` par le point
 * d'entrée du pare-feu `form_login` —, exactement comme l'écran de création. C'est ce qu'on veut
 * d'un écran HTML, là où les routes JSON du même bloc écrivent leur `401` à la main
 * (`.agent/routing.md`).
 */
#[IsGranted('ROLE_USER')]
final class SessionController extends AbstractController
{
    public function __construct(
        private readonly DeckRepository $decks,
        private readonly GameSessionService $sessions,
        private readonly PlayableDecks $playable,
        private readonly Environment $twig,
        private readonly GameSessionScreenService $screens,
    ) {
    }

    /**
     * La collection des parties — toutes, tous jeux confondus, et filtrable.
     *
     * **Elle demande un compte comme le reste du bloc** (voir
     * « [tout derrière le compte](#tout-derriere-le-compte) ») : c'est la porte d'entrée des écrans
     * de jeu, et la laisser ouverte pendant que les deux autres se ferment n'aurait donné qu'un
     * catalogue de liens vers `/login`.
     *
     * **Ce qui n'a pas changé est ce qu'elle montre.** Elle liste toujours TOUTES les parties, y
     * compris celles des autres comptes : le filtre `?user=` est un critère, jamais une garde — se
     * connecter ouvre la porte, ça ne restreint pas la vue derrière.
     *
     * Elle liste aussi les parties de `{jeu}:game:init`, qui n'ont pas de joueur : les cacher
     * ferait de la liste une vue partielle sans le dire, alors que le filtre « joueur » les écarte
     * quand on ne les veut pas. C'est la même règle que les decks préconstruits.
     */
    #[Route('/sessions', name: 'app_session_index', methods: ['GET'])]
    public function index(
        Request $request,
        GameSessionRepository $sessionRepository,
        GameSnapshotRepository $snapshotRepository,
        GameRepository $gameRepository,
        CurrentGame $currentGame,
    ): Response {
        // Même contrat que les listes de cartes et de decks : l'URL l'emporte, la session comble,
        // et le jeu résolu repasse par l'objet de filtre pour rester visible comme critère (§8.2).
        $game = $currentGame->apply($request);

        $filter = SessionListFilter::fromQuery(
            $game?->getId(),
            $request->query->get('status'),
            $request->query->get('players'),
            $request->query->get('user'),
            $request->query->get('sort'),
            $request->query->get('page'),
        );

        $page = $sessionRepository->search($filter);

        return $this->render('session/index.html.twig', [
            'page' => $page,
            // Une requête pour toute la page : `session.snapshots|length` dans le gabarit
            // chargerait la collection de chaque ligne, payloads JSON compris, pour n'en compter
            // que le nombre. Même geste que `summarizeDecks()` sur la liste des decks.
            'snapshotCounts' => $snapshotRepository->countBySessions($page->items),
            'games' => $gameRepository->findAllOrderedByName(),
            'players' => $sessionRepository->playersHoldingSeats(),
            'filter' => $filter,
            // Null sur une liste inter-jeux — un état que cette page a légitimement, et celui que
            // le sélecteur rend en « All games ».
            'game' => $game,
            // « New game » s'offre sauf pour un jeu dont les parties n'ont pas encore d'écran (ADR 0686).
            'canCreate' => $game === null || $this->screens->hasScreen($game),
            'behaviourLabels' => $this->behaviourLabelsOf($page->items),
        ]);
    }

    /**
     * Le LIBELLÉ de chaque comportement que le plugin offre, par jeu — ce que la colonne des sièges
     * écrit à la place de l'identifiant (ADR 0105).
     *
     * Par jeu et non à plat : `game_session_seats.behaviour` est un identifiant du PLUGIN, et deux
     * jeux pourraient nommer pareil deux choses différentes. Un identifiant que la liste courante
     * ne porte plus (un profil retiré depuis la partie) garde son identifiant brut à l'écran —
     * il est vrai, et c'est tout ce qu'on sait de lui.
     *
     * @param iterable<GameSession> $sessions
     *
     * @return array<int, array<string, string>>
     */
    private function behaviourLabelsOf(iterable $sessions): array
    {
        $labels = [];
        foreach ($sessions as $session) {
            $game = $session->getGame();
            $gameId = $game?->getId();
            if ($game === null || $gameId === null || isset($labels[$gameId]) || !$this->sessions->supports($game)) {
                continue;
            }

            $labels[$gameId] = [];
            foreach ($this->sessions->seatBehaviours($game) as $behaviour) {
                $labels[$gameId][$behaviour->id] = $behaviour->label;
            }
        }

        return $labels;
    }

    /**
     * L'écran de création : deux sièges, qui les contrôle, avec quelle liste — et, pour un siège
     * CPU, quel comportement parmi ceux que le plugin offre (ADR 0105).
     *
     * Ouvrir cet écran fixe le jeu courant, exactement comme la fiche du jeu (§8.2) : on ne
     * démarre pas une partie « tous jeux confondus ».
     *
     * **Il faut être connecté**, et la raison n'est pas la protection d'une écriture : un siège
     * humain est rattaché à un compte (`GameSessionSeat::$user`), donc une partie créée par un
     * anonyme aurait un joueur que rien ne nomme. Le refus est ici *et* sur la route API, qui est
     * la seule à réellement écrire — celui-ci évite seulement de faire remplir un formulaire qui
     * sera refusé à l'envoi.
     *
     * **Un jeu dont les parties n'ont pas encore d'écran** (`GameSessionScreenlessInterface`, ADR 0686) répond aussi
     * `404`, avec un message qui le dit : il sait démarrer une partie, par sa commande ou par `POST /api/sessions`,
     * mais aucune page ne la montrerait.
     *
     * L'`IsGranted` qui le refuse est désormais celui de la CLASSE (voir
     * « [tout derrière le compte](#tout-derriere-le-compte) ») : cette route était la première à le
     * porter, elle est maintenant la troisième à en dépendre, et le dupliquer ici laisserait croire
     * qu'elle se protège autrement que ses deux voisines.
     */
    #[Route('/games/{id}/sessions/new', name: 'app_session_new', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function new(Game $game, CurrentGame $currentGame): Response
    {
        if (!$this->sessions->supports($game)) {
            throw new NotFoundHttpException(sprintf(
                '%s has a rulebook but no game engine yet — no session can be started.',
                (string) $game->getName(),
            ));
        }
        if (!$this->screens->hasScreen($game)) {
            throw new NotFoundHttpException(sprintf(
                '%s games have no game screen yet — start one with its game:init command or POST /api/sessions.',
                (string) $game->getName(),
            ));
        }

        return $this->render('session/new.html.twig', [
            'game' => $currentGame->remember($game),
            'decks' => $this->decks->findByGameOrderedByName($game),
            // Les decks que ce compte peut présenter et dont la checklist ne porte aucun `fail` — `null` pour un jeu
            // qui ne sait pas juger un deck. Le gabarit commun ne s'en sert pas : c'est le gabarit d'un jeu qui
            // choisit de les offrir (`session/{slug}/_seat_deck.html.twig`, one-piece E6/4.1).
            'playableDecks' => $this->playable->of($game, $this->viewer()),
            // La LISTE que le plugin offre, et son défaut présélectionné (ADR 0105) : l'écran ne
            // propose que ce que `POST /api/sessions` accepte, et le serveur refuse en `422` tout
            // identifiant qui n'y est pas — le client choisit, il n'invente rien.
            'behaviours' => $this->sessions->seatBehaviours($game),
            'defaultBehaviour' => $this->defaultBehaviourOf($game),
        ]);
    }

    /**
     * Le comportement par défaut, décrit — ou `null` si le plugin ne le déclare pas parmi les siens.
     *
     * Le repli est silencieux à dessein : l'identifiant seul (`deck_plan`) n'apprend rien à qui lit
     * l'écran, alors qu'une ligne vide se remarque et se corrige. Un identifiant sans description
     * serait la pire des trois options — vrai, affiché, et illisible.
     */
    private function defaultBehaviourOf(Game $game): ?SeatBehaviour
    {
        $default = $this->sessions->defaultSeatBehaviour($game);
        foreach ($this->sessions->seatBehaviours($game) as $behaviour) {
            if ($behaviour->id === $default) {
                return $behaviour;
            }
        }

        return null;
    }

    /**
     * La vue de jeu : **un plateau vide et rien d'autre**.
     *
     * Aucun état n'est rendu ici, volontairement. Le premier geste du JS est d'appeler
     * `GET /api/sessions/{id}/state`, et c'est le seul chemin par lequel un état atteint
     * l'écran — y compris à l'ouverture. Servir l'état dans le HTML puis le rafraîchir en
     * JSON donnerait deux sérialisations du même plateau, dont une seule serait éprouvée.
     *
     * Ce que le shell porte est donc le strict nécessaire pour que le premier appel parte :
     * l'identifiant de la session, et l'URL à appeler.
     *
     * **Elle demande un compte** (voir « [tout derrière le compte](#tout-derriere-le-compte) »), et
     * c'est celle des trois pour qui le revirement se justifie tout seul : ce n'est pas la
     * publication d'une manche, c'est l'écran où on la joue — la main, le glisser-déposer, le
     * retour arrière. Servir ce shell à un anonyme lui donnait un plateau dont chaque geste allait
     * se faire refuser par l'API, et la projection lui répond de toute façon comme à un spectateur.
     */
    #[Route('/sessions/{id}', name: 'app_session_play', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function play(GameSession $session, CurrentGame $currentGame): Response
    {
        $game = $session->getGame();
        if ($game === null) {
            throw new NotFoundHttpException('This session is attached to no game.');
        }

        return $this->render($this->playTemplateOf($game), [
            'game' => $currentGame->remember($game),
            'session' => $session,
        ]);
    }

    /**
     * Le gabarit de la vue de jeu : celui du jeu s'il en a un (`session/{slug}/play.html.twig`), le plateau commun
     * sinon — la convention par slug avec repli que les gabarits de `/cards` et `/decks` suivent déjà
     * (`include(['deck/' ~ game.slug ~ '/…', 'deck/_default/…'])`), tenue ici parce qu'un contrôleur choisit le
     * gabarit de page entière. Riftbound n'en a pas à lui et garde `session/play.html.twig` (one-piece E6/4.1).
     */
    private function playTemplateOf(Game $game): string
    {
        $own = sprintf('session/%s/play.html.twig', (string) $game->getSlug());

        return $this->twig->getLoader()->exists($own) ? $own : 'session/play.html.twig';
    }

    private function viewer(): ?User
    {
        $user = $this->getUser();

        return $user instanceof User ? $user : null;
    }
}
