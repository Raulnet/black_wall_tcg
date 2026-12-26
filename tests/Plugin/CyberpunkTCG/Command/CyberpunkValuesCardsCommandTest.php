<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Ast\NativeCards;
use App\Plugin\CyberpunkTCG\Command\CyberpunkValuesCardsCommand;
use App\Plugin\CyberpunkTCG\Values\CardConversions;
use App\Plugin\CyberpunkTCG\Values\CardConversionsPage;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/** `cyberpunk:values:cards` (cyberpunk E16/2.2): its guard, its writing and its one-card display — no database. */
final class CyberpunkValuesCardsCommandTest extends TestCase
{
    private const string ROOT = __DIR__.'/../../../..';

    public function testTheTrackedFilesAreTheDerivationOfNow(): void
    {
        $tester = new CommandTester(new CyberpunkValuesCardsCommand(self::ROOT));

        self::assertSame(Command::SUCCESS, $tester->execute(['--check' => true]), $tester->getDisplay());
    }

    public function testTheGuardReddensOnACorpusThatMovedAndWritingRepairsIt(): void
    {
        $directory = sys_get_temp_dir().'/cyberpunk-values-cards-'.bin2hex(random_bytes(4));
        $schemas = CyberpunkValuesCardsCommand::SCHEMAS;
        foreach ([
            NativeCards::EXPORT, CyberpunkValuesCardsCommand::MARKS, CyberpunkValuesCardsCommand::VALUES,
            $schemas.'ValueMarks.schema.json', $schemas.'CardConversions.schema.json',
        ] as $path) {
            is_dir(\dirname($directory.'/'.$path)) || mkdir(\dirname($directory.'/'.$path), 0o775, true);
            copy(self::ROOT.'/'.$path, $directory.'/'.$path);
        }
        $tester = new CommandTester(new CyberpunkValuesCardsCommand($directory));

        try {
            self::assertSame(Command::FAILURE, $tester->execute(['--check' => true]), 'no file');
            self::assertSame(Command::SUCCESS, $tester->execute([]));
            foreach ([CardConversions::TRACKED, CardConversionsPage::TRACKED] as $path) {
                self::assertFileEquals(self::ROOT.'/'.$path, $directory.'/'.$path);
            }
            $export = $directory.'/'.NativeCards::EXPORT;
            file_put_contents($export, str_replace('"verb":"draw"', '"verb":"drew"', (string) file_get_contents($export)));
            self::assertSame(Command::FAILURE, $tester->execute(['--check' => true]), 'another corpus');
        } finally {
            exec('rm -rf '.escapeshellarg($directory));
        }
    }

    public function testItPrintsOneCardAndRefusesAnUnknownSlug(): void
    {
        $tester = new CommandTester(new CyberpunkValuesCardsCommand(self::ROOT));

        self::assertSame(Command::SUCCESS, $tester->execute(['--card' => 'wakako-okada-peace-and-harmony']));
        self::assertStringContainsString('"rate": "spent_card_to_eddies"', $tester->getDisplay());
        self::assertSame(Command::FAILURE, $tester->execute(['--card' => 'nobody']));
    }
}
