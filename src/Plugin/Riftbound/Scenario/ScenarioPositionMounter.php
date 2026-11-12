<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Exception\ScenarioRunRefused;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\GameMode;
use App\Plugin\Riftbound\Service\GameSetup\DeclaredInputs;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundGameSetup;
use App\Plugin\Riftbound\Service\Simulation\RiftboundInMemoryStateWriter;
use App\Repository\DeckRepository;
use App\Repository\GameRepository;
use App\Repository\GameSessionRepository;
use App\Repository\GameSnapshotRepository;

/**
 * <a id="monter-la-position"></a>
 * **La position d'un scénario, montée en mémoire** (task 3.10) — la première des trois moitiés du coureur
 * ({@see ScenarioRunner}).
 *
 * - `from_start` : les deux decks nommés EN BASE (par nom et par jeu), la table `cardId → publicCode` dérivée de
 *   leurs compositions, la source de pioche déclarée par la seule fabrique ({@see DeclaredInputs}), puis
 *   `RiftboundGameSetup::setUp()` sous une graine `null` — la règle du jeu 110 → 116, sans politique de mulligan :
 *   la 117 est un pas de la boucle, comme dans le simulateur (`RiftboundGameSimulator` `#le-mulligan-est-un-pas`).
 * - `from_snapshot` : la session et son snapshot au rang, le plateau repris par `Boardgame::fromArray()` — une
 *   partie seedée, dont la graine est celle de la session.
 * - `from_state` (`formatVersion` 2, task E3/1.18) : `#monter-un-etat-gele`.
 *
 * Dans les deux cas la partie est recopiée dans une `GameSession` **que rien ne persiste** (⚖️ B1), aux deux sièges
 * CPU : le siège sous test porte son `behaviour`, l'adversaire `declared` — une étiquette que rien ne résout, son
 * profil étant celui que le coureur garde (`DeclaredPlay`). La session reprise n'est jamais modifiée.
 *
 * <a id="monter-un-etat-gele"></a>
 * ## Monter un état gelé : un chargement, et ce qu'il ne porte pas
 *
 * Le plateau est `Boardgame::fromArray()` de l'état écrit dans le fichier — aucune session ni aucun snapshot n'est
 * relu (la `source` est une provenance, ⚖️ E3-9). La graine est celle que l'état porte (`rngSeed`), et ses compteurs
 * d'opérations reprennent le hasard là où le gel l'a laissé ; un état sans graine venait d'une source déclarée
 * qu'il ne porte pas, et il est refusé ({@see ScenarioRunRefused::UNSEEDED_STATE}). Seule la ligne `game` du jeu est
 * lue en base, comme pour `from_start`.
 *
 * **Ce qu'un état ne porte pas : les deux LISTES.** Les sièges sont montés sans deck. La règle n'en demande une qu'à
 * la 117 (`RiftboundAdvanceSession` `#ne-peut-pas-decider`), donc une position gelée après les mulligans se joue ;
 * mais un `behaviour` qui suit le plan de son deck (`deck_plan`) se replie faute de liste, et l'explication du coureur
 * n'a pas de liste du siège à lire (`ScenarioRunner` `#sans-liste`). `riftbound:scenario:freeze` (task 4.2) écrit
 * les deux slugs dans la provenance (`FrozenStateSource#les-deux-decks`), pour la lisibilité : ils ne sont pas relus
 * ici, une provenance ne se relit pas.
 *
 * <a id="lhorloge"></a>
 * ## L'horloge déclarée par le fichier
 *
 * **L'option `clock` d'un scénario v2 est le temps atteint DÉCLARÉ** (⚖️ E3-4, task 3.3) : sur chacune des trois
 * positions, le plateau monté la reçoit par `Boardgame::declareTime()` avant d'être écrit, au tour que le fichier dit
 * — le moteur compte ensuite comme pour une session, à la fin de ce tour. Un tour déjà fini, ou un état gelé dont
 * l'horloge est déjà déclarée, sont refusés ({@see ScenarioRunRefused::CLOCK_NOT_DECLARABLE}), jamais ajustés.
 */
