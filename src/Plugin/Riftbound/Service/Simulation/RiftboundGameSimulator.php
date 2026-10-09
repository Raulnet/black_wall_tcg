<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Simulation;

use App\Core\Contract\GameSimulatorInterface;
use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Core\Session\SeatRequest;
use App\Core\Simulation\SimulatedMatch;
use App\Core\Simulation\SimulationRequest;
use App\Plugin\Riftbound\Exception\GameSetupFailedException;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\GameMode;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundAdvanceSession;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundGameSetup;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * `GameSimulatorInterface` pour Riftbound — **la même partie, sans base de données**.
 *
 * <a id="le-meme-advance"></a>
 * ## Le pas est le MÊME objet, pas un jumeau qui lui ressemble
 *
 * ⚖️ n°1 de la task-36 (Raulnet, 2026-08-25, option A) autorise une seconde façon de **ne pas
 * écrire**, jamais une seconde façon de jouer un pas. La distinction est tenue par la
 * **configuration** et non par une branche : `services.yaml` déclare un second
 * `RiftboundAdvanceSession` — la même classe, les mêmes dix collaborateurs — dont **deux** sont
 * remplacés, `RiftboundInMemoryStateWriter` et `DiscardedDecisionJournal`. Les huit autres sont les
 * services partagés que `POST /api/sessions/{id}/advance` emprunte.
 *
 * Ce que ça garantit, et qu'aucun docblock ne pourrait garantir : les politiques, le moteur de tour,
 * le compilateur d'effets, le résolveur de couches, le détecteur de déclenchements et le Process of
 * Play sont **les mêmes instances de code**. Un correctif de règle vaut pour les deux le jour où on
 * l'écrit, et il n'y a aucune seconde liste à tenir d'accord.
 *
 * <a id="pourquoi-pas-startgamesession"></a>
 * ## Il n'appelle pas `RiftboundStartGameSession`, et c'est ce que ce service DIT
 *
 * `RiftboundStartGameSession` `#deux-couches` sépare déjà les deux : la **règle du jeu**
 * (`RiftboundGameSetup`, qui rend un `Boardgame` et ne connaît ni session, ni base, ni HTTP) et
 * l'**application** (ouvrir une `GameSession`, écrire le snapshot 0, persister). Ce simulateur prend
 * la première et refait la seconde **en mémoire** : c'est exactement ce que son docblock annonçait
 * — « *c'est cette pureté qui rend la simulation possible* ».
 *
 * La `GameSession` construite ici n'est donc **jamais** donnée à Doctrine. Elle existe parce que
 * `advance()` en a besoin pour lire les sièges (`getBehaviour()`, `getDeck()`) : c'est la seule
 * chose que le moteur demande à la couche application, et elle se fabrique sans base.
 *
 * <a id="le-mulligan-est-un-pas"></a>
 * ## La 117 est jouée par la BOUCLE, jamais par le montage
 *
 * `setUp()` est appelé **sans politiques de mulligan**, donc la manche s'arrête à la 116 comme
 * n'importe quelle session (`#arret-116`). C'est `advance()` qui joue la 117 siège par siège, avec
 * la politique que le `behaviour` nomme — le chemin d'une vraie partie, pas le chemin en un coup de
 * `riftbound:mulligan:measure`. Prendre le raccourci aurait fait diverger les deux mesures dès le
 * premier tour, et sur exactement la décision que ce dépôt compare depuis la task-07.
 *
 * <a id="plafond"></a>
 * **Le plafond LÈVE plutôt que de rendre un chiffre**, la discipline du point fixe de la 322 et
 * celle de `riftbound:game:measure`. Une partie qui tourne en rond n'est pas une partie longue, et
 * un `SimulatedMatch` rendu là-dessus entrerait dans une aptitude comme une défaite ordinaire.
 */
