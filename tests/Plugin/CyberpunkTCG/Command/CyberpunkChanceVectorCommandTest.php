<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Command\CyberpunkChanceVectorCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/** `cyberpunk:chance:vector` (cyberpunk E11/1.3): its guard, its writing and what the vector covers — no database. */
final class CyberpunkChanceVectorCommandTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../../../..';

    public function test_the_tracked_vector_is_the_one_php_draws(): void
    {
        $tester = new CommandTester(new CyberpunkChanceVectorCommand(self::ROOT));

        self::assertSame(Command::SUCCESS, $tester->execute(['--check' => true]));
        self::assertStringContainsString('1120 draws', $tester->getDisplay());
        self::assertStringContainsString(\PHP_VERSION, $tester->getDisplay());
    }

    public function test_the_guard_reddens_on_a_vector_that_differs_and_writing_repairs_it(): void
    {
        $directory = sys_get_temp_dir() . '/cyberpunk-chance-vector-' . bin2hex(random_bytes(4));
        $file = $directory . '/' . CyberpunkChanceVectorCommand::PATH;
        $tracked = (string) file_get_contents(self::ROOT . '/' . CyberpunkChanceVectorCommand::PATH);
        $tester = new CommandTester(new CyberpunkChanceVectorCommand($directory));

        try {
            self::assertSame(Command::FAILURE, $tester->execute(['--check' => true]), 'no file');
            self::assertSame(Command::SUCCESS, $tester->execute([]));
            self::assertSame($tracked, file_get_contents($file));
            file_put_contents($file, str_replace('"php":"' . \PHP_VERSION, '"php":"8.3.0', $tracked));
            self::assertSame(Command::FAILURE, $tester->execute(['--check' => true]), 'another PHP version');
        } finally {
            is_file($file) && unlink($file);
            for ($dir = \dirname($file); str_starts_with($dir, $directory); $dir = \dirname($dir)) {
                rmdir($dir);
            }
        }
    }

    public function test_the_vector_covers_every_size_and_the_ranges_the_fiche_asks(): void
    {
        $draws = CyberpunkChanceVectorCommand::draws();
        $shuffles = array_values(array_filter($draws, static fn (array $draw): bool => isset($draw['shuffle'])));
        $integers = array_values(array_filter($draws, static fn (array $draw): bool => isset($draw['between'])));
        $sizes = array_unique(array_column($shuffles, 'shuffle'));
        sort($sizes);
        $ranges = array_map(
            static fn (mixed $range): string => (string) json_encode($range),
            array_column($integers, 'between'),
        );
        $pinned = array_values(array_filter(
            $shuffles,
            static fn (array $draw): bool => 7 === $draw['seed'] && 0 === $draw['rank'] && 10 === $draw['shuffle'],
        ));

        self::assertGreaterThanOrEqual(1000, \count($draws));
        self::assertSame(range(1, 60), $sizes);
        self::assertContains('[1,20]', $ranges);
        self::assertContains('[1,6]', $ranges);
        self::assertSame(
            [0, 8, 6, 2, 1, 7, 4, 9, 3, 5],
            $pinned[0]['value'] ?? null,
            'the result SeededChanceTest pins: seed 7, rank 0',
        );
    }
}
