<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFactsReader;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicHistory;
use App\Plugin\Riftbound\Game\Decision\Evaluation\FlowReader;
use App\Plugin\Riftbound\Service\GameSetup\PublicHistoryFactory;
use App\Tests\Plugin\Riftbound\Service\GameSetup\PlayedSessionFixture;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **`FlowReader` sur une partie réelle** (task E3/2.2) — `PlayedSessionFixture` (Lux contre Garen, graine 38, 80 pas),
 * l'historique public de chaque siège tel que `PublicHistoryFactory` le construit depuis les snapshots persistés.
 *
 * La partie compte cinq tours en 80 pas (tour 1 aux rangs 0-13, 2 : 14-30, 3 : 31-52, 4 : 53-77, 5 : 78-80). Au rang
 * {@see self::RANK}, le dernier, la fenêtre d'un tour commence à un début de tour du siège, antérieur au tour courant,
 * et finit au début de son tour suivant ou au rang lu ; les quatre flux et leurs variations sont mesurés pour les deux
 * sièges. C'est le premier rang de la fixture où le siège 1, second joueur, a deux cycles complets derrière lui : au
 * rang {@see self::EARLY}, sa classe est encore `window_too_short` quand celle du siège 0 est déjà lue.
 */
final class FlowReaderPlayedSessionTest extends KernelTestCase
{
    use PlayedSessionFixture;

    private const STEPS = 80;

    private const RANK = 80;

    private const EARLY = 60;

    public function testTheOneTurnWindowAndTheFourFlowsAreReadInMidGame(): void
    {
        $session = $this->playedSession(self::STEPS);
        $reader = new FlowReader();

        foreach ([0, 1] as $seat) {
            $history = $this->histories()->forSeat($session, $seat, self::RANK);
            $window = $reader->windowOneTurn($history, $seat);
            self::assertNotNull($window, (string) $seat);
            [$from, $to] = $window->ranks;
            $this->assertATurnStartOf($history, $seat, $from);
            self::assertLessThan($to, $from);
            self::assertLessThanOrEqual(self::RANK, $to);

            $terms = $reader->readOneTurn($history, $seat);
            self::assertCount(8, $terms);
            foreach ($terms as $name => $term) {
                self::assertSame(TermStatus::Measured, $term->status, sprintf('%s, seat %d', $name, $seat));
            }
            if (false !== getenv('FLOW_READER_DUMP')) {
                // `make test` ne la pose pas : la sortie sert à publier les valeurs dans la fiche
                fwrite(\STDERR, sprintf("seat %d window [%d, %d]\n", $seat, $from, $to));
                foreach ($terms as $name => $term) {
                    fwrite(\STDERR, sprintf("  %s = %s\n", $name, var_export($term->value, true)));
                }
            }
        }
    }

    public function testTheSecondPlayerHasNoPreviousCycleYetWhenTheFirstHasOne(): void
    {
        $session = $this->playedSession(self::STEPS);
        $reader = new FlowReader();

        $first = $reader->readOneTurn($this->histories()->forSeat($session, 0, self::EARLY), 0);
        $second = $reader->readOneTurn($this->histories()->forSeat($session, 1, self::EARLY), 1);

        self::assertSame(TermStatus::Measured, $first['rune_income:one_turn']->status);
        self::assertSame(FlowReader::WINDOW_TOO_SHORT, $second['rune_income:one_turn']->reason);
        self::assertSame(TermStatus::Measured, $second['rune_income:one_turn:delta']->status);
    }

    private function histories(): PublicHistoryFactory
    {
        $histories = static::getContainer()->get(PublicHistoryFactory::class);
        \assert($histories instanceof PublicHistoryFactory);

        return $histories;
    }

    /** Le pas `$rank` ouvre un tour du siège, antérieur au tour courant, et le pas d'avant est d'un autre tour. */
    private function assertATurnStartOf(PublicHistory $history, int $seat, int $rank): void
    {
        $facts = new PublicFactsReader();
        $current = $facts->read($history->last()->projection)->turn->number;
        $turn = $facts->read($history->upTo($rank)->last()->projection)->turn;
        self::assertSame($seat, $turn->player);
        self::assertLessThan($current, $turn->number);
        self::assertSame($rank, $history->upTo($rank)->last()->rank);
        if ($rank > 0) {
            $before = $facts->read($history->upTo($rank - 1)->last()->projection)->turn;
            self::assertNotSame([$turn->number, $turn->player], [$before->number, $before->player]);
        }
    }
}
