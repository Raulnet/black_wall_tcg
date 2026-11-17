<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Console;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * `onepiece:game:draft` is registered by Symfony although it lives under `Game/`, says how each game finished,
 * writes the same bytes twice for the same inputs, and writes nothing in a dry run.
 */
final class OnePieceGameDraftCommandTest extends KernelTestCase
{
    private const array DECKS = [
        '--deck1' => 'black_teach_sabotee_yp_11_08_2026',
        '--deck2' => 'robin_dalen_11_12_2026',
    ];

    public function test_two_runs_at_the_same_seed_write_the_same_bytes(): void
    {
        $relative = 'var/onepiece/games-test/' . bin2hex(random_bytes(4)) . '.json';
        $path = self::projectDir() . '/' . $relative;
        $bytes = [];
        for ($run = 0; $run < 2; ++$run) {
            $tester = self::tester();
            $tester->execute([...self::DECKS, '--seed' => '9', '--turns' => '6', '--output' => $relative]);
            self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
            self::assertStringContainsString('Graine 9 : arrêtée à la limite de 6 tours', $tester->getDisplay());
            $bytes[] = (string) file_get_contents($path);
            unlink($path);
        }

        self::assertSame($bytes[0], $bytes[1]);
        self::assertStringNotContainsString(self::projectDir(), $bytes[0]);
    }

    public function test_a_dry_run_of_several_games_writes_nothing_and_summarises(): void
    {
        $tester = self::tester();
        $tester->execute([...self::DECKS, '--seed' => '3', '--runs' => '3', '--turns' => '4', '--dry-run' => true]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        $display = $tester->getDisplay();
        foreach ([3, 4, 5] as $seed) {
            self::assertStringContainsString(sprintf('Graine %d : arrêtée', $seed), $display);
        }
        self::assertStringContainsString('rien écrit (--dry-run)', $display);
        self::assertStringContainsString('parties par seconde', $display);
    }

    public function test_an_unknown_deck_or_policy_is_refused(): void
    {
        $tester = self::tester();
        self::assertSame(Command::INVALID, $tester->execute(['--deck1' => 'nope', '--deck2' => 'nope']));
        self::assertSame(Command::INVALID, $tester->execute([...self::DECKS, '--policy1' => 'best_score']));
        self::assertSame(Command::INVALID, $tester->execute([...self::DECKS, '--runs' => '2', '--output' => 'x.json']));
    }

    private static function tester(): CommandTester
    {
        return new CommandTester((new Application(self::bootKernel()))->find('onepiece:game:draft'));
    }

    private static function projectDir(): string
    {
        return dirname(__DIR__, 5);
    }
}
