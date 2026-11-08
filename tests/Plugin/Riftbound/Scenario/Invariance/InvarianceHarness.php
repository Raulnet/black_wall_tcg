<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Scenario\Invariance;

use App\Core\Session\Entity\DecisionOutcome;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SessionDecision;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredAnswers;
use App\Plugin\Riftbound\Scenario\Scenario;
use App\Plugin\Riftbound\Scenario\ScenarioDecisionJournal;
use App\Plugin\Riftbound\Scenario\ScenarioLine;
use App\Plugin\Riftbound\Scenario\ScenarioPositionMounter;
use App\Plugin\Riftbound\Scenario\SeatUnderTest;
use App\Plugin\Riftbound\Service\GameSetup\DeclaredInputs;
use App\Plugin\Riftbound\Service\GameSetup\DeclaredPlay;
use App\Plugin\Riftbound\Service\GameSetup\ResolvedSeatProfile;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundAdvanceSession;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSessionProjection;
use App\Plugin\Riftbound\Service\Simulation\RiftboundInMemoryStateWriter;

/**
 * <a id="la-marche"></a>
 * **La marche de `ScenarioRunner`, rejouée pour voir ce que le masque montre** (task 5.2).
 *
 * Mêmes collaborateurs que le coureur (3.10) : le monteur de position, le profil déclaré de l'adversaire
 * (`DeclaredInputs::seatProfile()`), `riftbound.scenario.advance_session` et son journal, et la même définition de
 * la décision (`ScenarioRunner` `#la-decision-du-scenario`). Deux choses de plus, et c'est pourquoi la marche est
 * rejouée ici au lieu d'appeler `ScenarioRunner::run()`, qui ne rend pas sa session :
 *
 * - **le masque** (`#le-masque`) : à chaque snapshot, de la mise en place jusqu'à celui que la décision écrit,
 *   `RiftboundSessionProjection::project(…, $forSeat)` pour le siège sous test — ⚖️ C3, une seule définition du
 *   masquage ;
 * - **un profil imposé** au siège sous test, pour le seul test de triche (`DeclaredPlay` prend alors son profil tel
 *   quel au lieu de le résoudre depuis son `behaviour`).
 *
 * Le test vérifie que cette marche et le coureur rendent la même décision sur le scénario non permuté.
 */
