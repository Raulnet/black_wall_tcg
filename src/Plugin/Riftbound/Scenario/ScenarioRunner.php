<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario;

use App\Core\Deck\Entity\Deck;
use App\Core\Evaluation\Term;
use App\Core\Session\Entity\DecisionOutcome;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\SessionDecision;
use App\Plugin\Riftbound\Exception\ScenarioRunRefused;
use App\Plugin\Riftbound\Game\Decision\Belief\Knowledge;
use App\Plugin\Riftbound\Game\Decision\Context\PlayGameContext;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredAnswers;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Projection\Projection;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;
use App\Plugin\Riftbound\Service\GameSetup\DeclaredInputs;
use App\Plugin\Riftbound\Service\GameSetup\DeclaredPlay;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundAdvanceSession;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayGame;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * **Le coureur de scénario, à deux niveaux : verdict et explication** (task 3.10, guideline §9.2 : « *L'IA sous
 * test ne voit que `PlayGame`* »). Un service du plugin, à côté du coureur de TEST
 * (`tests/Plugin/Riftbound/Scenario/GameScenarioRunner`), qui reste : celui-ci nomme ses decks en base et lit un
 * {@see Scenario}.
 *
 * Trois moitiés : la position est montée en mémoire ({@see ScenarioPositionMounter}), la partie avance jusqu'à la
 * décision du scénario (`#la-marche`), puis les deux niveaux sont lus (`#les-deux-niveaux`).
 *
 * <a id="la-marche"></a>
 * ## La marche : le pas du chemin réel, sans base
 *
 * Chaque pas est {@see RiftboundAdvanceSession::advance()} — `riftbound.scenario.advance_session`, la même classe
 * que `POST /api/sessions/{id}/advance`, le résolveur de sièges du chemin réel (celui de `riftbound:game:measure`),
 * l'écriture et le journal remplacés : le writer en mémoire du simulateur, et {@see ScenarioDecisionJournal}. Le
 * siège sous test décide par son `behaviour`, résolu à chaque pas comme sur le chemin de session : il ne reçoit
 * que les vues de ses politiques, jamais un `Boardgame` (`PolicyViewIsolationTest`). L'adversaire répond par UN
 * profil déclaré (`DeclaredInputs::seatProfile()`), construit une fois pour toute la partie et passé à chaque pas
 * par {@see DeclaredPlay}, avec la source de pioche déclarée qu'un snapshot ne porte pas
 * (`Boardgame::fromArray()` `#reprendre-une-partie-declaree`).
 *
 * <a id="la-decision-du-scenario"></a>
 * ## La décision du scénario
 *
 * **La première décision du siège sous test dont les alternatives offrent la première action de CHACUNE des
 * lignes** : les lignes d'un scénario sont des réponses à la même question, donc la question est posée là où
 * toutes sont jouables. Ni la 117 ni un tap de paiement ne la prennent — leurs alternatives ne portent pas les
 * actions d'une ligne de jeu — sauf si les lignes sont elles-mêmes des mulligans. Une partie qui s'arrête avant est
 * un refus nommé ({@see ScenarioRunRefused::DECISION_NOT_REACHED}), jamais un verdict.
 *
 * <a id="les-deux-niveaux"></a>
 * ## Les deux niveaux
 *
 * **Verdict** : l'action consignée est-elle la première de `expected_line` (⚖️ C2, profondeur 1, ADR 0165).
 * **Explication** : les termes de {@see RiftboundPlayGame} à cet instant, par `terms()` (`#sans-session`) — la
 * partie est en mémoire et n'entre jamais dans `game_sessions` (⚖️ B1), donc le contexte est construit sans
 * session : les cases du siège, sa liste (et celle d'en face si la case est cochée), `Knowledge::empty()`. En E1 la
 * réponse est `unavailable` / `no_evaluator`, et l'issue le dit comme un refus nommé.
 *
 * <a id="sans-liste"></a>
 * **Un siège sans liste n'a pas d'explication** (task E3/1.18) : une position `from_state` se monte sans deck
 * (`ScenarioPositionMounter` `#monter-un-etat-gele`), et le contexte de jeu exige la liste du siège. Le verdict se
 * lit quand même — la marche est celle d'un `from_snapshot` —, et l'explication est le refus NOMMÉ
 * `unavailable` / {@see self::NO_DECKLIST}, jamais un vert ni une liste inventée. La task 4.2 y remédie.
 */
final readonly class ScenarioRunner
{
    /** Le plafond de `riftbound:game:measure` et du simulateur : au-delà, un moteur qui tourne en rond. */
    private const MAX_STEPS = 20000;

    /** `#sans-liste` — la raison du terme d'explication d'un siège monté sans deck. */
    public const NO_DECKLIST = 'no_decklist';

    /** Le nom du terme d'explication, celui que `RiftboundPlayGame::terms()` rend. */
    private const EXPLANATION_TERM = 'evaluation';

    public function __construct(
        private ScenarioPositionMounter $mounter,
        private DeclaredInputs $inputs,
        #[Autowire(service: 'riftbound.scenario.advance_session')]
        private RiftboundAdvanceSession $advance,
        private ScenarioDecisionJournal $journal,
        private RiftboundPlayGame $playGame,
        private RiftboundDeckCompositionBuilder $compositions,
    ) {
    }

    /** @throws ScenarioRunRefused */
    public function run(Scenario $scenario): ScenarioRunOutcome
    {
        $mounted = $this->mounter->mount($scenario);
        $opponent = 1 - $scenario->seatUnderTest->index;
        $play = new DeclaredPlay($mounted->random, [
            $opponent => $this->inputs->seatProfile(new DeclaredAnswers($scenario->opponentAnswers), $opponent),
        ]);

        $decision = $this->walk($scenario, $mounted->session, $play);
        $expected = $scenario->expectedLine()->actions[0];

        return new ScenarioRunOutcome(
            verdict: $decision->getActionId() === $expected
                ? ScenarioVerdictStatus::Matches
                : ScenarioVerdictStatus::Differs,
            takenAction: $decision->getActionId(),
            expectedAction: $expected,
            decidedBy: $decision->getDecidedBy(),
            decisionSequence: $decision->getSequence(),
            terms: $this->explanation($scenario, $mounted->session),
            seed: $mounted->seed,
        );
    }

    /** `#la-marche` — pas après pas, jusqu'à la ligne de journal qui EST la décision du scénario. */
    private function walk(Scenario $scenario, GameSession $session, DeclaredPlay $play): SessionDecision
    {
        $firstActions = array_map(static fn (ScenarioLine $line): string => $line->actions[0], $scenario->lines);
        $read = 0;
        for ($steps = 0; $steps < self::MAX_STEPS; ++$steps) {
            if ($this->advance->advance($session, $play) === null) {
                throw ScenarioRunRefused::decisionNotReached(
                    $scenario->slug,
                    $scenario->seatUnderTest->index,
                    $firstActions,
                    $steps,
                );
            }
            $rows = $this->journal->decisionsOf($session);
            foreach (array_slice($rows, $read) as $row) {
                if (self::isTheDecision($row, $scenario->seatUnderTest->index, $firstActions)) {
                    return $row;
                }
            }
            $read = count($rows);
        }

        throw ScenarioRunRefused::stepCeiling($scenario->slug, self::MAX_STEPS);
    }

    /**
     * `#la-decision-du-scenario`.
     *
     * @param list<string> $firstActions
     */
    private static function isTheDecision(SessionDecision $row, int $seat, array $firstActions): bool
    {
        if ($row->getSeatIndex() !== $seat || $row->getOutcome() !== DecisionOutcome::Accepted) {
            return false;
        }
        $offered = array_map(
            static fn (array $alternative): mixed => $alternative['id'] ?? null,
            $row->getAlternatives(),
        );

        return array_diff($firstActions, $offered) === [];
    }

    /**
     * `#les-deux-niveaux` — les termes du contexte de jeu du siège sous test, construit sans session.
     *
     * @return array<string, Term>
     */
    private function explanation(Scenario $scenario, GameSession $session): array
    {
        $seat = $scenario->seatUnderTest;
        if ($session->getSeat($seat->index)?->getDeck() === null) {
            $refused = Term::unavailable(self::EXPLANATION_TERM, self::NO_DECKLIST);

            return [$refused->name => $refused];
        }
        $boxes = $seat->boxes;
        $opponent = $boxes->has(InformationBox::OpponentDecklist)
            ? $this->compositions->build($this->deckOf($session, 1 - $seat->index))
            : null;

        return $this->playGame->terms(new PlayGameContext(
            seatIndex: $seat->index,
            boxes: $boxes,
            ownDecklist: $this->compositions->build($this->deckOf($session, $seat->index)),
            knowledge: Knowledge::empty(),
            projection: Projection::none(),
            opponentDecklist: $opponent,
        ));
    }

    private function deckOf(GameSession $session, int $seat): Deck
    {
        return $session->getSeat($seat)?->getDeck()
            ?? throw new \LogicException(sprintf('A mounted scenario seats a deck at position %d.', $seat));
    }
}