final readonly class ScenarioPositionMounter
{
    private const GAME_SLUG = 'riftbound';

    /** L'étiquette du siège adverse : son profil est tenu par le coureur, jamais résolu depuis ce nom. */
    public const OPPONENT_BEHAVIOUR = 'declared';

    public function __construct(
        private GameRepository $games,
        private DeckRepository $decks,
        private GameSessionRepository $sessions,
        private GameSnapshotRepository $snapshots,
        private RiftboundGameSetup $setup,
        private DeclaredInputs $inputs,
        private RiftboundInMemoryStateWriter $writer,
    ) {
    }

    /** @throws ScenarioRunRefused */
    public function mount(Scenario $scenario): MountedScenario
    {
        return match ($scenario->position->kind) {
            ScenarioPositionKind::FromStart => $this->fromStart($scenario),
            ScenarioPositionKind::FromSnapshot => $this->fromSnapshot($scenario),
            ScenarioPositionKind::FromState => $this->fromState($scenario),
        };
    }

    /** `#monter-un-etat-gele`. */
    private function fromState(Scenario $scenario): MountedScenario
    {
        $game = $this->games->findOneBy(['slug' => self::GAME_SLUG])
            ?? throw ScenarioRunRefused::unknownGame(self::GAME_SLUG);
        $state = $scenario->position->state();
        $seed = \is_int($state['rngSeed'] ?? null)
            ? $state['rngSeed']
            : throw ScenarioRunRefused::unseededState($scenario->slug);
        $board = Boardgame::fromArray($state);

        $session = $this->inMemory($scenario, $game, [null, null], $board);
        $session->setRngSeed($seed);

        return new MountedScenario($session, null, $seed);
    }

    private function fromStart(Scenario $scenario): MountedScenario
    {
        $position = $scenario->position;
        $game = $this->games->findOneBy(['slug' => self::GAME_SLUG])
            ?? throw ScenarioRunRefused::unknownGame(self::GAME_SLUG);
        $decks = array_map(
            fn (string $name): Deck => $this->decks->findOneBy(['game' => $game, 'name' => $name])
                ?? throw ScenarioRunRefused::unknownDeck($name),
            $position->decks(),
        );
        $random = $this->inputs->randomOperations($position->orders(), $position->picks(), self::codes($decks));
        $result = $this->setup->setUp(
            sprintf('scenario:%s', $scenario->slug),
            null,
            $decks[0],
            $decks[1],
            $decks[0]->getName(),
            $decks[1]->getName(),
            [],
            $random,
        );

        return new MountedScenario($this->inMemory($scenario, $game, $decks, $result->game), $random, null);
    }

    private function fromSnapshot(Scenario $scenario): MountedScenario
    {
        $id = $scenario->position->session();
        $rank = $scenario->position->rank();
        $source = $this->sessions->find($id) ?? throw ScenarioRunRefused::unknownSession($id);
        $snapshot = $this->snapshots->findOneBySequence($source, $rank)
            ?? throw ScenarioRunRefused::unknownSnapshot($id, $rank);
        $game = $source->getGame() ?? throw ScenarioRunRefused::unknownGame(self::GAME_SLUG);
        $decks = array_map(
            static fn (int $seat): ?Deck => $source->getSeat($seat)?->getDeck(),
            [0, 1],
        );

        $session = $this->inMemory($scenario, $game, $decks, Boardgame::fromArray($snapshot->getState()));
        $session->setRngSeed($source->getRngSeed());

        return new MountedScenario($session, null, $source->getRngSeed());
    }

    /**
     * La session que la boucle lit, sièges compris, et son snapshot 0 — la forme de
     * `RiftboundGameSimulator::openInMemory()`.
     *
     * @param array<int, ?Deck> $decks
     */
    private function inMemory(Scenario $scenario, Game $game, array $decks, Boardgame $board): GameSession
    {
        $session = (new GameSession())
            ->setGame($game)
            ->setMode(GameMode::Duel1v1->value)
            ->setStatus(SessionStatus::Setup)
        ;
        foreach ([0, 1] as $position) {
            $session->addSeat(
                (new GameSessionSeat())
                    ->setPosition($position)
                    ->setController(SeatController::Cpu)
                    ->setBehaviour($position === $scenario->seatUnderTest->index
                        ? $scenario->seatUnderTest->behaviour
                        : self::OPPONENT_BEHAVIOUR)
                    ->setDisplayName($decks[$position]?->getName())
                    ->setDeck($decks[$position]),
            );
        }
        if ($scenario->clock !== null) {
            try {
                $board->declareTime($scenario->clock);
            } catch (\LogicException $e) {
                throw ScenarioRunRefused::clockNotDeclarable($scenario->slug, $e->getMessage());
            }
        }
        $this->writer->write($session, $board);

        return $session;
    }

    /**
     * `cardId → publicCode` des deux listes, la table que la source déclarée lit (⚖️ B2).
     *
     * @param list<Deck> $decks
     *
     * @return array<string, string>
     */
    private static function codes(array $decks): array
    {
        $codes = [];
        foreach ($decks as $deck) {
            foreach ($deck->getDeckCards() as $deckCard) {
                $card = $deckCard->getCard();
                if ($card instanceof CardRiftbound && $card->getOriginId() !== null && $card->getPublicCode() !== null) {
                    $codes[$card->getOriginId()] = $card->getPublicCode();
                }
            }
        }

        return $codes;
    }
}
