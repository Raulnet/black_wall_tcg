<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Command\CyberpunkGameMeasureCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * `cyberpunk:game:measure` (cyberpunk E8/5.1, E8/5.2) on the tracked corpus and lists: every ordered pair replays to
 * the byte, its setup and its whole game, every game ends, and the tracked report `document/engine/measure.md` is the one the engine writes today — the guard of
 * `make cyberpunk-game-measure-check`, run by `make test` too. No database, no kernel.
 */
final class CyberpunkGameMeasureCommandTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../../../..';

    public function test_every_pair_replays_to_the_byte_and_the_tracked_report_is_up_to_date(): void
    {
        $tester = new CommandTester(new CyberpunkGameMeasureCommand(self::ROOT));

        $status = $tester->execute(['--format' => 'json', '--check' => true]);

        $display = $tester->getDisplay();
        self::assertSame(Command::SUCCESS, $status, $display);
        $runs = json_decode(substr($display, 0, (int) strrpos($display, '}') + 1), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($runs);
        self::assertCount(64, $runs['baseline']);
        self::assertCount(512, $runs['plans']);
        self::assertSame([null], array_values(array_unique(array_column(
            [...$runs['baseline'], ...$runs['plans']],
            'failure',
        ))));
        self::assertSame([3], array_values(array_unique(array_column($runs['baseline'], 'facts'))));
        self::assertCount(64, $runs['games']);
        self::assertSame([null], array_values(array_unique(array_column($runs['games'], 'failure'))));
        self::assertNotContains(null, array_column($runs['games'], 'cause'), 'every game has ended');
    }

    public function test_an_unknown_format_is_refused(): void
    {
        $tester = new CommandTester(new CyberpunkGameMeasureCommand(self::ROOT));

        self::assertSame(Command::INVALID, $tester->execute(['--format' => 'csv']));
    }

    public function test_a_speed_without_a_pass_is_refused(): void
    {
        $tester = new CommandTester(new CyberpunkGameMeasureCommand(self::ROOT));

        self::assertSame(Command::INVALID, $tester->execute(['--speed' => '0']));
        self::assertStringContainsString('--speed', $tester->getDisplay());
    }
}
