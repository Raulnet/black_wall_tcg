<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native\Measure;

use App\Plugin\CyberpunkTCG\Game\Measure\GameReport;
use App\Plugin\CyberpunkTCG\Game\Measure\GameRun;
use App\Plugin\CyberpunkTCG\Native\Measure\MeasuredPair;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeGameCheck;
use PHPUnit\Framework\TestCase;

/** The guard of the native engine (cyberpunk E11/5.1): which game it names, on runs written by hand. */
final class NativeGameCheckTest extends TestCase
{
    public function test_the_same_games_give_the_section_to_the_byte_and_php_plays_nothing(): void
    {
        self::assertSame([], self::differences(self::report(self::runs()), self::runs()));
    }

    public function test_a_row_that_differs_names_its_game_and_its_columns(): void
    {
        $played = [self::runs()[0], self::game(1, ['winner' => 1, 'fingerprint' => str_repeat('b', 64)])];

        self::assertSame(
            ['a contre b, graine 1 : Vainqueur 1 au lieu de 0, Empreinte `bbbbbbbbbbbb` au lieu de `aaaaaaaaaaaa`'],
            self::differences(self::report(self::runs()), $played),
        );
    }

    public function test_a_game_on_one_side_only_is_named(): void
    {
        $two = self::runs();

        self::assertSame(
            ['a contre b, graine 1 : jouée, absente du rapport suivi'],
            self::differences(self::report([$two[0]]), $two),
        );
        self::assertSame(
            ['a contre b, graine 1 : dans le rapport suivi, non jouée'],
            self::differences(self::report($two), [$two[0]]),
        );
    }

    /** The end of a fingerprint and the card of a skipped effect are in no row: the PHP engine names the game. */
    public function test_a_difference_no_row_shows_is_named_by_the_php_engine(): void
    {
        $skipped = self::game(1, ['skipped' => ['other-card' => ['ability' => 1]]]);
        $hashed = self::game(1, ['fingerprint' => str_repeat('a', 63) . 'b']);

        foreach (['skipped' => $skipped, 'fingerprint' => $hashed] as $field => $run) {
            self::assertSame(
                ['a contre b, graine 1 : ' . $field . ' (comparés au moteur PHP)'],
                self::differences(self::report(self::runs()), [self::runs()[0], $run], self::reference(...)),
            );
        }
    }

    public function test_a_report_that_is_no_longer_the_php_engine_s_is_said(): void
    {
        $stale = str_replace('## Les issues', '## Les fins', self::report(self::runs()));

        $said = self::differences($stale, self::runs(), self::reference(...));

        self::assertCount(1, $said);
        self::assertStringStartsWith('aucune partie ne diffère du moteur PHP', $said[0]);
    }

    public function test_a_report_without_its_section_is_a_difference(): void
    {
        self::assertSame(
            ['le rapport suivi ne porte aucune section des parties entières'],
            self::differences('', self::runs()),
        );
    }

    /**
     * @param list<GameRun>                         $runs
     * @param \Closure(MeasuredPair): GameRun|null $reference
     *
     * @return list<string>
     */
    private static function differences(string $report, array $runs, ?\Closure $reference = null): array
    {
        return NativeGameCheck::differences(
            $report,
            array_map(static fn (GameRun $run): MeasuredPair => new MeasuredPair('a', 'b', $run->seed, '', ''), $runs),
            $runs,
            $reference ?? static fn (): never => self::fail('The PHP engine plays.'),
        );
    }

    private static function reference(MeasuredPair $pair): GameRun
    {
        return self::runs()[$pair->seed];
    }

    /** @param list<GameRun> $runs */
    private static function report(array $runs): string
    {
        return "# La mise en place\n\n| `a` | `b` | 1 |\n\n" . (new GameReport($runs))->markdown();
    }

    /** @return list<GameRun> */
    private static function runs(): array
    {
        return [self::game(0), self::game(1)];
    }

    /** @param array<string, mixed> $changed */
    private static function game(int $seed, array $changed = []): GameRun
    {
        return new GameRun(...$changed + [
            'first' => 'a', 'second' => 'b', 'seed' => $seed, 'winner' => 0, 'cause' => 'seven_gigs', 'turn' => 9,
            'firstPlayer' => 0, 'steps' => ['fight' => 2], 'actions' => ['attack' => 3], 'facts' => 40, 'stolen' => 5,
            'skipped' => ['some-card' => ['ability' => 1]], 'executed' => ['some-card' => 2], 'endBytes' => 11000,
            'factsBytes' => 9000, 'fingerprint' => str_repeat('a', 64), 'failure' => null,
        ]);
    }
}
