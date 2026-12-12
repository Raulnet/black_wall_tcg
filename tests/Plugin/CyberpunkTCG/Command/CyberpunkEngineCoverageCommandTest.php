<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstCorpus;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstRun;
use App\Plugin\CyberpunkTCG\Command\CyberpunkEngineCoverageCommand;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCoverage;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/** `cyberpunk:engine:coverage` (cyberpunk E8/1.6): its guard, its writing, its Set and its formats — no database. */
final class CyberpunkEngineCoverageCommandTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../../../..';

    public function test_the_tracked_register_is_the_one_the_code_gives(): void
    {
        $tester = new CommandTester($this->command(self::ROOT));

        self::assertSame(Command::SUCCESS, $tester->execute(['--check' => true]));
        self::assertStringContainsString('welcometonightcityretail', $tester->getDisplay());
    }

    public function test_the_guard_reddens_on_a_file_that_differs_and_writing_repairs_it(): void
    {
        $directory = sys_get_temp_dir() . '/cyberpunk-engine-coverage-' . bin2hex(random_bytes(4));
        $file = $directory . '/' . EngineCoverage::PATH;
        mkdir(\dirname($file), 0o777, true);
        $tracked = (string) file_get_contents(self::ROOT . '/' . EngineCoverage::PATH);
        file_put_contents($file, str_replace('"executed": 2,', '"executed": 1,', $tracked));
        $tester = new CommandTester($this->command($directory));

        try {
            self::assertSame(Command::FAILURE, $tester->execute(['--check' => true]));
            self::assertSame(Command::SUCCESS, $tester->execute([]));
            self::assertSame($tracked, file_get_contents($file));
            // E8/2.23.5: no line is skipped any more, so the unknown cause is given to the first one executed
            $hard = preg_replace('/"state": "executed"/', '"state": "skipped", "cause": "hard"', $tracked, 1);
            file_put_contents($file, (string) $hard);
            $this->expectExceptionMessage('« hard » is not a cause of the register');
            $tester->execute(['--check' => true]);
        } finally {
            unlink($file);
            rmdir(\dirname($file));
            rmdir(\dirname($file, 2));
            rmdir($directory);
        }
    }

    public function test_one_set_in_markdown_and_json(): void
    {
        $tester = new CommandTester($this->command(self::ROOT));

        $tester->execute(['--check' => true, '--set' => 'arasakademodeck', '--format' => 'markdown']);
        self::assertStringContainsString('| arasakademodeck | 14 | 12 | 14 | 14 | 0 | 5 |', $tester->getDisplay());
        self::assertStringNotContainsString('welcometonightcityretail', $tester->getDisplay());

        $tester->execute(['--check' => true, '--set' => 'nope']);
        self::assertSame(Command::INVALID, $tester->getStatusCode());

        $tester->execute(['--check' => true, '--format' => 'xml']);
        self::assertSame(Command::INVALID, $tester->getStatusCode());
    }

    private function command(string $projectDir): CyberpunkEngineCoverageCommand
    {
        return new CyberpunkEngineCoverageCommand($projectDir, new CyberpunkAstRun(self::ROOT, new CyberpunkAstCorpus()));
    }
}
