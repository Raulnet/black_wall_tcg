<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Command\CyberpunkInvariantsVectorCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/** `cyberpunk:invariants:vector` (cyberpunk E11/2.2): its guard and what the vector covers — no database. */
final class CyberpunkInvariantsVectorCommandTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../../../..';

    public function test_the_tracked_vector_is_the_one_php_reports(): void
    {
        $tester = new CommandTester(new CyberpunkInvariantsVectorCommand(self::ROOT));

        self::assertSame(Command::SUCCESS, $tester->execute(['--check' => true]));
        self::assertStringContainsString('82 cases, 65 places', $tester->getDisplay());
    }

    public function test_every_place_is_aimed_at_and_every_aimed_case_breaks_something(): void
    {
        $command = new CyberpunkInvariantsVectorCommand(self::ROOT);
        $cases = $command->cases();
        $aimed = array_unique(array_filter(array_column($cases, 'invariant')));

        self::assertCount($command->places(), $aimed, 'one aimed invariant per place that writes a message');
        foreach ($cases as $case) {
            self::assertSame(null === $case['invariant'], [] === $case['violations'], $case['name']);
        }
    }

    public function test_the_guard_reddens_on_a_vector_that_differs(): void
    {
        $directory = sys_get_temp_dir() . '/cyberpunk-invariants-vector-' . bin2hex(random_bytes(4));
        $states = $directory . '/' . CyberpunkInvariantsVectorCommand::STATES;
        mkdir($states, 0o775, true);
        foreach (glob(self::ROOT . '/' . CyberpunkInvariantsVectorCommand::STATES . '/*.json') ?: [] as $state) {
            copy($state, $states . '/' . basename($state));
        }
        $file = $directory . '/' . CyberpunkInvariantsVectorCommand::PATH;
        $tracked = (string) file_get_contents(self::ROOT . '/' . CyberpunkInvariantsVectorCommand::PATH);
        $tester = new CommandTester(new CyberpunkInvariantsVectorCommand($directory));

        try {
            self::assertSame(Command::FAILURE, $tester->execute(['--check' => true]), 'no file');
            self::assertSame(Command::SUCCESS, $tester->execute([]));
            self::assertSame($tracked, file_get_contents($file));
            file_put_contents($file, str_replace('appears twice in the game.', 'appears twice.', $tracked));
            self::assertSame(Command::FAILURE, $tester->execute(['--check' => true]), 'a message that differs');
        } finally {
            array_map(unlink(...), [...glob($states . '/*.json') ?: [], $file]);
            rmdir($states);
            rmdir(\dirname($states));
            rmdir(\dirname($states, 2));
            rmdir(\dirname($states, 3));
            rmdir($directory);
        }
    }
}
