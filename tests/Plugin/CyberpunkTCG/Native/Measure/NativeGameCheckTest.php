<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native\Measure;

use App\Plugin\CyberpunkTCG\Native\Measure\Measurement;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeGameCheck;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeGameRun;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeSetupRun;
use PHPUnit\Framework\TestCase;

/** The guard of the native engine (cyberpunk E11/5.1, E12/4.5): what it names, on runs written by hand. */
final class NativeGameCheckTest extends TestCase
{
    public function test_the_same_report_has_no_difference(): void
    {
        self::assertSame([], NativeGameCheck::differences(self::report(), self::report()));
    }

    public function test_a_row_that_differs_names_its_game_and_its_columns(): void
    {
        $game = self::game(1, ['winner' => 1, 'fingerprint' => str_repeat('b', 64)]);

        self::assertSame(
            ['a contre b, graine 1 : Vainqueur 1 au lieu de 0, Empreinte `bbbbbbbbbbbb` au lieu de `aaaaaaaaaaaa`'],
            NativeGameCheck::differences(self::report(), self::report(games: [self::game(0), $game])),
        );
        self::assertSame(
            ['mise en place a contre b, graine 1 : Tirages 5 au lieu de 4'],
            NativeGameCheck::differences(
                self::report(),
                self::report(setups: [self::opening(0), self::opening(1, ['draws' => 5]), self::opening(0, plan: 'x')]),
            ),
        );
    }

    public function test_a_game_on_one_side_only_is_named(): void
    {
        $one = self::report(games: [self::game(0)]);

        self::assertSame(
            ['a contre b, graine 1 : jouée, absente du rapport suivi'],
            NativeGameCheck::differences($one, self::report()),
        );
        self::assertSame(
            ['a contre b, graine 1 : dans le rapport suivi, non jouée'],
            NativeGameCheck::differences(self::report(), $one),
        );
    }

    /** The card of a skipped effect and the plans are in no row by pair: the lines that say them are given. */
    public function test_a_difference_no_row_shows_is_named_by_its_lines(): void
    {
        $skipped = self::game(1, ['skipped' => ['other-card' => ['play' => 1]]]);
        $said = NativeGameCheck::differences(self::report(), self::report(games: [self::game(0), $skipped]));

        self::assertStringMatchesFormat(
            'ligne %d : « | `other-card` | 1 | `play` 1 | » au lieu de « | `some-card` | 2 | `play` 2 | »',
            $said[1],
        );

        $plan = self::report(setups: [self::opening(0), self::opening(1), self::opening(0, ['steps' => 9], 'x')]);
        self::assertStringContainsString(
            '« | `x` | 1 | 9 → 9 | 4 → 4 | 3 | 1 | » au lieu de « | `x` | 1 | 5 → 5 | 4 → 4 | 3 | 1 | »',
            implode("\n", NativeGameCheck::differences(self::report(), $plan)),
        );
    }

    public function test_the_lines_named_are_bounded(): void
    {
        $said = NativeGameCheck::differences(self::report(), "décalé\n" . self::report());

        self::assertCount(21, $said);
        self::assertStringMatchesFormat('et %d autres lignes', $said[20]);
    }

    public function test_a_report_without_its_section_is_a_difference(): void
    {
        self::assertSame(
            ['le rapport suivi ne porte aucune section des parties entières'],
            NativeGameCheck::differences('', self::report()),
        );
    }

    /**
     * @param list<NativeSetupRun>|null $setups
     * @param list<NativeGameRun>|null  $games
     */
    private static function report(?array $setups = null, ?array $games = null): string
    {
        return Measurement::native(
            ['a', 'b'],
            $setups ?? [self::opening(0), self::opening(1), self::opening(0, plan: 'x')],
            $games ?? [self::game(0), self::game(1)],
            '',
        )->report();
    }

    /** @param array<string, mixed> $changed */
    private static function opening(int $seed, array $changed = [], string $plan = 'baseline'): NativeSetupRun
    {
        return new NativeSetupRun(...$changed + [
            'first' => 'a', 'second' => 'b', 'seed' => $seed, 'plan' => $plan, 'steps' => 5, 'throws' => 1,
            'requests' => 3, 'facts' => 3, 'draws' => 4, 'states' => 9, 'originBytes' => 11000,
            'arrivalBytes' => 11500, 'factsBytes' => 400, 'statesBytes' => 99000,
            'fingerprint' => str_repeat('a', 64), 'failure' => null,
        ]);
    }

    /** @param array<string, mixed> $changed */
    private static function game(int $seed, array $changed = []): NativeGameRun
    {
        return new NativeGameRun(...$changed + [
            'first' => 'a', 'second' => 'b', 'seed' => $seed, 'winner' => 0, 'cause' => 'seven_gigs', 'turn' => 9,
            'firstPlayer' => 0, 'steps' => ['fight' => 2], 'actions' => ['attack' => 3], 'facts' => 40, 'stolen' => 5,
            'skipped' => ['some-card' => ['play' => 1]], 'executed' => ['some-card' => 2], 'endBytes' => 11000,
            'factsBytes' => 9000, 'fingerprint' => str_repeat('a', 64), 'failure' => null,
        ]);
    }
}
