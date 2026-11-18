<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Console;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Fiche 4.2 — `onepiece:game:skipped` and `onepiece:engine:coverage` are registered although they live under `Game/`;
 * the first plays its games and writes nothing, the second's guard is green on the tracked ledger.
 */
final class OnePieceCoverageCommandsTest extends KernelTestCase
{
    public function test_the_report_of_a_game_is_json_with_its_sections(): void
    {
        $tester = self::tester('onepiece:game:skipped');
        $tester->execute(['--deck1' => 'black_teach_sabotee_yp_11_08_2026', '--deck2' => 'robin_dalen_11_12_2026',
            '--runs' => '1', '--turns' => '6', '--format' => 'json']);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
        $report = json_decode($tester->getDisplay(), true);
        self::assertIsArray($report);
        self::assertSame(1, $report['games']);
        foreach (['questions', 'byCause', 'singletons', 'cards', 'blind'] as $key) {
            self::assertArrayHasKey($key, $report);
        }
    }

    public function test_a_lone_deck_or_an_unknown_format_is_refused(): void
    {
        $tester = self::tester('onepiece:game:skipped');
        self::assertSame(Command::INVALID, $tester->execute(['--deck1' => 'robin_dalen_11_12_2026']));
        self::assertSame(Command::INVALID, $tester->execute(['--format' => 'yaml']));
        self::assertSame(Command::INVALID, self::tester('onepiece:engine:coverage')->execute(['--view' => 'nope']));
    }

    public function test_the_guard_is_green_on_the_tracked_ledger_and_the_ast_view_is_json(): void
    {
        $check = self::tester('onepiece:engine:coverage');
        $check->execute(['--check' => true]);
        self::assertSame(Command::SUCCESS, $check->getStatusCode(), $check->getDisplay());

        $view = self::tester('onepiece:engine:coverage');
        $view->execute(['--view' => 'ast', '--format' => 'json']);
        $cards = json_decode($view->getDisplay(), true);
        self::assertIsArray($cards);
        // Empty since E4/5.1.5 (schema 1.8): no card of the lists keeps a remainder of cause `ast`.
        self::assertSame([], $cards);
    }

    public function test_the_measure_of_the_draft_is_json_with_no_duration_and_the_same_bytes_twice(): void
    {
        $displays = [];
        foreach ([1, 2] as $run) {
            $tester = self::tester('onepiece:draft:measure');
            $tester->execute(['--runs' => '1', '--turns' => '4', '--format' => 'json']);
            self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
            $displays[$run] = $tester->getDisplay();
        }
        self::assertSame($displays[1], $displays[2]);
        $report = json_decode($displays[1], true);
        self::assertIsArray($report);
        self::assertSame(7, $report['games']);
        self::assertSame(7, $report['replay']['identical']);
        foreach (['ends', 'turns', 'facts', 'pairs', 'bytes', 'buffer', 'offers', 'windows'] as $key) {
            self::assertArrayHasKey($key, $report);
        }
        self::assertStringNotContainsString('seconde', $displays[1]);
        self::assertSame(Command::INVALID, self::tester('onepiece:draft:measure')->execute(['--runs' => '0']));
    }

    private static function tester(string $name): CommandTester
    {
        return new CommandTester((new Application(self::bootKernel()))->find($name));
    }
}
