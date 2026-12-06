<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Interaction;

use App\Plugin\CyberpunkTCG\Command\CyberpunkInteractionsReportCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * **`cyberpunk:interactions:report`** (cyberpunk E5/2.9): the keys counted on the tracked corpus and the eight tracked
 * deck lists, without a database. What the test holds is the shape and the reading rules, not a number to retrieve:
 * the counts are published in the task, confronted with the survey 0.2.
 */
final class CyberpunkInteractionReportTest extends TestCase
{
    public function testItCountsTheCorpusAndTheEightListsWithoutADatabase(): void
    {
        $tester = new CommandTester(new CyberpunkInteractionsReportCommand(CorpusOf::ROOT));
        self::assertSame(Command::SUCCESS, $tester->execute(['--format' => 'json']));
        $report = json_decode($tester->getDisplay(), true, 512, \JSON_THROW_ON_ERROR);

        self::assertSame(154, $report['corpus']['cards']);
        $rows = array_column($report['keys'], null, 'key');
        self::assertSame(
            ['gig_control', 'hanako_control', 'ideal_blue_mono', 'ola_rrg', 'ola_rry', 'rare_totem_s_yyr', 'relic_smasher', 'yyr'],
            array_keys($rows['zone:trash']['decks']),
        );
        self::assertSame(['own' => 0, 'self' => 0, 'rival' => 1], $rows['rival:event:steal']['demand']);
        self::assertSame(['text' => 0, 'text_to_rival' => 0, 'characteristic' => 0], $rows['rival:event:steal']['provide']);
        self::assertSame(0, $rows['tag:ARASAKA']['provide']['text']);
        self::assertGreaterThan(0, $rows['tag:ARASAKA']['provide']['characteristic']);
        self::assertArrayNotHasKey('tag:NOMAD', $rows, 'a tag nothing demands is not a row');

        $unread = array_unique(array_column($report['unread'], 'card'));
        foreach (['Take Control', 'Johnny Silverhand: Never Stop Fighting', 'Valentino Guerrera'] as $card) {
            self::assertContains($card, $unread, 'the survey forced its allegiance; the index names it');
        }
    }

    public function testTheMarkdownFormatIsTheTaskTable(): void
    {
        $tester = new CommandTester(new CyberpunkInteractionsReportCommand(CorpusOf::ROOT));
        self::assertSame(Command::SUCCESS, $tester->execute(['--format' => 'markdown']));

        self::assertStringContainsString('| `zone:trash` |', $tester->getDisplay());
        self::assertSame(Command::INVALID, $tester->execute(['--format' => 'csv']));
    }
}
