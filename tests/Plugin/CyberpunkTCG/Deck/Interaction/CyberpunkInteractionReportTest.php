<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Interaction;

use App\Plugin\CyberpunkTCG\Command\CyberpunkInteractionsReportCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * **`cyberpunk:interactions:report`** (cyberpunk E5/2.9): the keys counted on the tracked corpus and the ten tracked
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

        self::assertSame(156, $report['corpus']['cards']);
        $rows = array_column($report['keys'], null, 'key');
        self::assertSame(
            ['bbg_meta_2026', 'gig_control_ggy', 'hanako_control_bbg', 'ideal_blue_mono_bbb', 'ola_rrg',
                'ola_rrg_jackie', 'ola_rry', 'relic_smasher_yyy', 'yyr', 'yyr_river'],
            array_keys($rows['zone:trash']['decks']),
        );
        self::assertSame(['own' => 0, 'self' => 0, 'rival' => 1], $rows['rival:event:steal']['demand']);
        self::assertSame(['text' => 0, 'text_to_rival' => 0, 'characteristic' => 0], $rows['rival:event:steal']['provide']);
        self::assertSame(0, $rows['tag:ARASAKA']['provide']['text']);
        self::assertGreaterThan(0, $rows['tag:ARASAKA']['provide']['characteristic']);
        self::assertArrayNotHasKey('tag:NOMAD', $rows, 'a tag nothing demands is not a row');

        // cyberpunk E2/2.8 (ADR 0603): the compiler resolves the pronouns and carries the side of an attack's or a
        // fight's target; the survey forced three allegiances by hand, the CardAst now says them. What stays unread is
        // Burn Bright's two nodes, `[BREACH]` and `[CHROME X]` waiting for their rules (ADR 0805, cyberpunk E1/1.7).
        self::assertSame(
            [['Wired Reaver', 'unparsed'], ["Zhuo: Maine's Answer", 'unparsed']],
            array_map(static fn (array $row): array => [$row['card'], $row['reason']], $report['unread']),
        );
        foreach (['rival:tag:AI', 'rival:tag:CORPO', 'rival:keyword:blocker'] as $key) {
            self::assertSame(1, $rows[$key]['demand']['rival'], $key);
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
