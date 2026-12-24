<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstCorpus;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstRun;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstVocabulary;
use App\Plugin\CyberpunkTCG\Ast\NativeCards;
use App\Plugin\CyberpunkTCG\Command\CyberpunkCardsNativeCommand;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/** `cyberpunk:cards:native` (cyberpunk E11/1.4): its guard and its writing — no database. */
final class CyberpunkCardsNativeCommandTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../../../..';

    public function test_the_tracked_export_is_the_compilation_of_now(): void
    {
        $tester = new CommandTester(self::command(self::ROOT));

        self::assertSame(Command::SUCCESS, $tester->execute(['--check' => true]));
        self::assertStringContainsString('156 cards', $tester->getDisplay());
    }

    public function test_the_guard_reddens_on_a_file_that_differs_and_writing_repairs_it(): void
    {
        $directory = sys_get_temp_dir() . '/cyberpunk-cards-native-' . bin2hex(random_bytes(4));
        foreach ([CyberpunkGame::CORPUS_PATH, CyberpunkAstRun::SCHEMA] as $path) {
            self::copy(self::ROOT . '/' . $path, $directory . '/' . $path);
        }
        foreach (glob(self::ROOT . '/' . CyberpunkAstVocabulary::DIRECTORY . '/*.json') ?: [] as $file) {
            self::copy($file, $directory . '/' . CyberpunkAstVocabulary::DIRECTORY . '/' . basename($file));
        }
        $tester = new CommandTester(self::command($directory));

        try {
            self::assertSame(Command::FAILURE, $tester->execute(['--check' => true]), 'no file');
            self::assertSame(Command::SUCCESS, $tester->execute([]));
            $export = $directory . '/' . NativeCards::EXPORT;
            self::assertSame(file_get_contents(self::ROOT . '/' . NativeCards::EXPORT), file_get_contents($export));
            file_put_contents($export, str_replace('"verb":"draw"', '"verb":"drew"', (string) file_get_contents($export)));
            self::assertSame(Command::FAILURE, $tester->execute(['--check' => true]), 'an altered export');
        } finally {
            exec('rm -rf ' . escapeshellarg($directory));
        }
    }

    private static function command(string $root): CyberpunkCardsNativeCommand
    {
        return new CyberpunkCardsNativeCommand($root, new CyberpunkAstRun($root, new CyberpunkAstCorpus()));
    }

    private static function copy(string $from, string $to): void
    {
        is_dir(\dirname($to)) || mkdir(\dirname($to), 0o775, true);
        copy($from, $to);
    }
}
