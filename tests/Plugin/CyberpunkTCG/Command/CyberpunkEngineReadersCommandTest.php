<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Command\CyberpunkEngineReadersCommand;
use App\Plugin\CyberpunkTCG\Native\Retirement\RetirementReport;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * `cyberpunk:engine:readers` (cyberpunk E12/0.1): its counts, its guard and its formats — no database. The guard is
 * proved on a copy of the repository made of links, to which one file is added.
 */
final class CyberpunkEngineReadersCommandTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../../../..';
    private const string PLUGIN = '/src/Plugin/CyberpunkTCG';
    private const string ROGUE = self::PLUGIN . '/Rogue/RogueReader.php';

    private ?string $copy = null;

    protected function tearDown(): void
    {
        if (null !== $this->copy) {
            self::remove($this->copy);
        }
    }

    public function test_every_reader_of_the_engine_has_a_sheet_and_no_gap_is_declared(): void
    {
        $tester = $this->tester(self::ROOT);

        self::assertSame(Command::SUCCESS, $tester->execute(['--format' => 'json'], [
            'capture_stderr_separately' => true,
        ]));
        $inventory = json_decode($tester->getDisplay(), true, 512, \JSON_THROW_ON_ERROR);
        \assert(\is_array($inventory));
        self::assertSame(
            $inventory['total'],
            array_sum(array_column($inventory['lines'], 'files')),
        );
        self::assertSame([], array_filter(array_column($inventory['lines'], 'gap')));
        self::assertSame(Command::SUCCESS, $tester->execute(['--strict' => true]));
    }

    public function test_the_guard_reddens_on_a_new_reader_without_a_sheet(): void
    {
        $this->copy = self::linkedCopy();
        $tester = $this->tester($this->copy);
        $tester->execute(['--write' => true]);
        self::assertSame(Command::SUCCESS, $tester->execute(['--check' => true]));

        mkdir(\dirname($this->copy . self::ROGUE));
        file_put_contents($this->copy . self::ROGUE, "<?php\nnamespace App\\Plugin\\CyberpunkTCG\\Rogue;\n"
            . "final class RogueReader { public ?\\App\\Plugin\\CyberpunkTCG\\Game\\State\\GameState \$state; }\n");

        self::assertSame(Command::FAILURE, $tester->execute([]));
        self::assertStringContainsString('1 ligne(s) sans fiche', $tester->getDisplay());
        self::assertStringContainsString(ltrim(self::ROGUE, '/'), $tester->getDisplay());
        self::assertSame(Command::FAILURE, $tester->execute(['--write' => true]), 'writing it down does not assign it');
        self::assertSame(Command::FAILURE, $tester->execute(['--check' => true]));

        self::remove(\dirname($this->copy . self::ROGUE));
        self::assertSame(1, $tester->execute(['--check' => true]), 'the report is stale');
        self::assertStringContainsString("n'est plus", $tester->getDisplay());
    }

    public function test_the_markdown_is_the_report_and_an_unknown_format_is_refused(): void
    {
        $tester = $this->tester(self::ROOT);

        $tester->execute(['--format' => 'markdown'], ['capture_stderr_separately' => true]);
        self::assertStringStartsWith('# Le retrait du moteur PHP', $tester->getDisplay());
        self::assertStringContainsString('| **Total** |', $tester->getDisplay());

        self::assertSame(Command::INVALID, $tester->execute(['--format' => 'xml']));
    }

    private function tester(string $projectDir): CommandTester
    {
        return new CommandTester(new CyberpunkEngineReadersCommand($projectDir));
    }

    /** The repository by links, its plugin's directory and the report's being real ones. */
    private static function linkedCopy(): string
    {
        $copy = sys_get_temp_dir() . '/cyberpunk-engine-readers-' . bin2hex(random_bytes(4));
        $report = \dirname('/' . RetirementReport::PATH);
        $real = ['', '/src', '/src/Plugin', self::PLUGIN, self::PLUGIN . '/document', $report];
        foreach ($real as $directory) {
            mkdir($copy . $directory);
            foreach (new \FilesystemIterator((string) realpath(self::ROOT . $directory)) as $entry) {
                \assert($entry instanceof \SplFileInfo);
                $path = $directory . '/' . $entry->getFilename();
                if (!\in_array($path, $real, true) && '/' . RetirementReport::PATH !== $path) {
                    symlink($entry->getPathname(), $copy . $path);
                }
            }
        }

        return $copy;
    }

    /** A link is removed, never followed. */
    private static function remove(string $path): void
    {
        if (is_link($path) || is_file($path)) {
            unlink($path);

            return;
        }
        foreach (new \FilesystemIterator($path) as $entry) {
            \assert($entry instanceof \SplFileInfo);
            self::remove($entry->getPathname());
        }
        rmdir($path);
    }
}
