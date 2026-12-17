<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstCorpus;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstRun;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstVocabulary;
use App\Plugin\CyberpunkTCG\Command\CyberpunkCardsNativeCommand;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Service\Native\CardAstCensus;
use App\Plugin\CyberpunkTCG\Service\Native\NativeCards;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/** `cyberpunk:cards:native` (cyberpunk E11/1.4): its guard, its writing, the blind census — no database. */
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
            foreach ([NativeCards::EXPORT, NativeCards::VECTOR] as $path) {
                self::assertSame(file_get_contents(self::ROOT . '/' . $path), file_get_contents($directory . '/' . $path));
            }
            $export = $directory . '/' . NativeCards::EXPORT;
            file_put_contents($export, str_replace('"verb":"draw"', '"verb":"drew"', (string) file_get_contents($export)));
            self::assertSame(Command::FAILURE, $tester->execute(['--check' => true]), 'an altered export');
        } finally {
            exec('rm -rf ' . escapeshellarg($directory));
        }
    }

    public function test_the_blind_census_counts_every_kind_verb_and_keyword_at_any_depth(): void
    {
        $artifact = [
            'status' => 'complete',
            'computedFrom' => ['keywords' => '1.3'],
            'lines' => [[
                'genre' => 'triggered', 'status' => 'read', 'keywords' => ['blocker'],
                'ability' => ['triggers' => [['kind' => 'keyword', 'keyword' => 'attack']], 'effects' => [[
                    'kind' => 'instruction', 'verb' => 'draw',
                    'target' => ['verb' => 'discard', 'antecedent' => ['verbs' => ['steal', 'fight']]],
                ]]],
            ]],
        ];

        $census = CardAstCensus::count([$artifact]);

        self::assertSame(['instruction' => 1, 'keyword' => 1], $census['nodeKinds']);
        self::assertSame(['discard' => 1, 'draw' => 1, 'fight' => 1, 'steal' => 1], $census['verbs']);
        self::assertSame(['attack' => 1, 'blocker' => 1], $census['keywords'], 'computedFrom.keywords is a version');
        self::assertSame(1, $census['lines']);
    }

    public function test_the_two_unread_lines_of_burn_bright_are_exported_as_such(): void
    {
        $vector = json_decode((string) file_get_contents(self::ROOT . '/' . NativeCards::VECTOR), true);

        self::assertIsArray($vector);
        self::assertSame(156, $vector['header']['census']['artifacts']);
        self::assertSame(2, $vector['header']['census']['lineStatus']['unparsed']);
        self::assertSame(2, $vector['header']['census']['nodeKinds']['unparsed']);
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
