<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Game\Context\CurrentGame;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Service\GameSessionService;
use App\Repository\DeckRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Les écrans de partie : ouvrir une manche, puis la jouer.
 *
 * **Thin shell, comme le reste** (`.agent/routing.md`) : le formulaire est du HTML servi une
 * fois, et tout ce qui bouge passe par `POST /api/sessions`. Le contrôleur ne fournit que ce
 * qu'un formulaire ne peut pas deviner — les decks du jeu et la liste fermée des comportements
 * que ce jeu propose à un siège CPU.
 *
 * Il ne nomme aucun jeu : `GameSessionService::supports()` répond si celui-là sait démarrer une
 * partie, et deux des trois jeux chargés ici ne le savent pas — ils n'ont qu'un règlement.
 * Proposer un bouton « jouer » à ces deux-là serait un mensonge, donc l'écran répond 404.
 */
final class SessionController extends AbstractController
{
    public function __construct(
        private readonly DeckRepository $decks,
        private readonly GameSessionService $sessions,
    ) {
    }

    /**
     * L'écran de création : deux sièges, qui les contrôle, avec quelle liste.
     *
     * Ouvrir cet écran fixe le jeu courant, exactement comme la fiche du jeu (§8.2) : on ne
     * démarre pas une partie « tous jeux confondus ».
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

        return $this->render('session/new.html.twig', [
            'game' => $currentGame->remember($game),
            'decks' => $this->decks->findByGameOrderedByName($game),
            'behaviours' => $this->sessions->seatBehaviours($game),
        ]);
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
     */
    #[Route('/sessions/{id}', name: 'app_session_play', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function play(GameSession $session, CurrentGame $currentGame): Response
    {
        $game = $session->getGame();
        if ($game === null) {
            throw new NotFoundHttpException('This session is attached to no game.');
        }

        return $this->render('session/play.html.twig', [
            'game' => $currentGame->remember($game),
            'session' => $session,
        ]);
    }
}
