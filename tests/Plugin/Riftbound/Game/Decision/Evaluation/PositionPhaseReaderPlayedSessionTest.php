<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationSection;
use App\Plugin\Riftbound\Game\Clock\ModeClock;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFactsReader;
use App\Plugin\Riftbound\Game\Decision\Evaluation\ExpectedIncomeReader;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PlanState;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PointTempoReader;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PositionPhaseReader;
use App\Plugin\Riftbound\Game\GameMode;
use App\Plugin\Riftbound\Game\ModeParameters;
use App\Plugin\Riftbound\Service\GameSetup\PublicHistoryFactory;
use App\Tests\Plugin\Riftbound\Service\GameSetup\PlayedSessionFixture;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **`PositionPhaseReader` sur une partie réelle** (task E3/2.5) — `PlayedSessionFixture` (Lux contre Garen, graine 38,
 * 80 pas), les termes de `PointTempoReader` et `ExpectedIncomeReader` sur les faits publics de chaque siège, horloge
 * inerte, `$plans = null` (aucun Play dérivé sur les decks réels, ⚖️ E3-5).
 *
 * Lu aux rangs 0, 40 et 80. Seuls les statuts sont figés — la phase et trois conditions `measured`, le portefeuille
 * `unavailable (no_play_served)` ; les valeurs sont publiées dans la fiche (`2.5-positionphasereader.md`).
 */
final class PositionPhaseReaderPlayedSessionTest extends KernelTestCase
{
    use PlayedSessionFixture;

    private const STEPS = 80;

    private const RANKS = [0, 40, 80];

    public function testThePhaseIsMeasuredForBothSeatsWithoutPlanState(): void
    {
        $session = $this->playedSession(self::STEPS);
        $classification = $this->classification();
        $mode = ModeParameters::of(GameMode::Duel1v1);
        $clock = ModeClock::inert();
        $histories = static::getContainer()->get(PublicHistoryFactory::class);
        \assert($histories instanceof PublicHistoryFactory);

        foreach (self::RANKS as $rank) {
            foreach ([0, 1] as $seat) {
                $projection = $histories->forSeat($session, $seat, $rank)->last()->projection;
                $facts = (new PublicFactsReader())->read($projection);
                $inputs = [
                    ...(new PointTempoReader())->read($facts, $seat, $mode, $clock),
                    ...(new ExpectedIncomeReader())->read($facts, $seat, $classification, $mode),
                ];
                $terms = (new PositionPhaseReader())->read($inputs, $clock, $mode, null);

                self::assertCount(5, $terms);
                $where = sprintf('rank %d, seat %d', $rank, $seat);
                foreach (['position_phase', 'position_phase:point_tempo_class',
                    'position_phase:income_against_key_turns', 'position_phase:mode_clock'] as $name) {
                    self::assertSame(TermStatus::Measured, $terms[$name]->status, $name . ', ' . $where);
                }
                self::assertSame(PlanState::NO_PLAY_SERVED, $terms['position_phase:portfolio_state']->reason);
                self::assertNotSame('overtime', $terms['position_phase']->value, $where);
                if (false !== getenv('POSITION_PHASE_DUMP')) {
                    // `make test` ne la pose pas : la sortie sert à publier les valeurs dans la fiche
                    fwrite(\STDERR, sprintf(
                        "rank %d seat %d N %s/%s income %s => %s\n",
                        $rank,
                        $seat,
                        var_export($inputs['turns_to_victory']->value, true),
                        var_export($inputs['turns_to_victory:opponent']->value, true),
                        var_export($inputs['expected_income']->value, true),
                        implode(' | ', array_map(
                            static fn ($t): string => $t->name . '=' . var_export($t->value ?? $t->reason, true),
                            $terms,
                        )),
                    ));
                }
            }
        }
    }

    private function classification(): ClassificationSection
    {
        $projectDir = static::getContainer()->getParameter('kernel.project_dir');
        \assert(\is_string($projectDir));
        $path = $projectDir . '/src/Plugin/Riftbound/Resources/Knowledge/InteractionIndex.json';
        self::assertFileExists($path);
        $payload = json_decode((string) file_get_contents($path), true, flags: \JSON_THROW_ON_ERROR);
        \assert(\is_array($payload));

        return ClassificationSection::ofIndex($payload);
    }
}
