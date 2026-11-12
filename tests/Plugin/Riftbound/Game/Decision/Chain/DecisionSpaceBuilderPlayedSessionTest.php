<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Chain;

use App\Core\Evaluation\Term;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Chain\DecisionSpaceBuilder;
use App\Plugin\Riftbound\Game\Decision\Chain\OptionGrouper;
use App\Plugin\Riftbound\Game\Decision\Evaluation\ImportanceClasses;
use App\Plugin\Riftbound\Game\Decision\Evaluation\OptionPertinence;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PertinenceScale;
use App\Plugin\Riftbound\Game\Decision\Evaluation\Theta;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckValues;
use App\Plugin\Riftbound\Game\Phase;
use App\Tests\Plugin\Riftbound\Service\GameSetup\PlayedSessionFixture;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **`DecisionSpaceBuilder` sur une partie réelle** (E3/2.14) — `PlayedSessionFixture` (Lux contre Garen, graine 38,
 * 80 pas), les vingt rangs de Main Phase du siège 0 que la 2.12 regroupe. Les données du deck sont celles que portent
 * les 34 Playbooks : `DeckValues::notDerived()` (⚖️ E2-7) — les classes d'importance en aveu, donc chaque pertinence
 * `unavailable` (2.11, `OptionPertinence.php#aveux`, qui n'a pas besoin de l'état d'arrivée pour le dire), et `θ` en
 * aveu. Ce que le test tient : `D(S) = A(S)` à chaque rang, chaque option marquée, et la trace qui le dit — la seule
 * table qu'une partie réelle puisse rendre tant que le dériveur n'écrit ni `θ` ni les classes (5.4, E5).
 * `DECISION_SPACE_DUMP=1` imprime la table.
 */
final class DecisionSpaceBuilderPlayedSessionTest extends KernelTestCase
{
    use PlayedSessionFixture;
    use PlayedMainPhaseOffer;

    private const STEPS = 80;

    private const SEAT = 0;

    /**
     * rang => [actions, |A(S)| en options, |D(S)|] — la table de la fiche 2.14 (`#partie-reelle-2-14`), refaite par la
     * 2.12.1 : les gestes de rune ne sont plus des options (ADR 0175)
     */
    private const TABLE = [
        7 => [6, 2, 2],
        8 => [6, 2, 2],
        9 => [6, 2, 2],
        10 => [6, 2, 2],
        11 => [3, 1, 1],
        36 => [12, 4, 4],
        37 => [14, 6, 6],
        38 => [14, 6, 6],
        39 => [14, 6, 6],
        40 => [14, 6, 6],
        41 => [6, 1, 1],
        42 => [6, 1, 1],
        43 => [6, 1, 1],
        44 => [6, 1, 1],
        45 => [8, 3, 3],
        46 => [6, 1, 1],
        47 => [6, 1, 1],
        48 => [6, 1, 1],
        49 => [6, 1, 1],
        50 => [6, 1, 1],
    ];

    public function testAnAvowedDeckRetainsTheWholeOfferAtEveryMainPhaseOfSeatZero(): void
    {
        $session = $this->playedSession(self::STEPS);
        $classification = $this->classification();
        $values = DeckValues::notDerived();
        $scale = PertinenceScale::provisional();
        $theta = Theta::fromTerm($values->theta, $scale);
        $classes = ImportanceClasses::fromTerm($values->importanceClasses);
        $table = [];
        foreach ($session->getSnapshots() as $snapshot) {
            $board = Boardgame::fromArray($snapshot->getState());
            if (Phase::Main !== $board->currentPhase() || self::SEAT !== $board->turnPlayerIndex()) {
                continue;
            }
            [$view, $lookup] = $this->offer($board, self::SEAT);
            $options = (new OptionGrouper())->group($view, $lookup, null, $classification, [])->options;
            $pertinence = [];
            foreach ($options as $option) {
                $pertinence[$option->group->id()] = (new OptionPertinence())->level([], [], $classes, $scale);
            }
            $space = (new DecisionSpaceBuilder())->build($options, $pertinence, $theta);

            self::assertSame($options, $space->retained);
            self::assertSame($options, $space->unrated());
            $trace = $space->toArray();
            self::assertFalse($trace['theta_applied']);
            self::assertSame(['unavailable' => DeckValues::NOT_DERIVED], $trace['theta']);
            self::assertSame($trace['all'], $trace['retained_unrated']);
            foreach ($pertinence as $level) {
                self::assertEquals(
                    Term::unavailable(OptionPertinence::NAME, 'importance_classes_' . DeckValues::NOT_DERIVED),
                    $level,
                );
            }
            $table[$snapshot->getSequence()] = [$view->count(), \count($options), $space->flexibility()];
        }
        if (false !== getenv('DECISION_SPACE_DUMP')) {
            fwrite(\STDERR, json_encode($table) . "\n");
        }

        self::assertSame(self::TABLE, $table);
    }
}
