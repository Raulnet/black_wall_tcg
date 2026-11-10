<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Game\Clock\ModeClock;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFactsReader;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PointTempoReader;
use App\Plugin\Riftbound\Game\GameMode;
use App\Plugin\Riftbound\Game\ModeParameters;
use App\Plugin\Riftbound\Service\GameSetup\PublicHistoryFactory;
use App\Tests\Plugin\Riftbound\Service\GameSetup\PlayedSessionFixture;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **`PointTempoReader` sur une partie réelle** (task E3/2.4) — `PlayedSessionFixture` (Lux contre Garen, graine 38,
 * 80 pas), les faits publics de chaque siège tels que `PublicHistoryFactory` les construit, horloge inerte (la partie
 * n'est pas chronométrée).
 *
 * Lu aux rangs 0, 40 et 80. Seuls les statuts sont figés — trois termes `measured`, l'écart `unavailable
 * (not_overtime)` — et la relation `PT = N(adv) − N(moi)` ; les valeurs sont publiées dans la fiche
 * (`2.4-pointtemporeader.md#partie-reelle-2-4`).
 */
final class PointTempoReaderPlayedSessionTest extends KernelTestCase
{
    use PlayedSessionFixture;

    private const STEPS = 80;

    private const RANKS = [0, 40, 80];

    public function testTheThreeTermsAreMeasuredAndTheLeadIsNotOvertimeForBothSeats(): void
    {
        $session = $this->playedSession(self::STEPS);
        $mode = ModeParameters::of(GameMode::Duel1v1);
        $histories = static::getContainer()->get(PublicHistoryFactory::class);
        \assert($histories instanceof PublicHistoryFactory);

        foreach (self::RANKS as $rank) {
            foreach ([0, 1] as $seat) {
                $history = $histories->forSeat($session, $seat, $rank);
                $facts = (new PublicFactsReader())->read($history->last()->projection);
                $terms = (new PointTempoReader())->read($facts, $seat, $mode, ModeClock::inert());

                self::assertCount(4, $terms);
                foreach (['turns_to_victory', 'turns_to_victory:opponent', 'point_tempo'] as $name) {
                    self::assertSame(TermStatus::Measured, $terms[$name]->status, sprintf('%s, seat %d', $name, $seat));
                    self::assertIsInt($terms[$name]->value);
                }
                $mine = $terms['turns_to_victory']->value;
                $theirs = $terms['turns_to_victory:opponent']->value;
                \assert(\is_int($mine) && \is_int($theirs));
                self::assertSame($theirs - $mine, $terms['point_tempo']->value);
                self::assertSame(PointTempoReader::NOT_OVERTIME, $terms['point_tempo:overtime_lead']->reason);
                if (false !== getenv('POINT_TEMPO_DUMP')) {
                    // `make test` ne la pose pas : la sortie sert à publier les valeurs dans la fiche
                    fwrite(\STDERR, sprintf(
                        "rank %d seat %d points %d/%d N %s N:opp %s PT %s\n",
                        $rank,
                        $seat,
                        $facts->seat($seat)->points,
                        $facts->seat(1 - $seat)->points,
                        var_export($terms['turns_to_victory']->value, true),
                        var_export($terms['turns_to_victory:opponent']->value, true),
                        var_export($terms['point_tempo']->value, true),
                    ));
                }
            }
        }
    }
}
