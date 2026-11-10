<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Game\Decision\Belief\OpponentPlanFamily;
use App\Plugin\Riftbound\Game\Decision\Evaluation\RangeWidthReader;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Information\InformationLevel;
use App\Tests\Plugin\Riftbound\Service\GameSetup\PlayedSessionFixture;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **`RangeWidthReader` sur une partie réelle** (task E3/2.9) — `PlayedSessionFixture` (Lux contre Garen, graine 38,
 * 80 pas), au rang 80, pour chaque siège, sur la Connaissance que `PlayGameContextFactory::contextFor()` reconstruit
 * par `BeliefService::rebuild()` à deux jeux de cases : le niveau 2 (`opponent_decklist` cochée) et le niveau 1 (elle
 * ne l'est pas). Les valeurs sont publiées dans la fiche (`2.9-rangewidthreader.md#partie-reelle-2-9`).
 *
 * Seul est figé : chaque terme est mesuré ou porte un aveu nommé, une hypothèse par famille, le compte mesuré, et
 * l'aveu du niveau 1 nomme la case.
 */
final class RangeWidthReaderPlayedSessionTest extends KernelTestCase
{
    use PlayedSessionFixture;

    private const STEPS = 80;

    private const RANK = 80;

    public function testTheWidthAndItsHypothesesForBothSeatsAtBothLevels(): void
    {
        $session = $this->playedSession(self::STEPS);
        $snapshot = $this->snapshotAt($session, self::RANK);

        foreach ([InformationLevel::Two, InformationLevel::One] as $level) {
            $boxes = InformationBoxes::fromLevel($level, true);
            foreach ([0, 1] as $seat) {
                $knowledge = $this->contextFactory()->contextFor($session, $snapshot, $seat, $boxes)->knowledge;
                $terms = (new RangeWidthReader())->read($knowledge);

                foreach (OpponentPlanFamily::cases() as $family) {
                    self::assertArrayHasKey('range_width:hypotheses:' . $family->value, $terms);
                }
                self::assertSame(TermStatus::Measured, $terms['range_width:supported']->status);
                foreach ($terms as $name => $term) {
                    self::assertTrue(
                        TermStatus::Measured === $term->status || null !== $term->reason,
                        sprintf('%s, level %d, seat %d', $name, $level->value, $seat),
                    );
                }
                if (!$boxes->has(InformationBox::OpponentDecklist)) {
                    self::assertSame(
                        RangeWidthReader::OPPONENT_DECKLIST_NOT_CHECKED,
                        $terms['range_width']->reason,
                    );
                }
                $this->dump($level, $seat, $terms);
            }
        }
    }

    /**
     * `make test` ne pose pas `RANGE_WIDTH_DUMP` : la sortie sert à publier la table dans la fiche.
     *
     * @param array<string, Term> $terms
     */
    private function dump(InformationLevel $level, int $seat, array $terms): void
    {
        if (false === getenv('RANGE_WIDTH_DUMP')) {
            return;
        }
        $cells = array_map(
            static fn (Term $t): string => (string) var_export(
                TermStatus::Measured === $t->status ? $t->value : 'unavailable (' . $t->reason . ')',
                true,
            ),
            $terms,
        );
        fwrite(\STDERR, sprintf("| %d | %d | %s |\n", $level->value, $seat, implode(' | ', $cells)));
        fwrite(\STDERR, sprintf("keys: %s\n", implode(', ', array_keys($terms))));
    }
}