final readonly class RiftboundGameSimulator implements GameSimulatorInterface
{
    private const GAME_SLUG = 'riftbound';

    /**
     * Le même plafond que `riftbound:game:measure` — un tour est huit positions et n'en demande
     * qu'une, donc au-delà c'est un moteur qui tourne en rond (`#plafond`).
     */
    private const MAX_STEPS = 20000;

    public function __construct(
        private RiftboundGameSetup $setup,
        // Le second `RiftboundAdvanceSession` du conteneur — même classe, deux collaborateurs
        // d'écriture remplacés (`#le-meme-advance`). Nommé plutôt qu'autowiré, parce que le service
        // par défaut de cette classe est celui qui PERSISTE et qu'un simulateur qui l'emprunterait
        // écrirait ~800 snapshots par manche sans que rien ne le dise.
        #[Autowire(service: 'riftbound.simulation.advance_session')]
        private RiftboundAdvanceSession $advance,
        // Le MÊME writer que celui injecté ci-dessus, et il peut l'être parce qu'il est SANS ÉTAT
        // ({@see RiftboundInMemoryStateWriter} `#sans-etat`) : il range tout dans la collection de
        // la session qu'on lui passe. Il est ici pour poser le snapshot 0, ce qu'un simulateur doit
        // faire lui-même puisque `RiftboundStartGameSession` — qui le fait pour une vraie partie —
        // persiste.
        private RiftboundInMemoryStateWriter $writer,
    ) {
    }

    public function supports(Game $game): bool
    {
        return $game->getSlug() === self::GAME_SLUG;
    }

    public function simulate(SimulationRequest $request): SimulatedMatch
    {
        [$deckOne, $deckTwo] = $this->requireDecks($request->seats);

        // La règle du jeu, sans session ni base : 110 → 116, la 117 restant un pas de la boucle
        // (`#le-mulligan-est-un-pas`).
        $result = $this->setup->setUp(
            sprintf('simulate:%d', $request->seed),
            $request->seed,
            $deckOne,
            $deckTwo,
            $request->seats[0]->displayName,
            $request->seats[1]->displayName,
        );

        $session = $this->openInMemory($request, $result->game);

        $steps = 0;
        while ($this->advance->advance($session) !== null) {
            if (++$steps > self::MAX_STEPS) {
                throw new \RuntimeException(sprintf(
                    'Seed %d: %d steps without the game ending.',
                    $request->seed,
                    self::MAX_STEPS,
                ));
            }
        }

        return $this->outcome($session, $steps);
    }

    /**
     * La session que `advance()` lit — sièges compris — **et que rien ne persiste**.
     *
     * Le snapshot 0 est posé par le writer en mémoire, donc la boucle démarre exactement comme une
     * partie réelle : elle relit un état sérialisé plutôt que le `Boardgame` qu'on vient de monter
     * ({@see RiftboundInMemoryStateWriter} `#l-aller-retour-reste`).
     */
    private function openInMemory(SimulationRequest $request, Boardgame $board): GameSession
    {
        $session = (new GameSession())
            ->setGame($request->game)
            ->setMode(GameMode::Duel1v1->value)
            ->setRngSeed($request->seed)
            // Le statut ne bougera plus : aucune transition de workflow ne court ici
            // (`RiftboundInMemoryStateWriter` `#commit-ne-franchit-rien`), et l'issue se lit sur le
            // plateau. Le poser quand même évite un `null` que `GameSession` refuse.
            ->setStatus(SessionStatus::Setup)
        ;

        foreach ($request->seats as $seat) {
            $session->addSeat(
                (new GameSessionSeat())
                    ->setPosition($seat->position)
                    ->setController($seat->controller)
                    ->setBehaviour($seat->behaviour)
                    ->setDisplayName($seat->displayName)
                    ->setDeck($seat->deck),
            );
        }

        // Le writer en mémoire ne connaît que la collection de la session : lui faire écrire le
        // snapshot 0 est donc la seule façon de le rendre lisible par `advance()`.
        $this->writer->write($session, $board);

        return $session;
    }

    /**
     * L'issue, lue sur le PLATEAU et jamais sur le statut de la session (474).
     *
     * `GameSession::$status` reste `Setup` de bout en bout, faute de workflow — donc s'y fier ferait
     * rendre `finished: false` à toutes les parties, y compris gagnées. `Boardgame::isGameOver()`
     * est la source que `RiftboundSessionWriter::commit()` consulte de son côté pour décider de
     * `conclude()` : c'est la même réponse, prise un cran plus tôt.
     */
    private function outcome(GameSession $session, int $steps): SimulatedMatch
    {
        $snapshots = $session->getSnapshots();
        $last = $snapshots->last();
        if ($last === false) {
            throw new \RuntimeException('The simulated match wrote no state at all.');
        }

        $board = Boardgame::fromArray($last->getState());

        return new SimulatedMatch(
            winnerIndex: $board->isGameOver() ? $board->winnerIndex() : null,
            turns: $board->turnNumber(),
            steps: $steps,
            finished: $board->isGameOver(),
        );
    }

    /**
     * Les deux decks, dans l'ordre des positions — le refus de `RiftboundStartGameSession`
     * `requireDecks()`, mot pour mot et pour les mêmes trois raisons.
     *
     * Il est recopié plutôt que partagé, et c'est nommé : la méthode là-bas est **privée**, et
     * l'extraire aurait déplacé un refus de la couche application vers un service que les deux
     * partagent — pour trois `if` dont l'exception (`GameSetupFailedException`) est déjà commune.
     *
     * @param array<int, SeatRequest> $seats
     *
     * @return array{0: Deck, 1: Deck}
     *
     * @throws GameSetupFailedException
     */
    private function requireDecks(array $seats): array
    {
        $decks = [];
        foreach ([0, 1] as $position) {
            if (!isset($seats[$position])) {
                throw new GameSetupFailedException(
                    sprintf('A duel needs a seat at position %d.', $position),
                    '110',
                );
            }

            if ($seats[$position]->controller === SeatController::Cpu && $seats[$position]->behaviour === null) {
                // Une partie simulée doit pouvoir nommer la stratégie qui l'a jouée autant qu'une
                // partie mesurée : c'est le sujet même d'un optimiseur (`.agent/database.md`).
                throw new GameSetupFailedException(
                    sprintf('The CPU at seat %d has no named behaviour.', $position),
                    '117',
                );
            }

            $deck = $seats[$position]->deck;
            if ($deck === null) {
                throw new GameSetupFailedException(
                    sprintf('The seat at position %d has no deck.', $position),
                    '110',
                );
            }

            $decks[$position] = $deck;
        }

        return [$decks[0], $decks[1]];
    }
}