final readonly class InvarianceHarness
{
    private const MAX_STEPS = 20000;

    /** Une instance d'un siège dans n'importe quelle chaîne du payload : `p{siège}:{carte}:{copie}`. */
    private const INSTANCE = '/(?<![\w-])p(\d+):([a-z0-9*][a-z0-9*-]*):(\d+)(?!\d)/i';

    /** `#une-graine-pour-lire` — la graine d'une copie que la projection lit, jamais tirée. */
    private const READING_SEED = 0;

    public function __construct(
        private ScenarioPositionMounter $mounter,
        private DeclaredInputs $inputs,
        private RiftboundAdvanceSession $advance,
        private ScenarioDecisionJournal $journal,
        private RiftboundSessionProjection $projection,
        private RiftboundInMemoryStateWriter $writer,
    ) {
    }

    /**
     * La décision du siège sous test. `$observe` relève ce que le masque montre de l'adversaire (la partie de
     * référence) ; `$imposed`, s'il est donné, construit le profil du siège sous test depuis la session montée.
     *
     * @param (\Closure(GameSession, int): ResolvedSeatProfile)|null $imposed
     */
    public function decide(Scenario $scenario, bool $observe = false, ?\Closure $imposed = null): InvarianceDecision
    {
        $mounted = $this->mounter->mount($scenario);
        $session = $mounted->session;
        $seat = $scenario->seatUnderTest->index;
        $opponent = 1 - $seat;
        $profiles = [$opponent => $this->inputs->seatProfile(new DeclaredAnswers($scenario->opponentAnswers), $opponent)];
        if ($imposed !== null) {
            $profiles[$seat] = $imposed($session, $seat);
        }
        $play = new DeclaredPlay($mounted->random, $profiles);
        $setUp = $this->writer->latest($session)?->getState() ?? [];
        $seen = $observe ? $this->maskOf($session, $seat, $opponent) : [];
        $firstActions = array_map(static fn (ScenarioLine $line): string => $line->actions[0], $scenario->lines);

        $read = 0;
        for ($steps = 0; $steps < self::MAX_STEPS; ++$steps) {
            if ($this->advance->advance($session, $play) === null) {
                throw new \LogicException(sprintf('Scenario "%s": the decision is never reached.', $scenario->slug));
            }
            if ($observe) {
                $seen = array_values(array_unique([...$seen, ...$this->maskOf($session, $seat, $opponent)]));
            }
            $rows = $this->journal->decisionsOf($session);
            foreach (array_slice($rows, $read) as $row) {
                if (self::isTheDecision($row, $seat, $firstActions)) {
                    return new InvarianceDecision($row->getActionId(), $row->getDecidedBy(), $seen, $setUp);
                }
            }
            $read = count($rows);
        }

        throw new \LogicException(sprintf('Scenario "%s": step ceiling reached.', $scenario->slug));
    }

    /** Le même scénario, le siège sous test jouant `$behaviour` — le fichier n'est jamais réécrit. */
    public static function withBehaviour(Scenario $scenario, string $behaviour): Scenario
    {
        $seat = $scenario->seatUnderTest;

        return new Scenario(
            $scenario->slug,
            $scenario->title,
            $scenario->source,
            $scenario->position,
            new SeatUnderTest($seat->index, $behaviour, $seat->boxes),
            $scenario->opponentAnswers,
            $scenario->lines,
            $scenario->expectedProfile,
            $scenario->decisiveHypothesis,
            $scenario->reversalCondition,
            $scenario->verdict,
            $scenario->revisions,
        );
    }

    /**
     * <a id="le-masque"></a>
     * Les instances de `$opponent` que la projection du siège `$seat` nomme, où qu'elles soient dans le payload —
     * une carte décrite (`instanceId`), une cible offerte, un identifiant d'action.
     *
     * @return list<string>
     */
    private function maskOf(GameSession $session, int $seat, int $opponent): array
    {
        $snapshot = $this->writer->latest($session) ?? throw new \LogicException('A mounted scenario has a state.');
        $seen = [];
        $payload = $this->projection->project($session, self::readable($snapshot), $seat);
        array_walk_recursive(
            $payload,
            static function (mixed $value) use (&$seen, $opponent): void {
                if (is_string($value) && preg_match_all(self::INSTANCE, $value, $matches, \PREG_SET_ORDER) > 0) {
                    foreach ($matches as $match) {
                        if ((int) $match[1] === $opponent) {
                            $seen[$match[0]] = true;
                        }
                    }
                }
            },
        );

        return array_keys($seen);
    }

    /**
     * <a id="une-graine-pour-lire"></a>
     * **La projection ne sait pas relire une partie déclarée** : `project()` reprend le plateau par
     * `Boardgame::fromArray()` sans source, et une graine `null` sans source déclarée est refusée
     * (`SeedSourceMismatch`, 3.6). Le masque est donc lu sur une COPIE détachée du snapshot qui porte une graine
     * de lecture ({@see self::READING_SEED}) : projeter ne tire rien, la graine n'est jamais consommée, et ce que
     * le masque montre ne dépend pas d'elle. La session, elle, n'est pas touchée.
     */
    private static function readable(GameSnapshot $snapshot): GameSnapshot
    {
        $state = $snapshot->getState();
        if ($state['rngSeed'] !== null) {
            return $snapshot;
        }
        $state['rngSeed'] = self::READING_SEED;

        $copy = (new GameSnapshot())
            ->setSequence($snapshot->getSequence())
            ->setState($state)
            ->setSchemaVersion($snapshot->getSchemaVersion())
            ->setTurnNumber($snapshot->getTurnNumber())
        ;

        return $snapshot->getPhase() === null ? $copy : $copy->setPhase($snapshot->getPhase());
    }

    /**
     * `ScenarioRunner` `#la-decision-du-scenario`, mot pour mot.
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
}
