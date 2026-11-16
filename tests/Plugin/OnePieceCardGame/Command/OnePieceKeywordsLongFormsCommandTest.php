<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Command;

use App\Plugin\OnePieceCardGame\Ast\Assembly\TrackedCardCorpus;
use App\Plugin\OnePieceCardGame\Command\OnePieceKeywordsLongFormsCommand;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceLongFormGuard;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * **The long-form guard** (one-piece E4/2.4.3, ADR 0221) on the tracked corpus: the cards that print a declared long
 * form, the neighbour that shares its stem, a report that exits 0 unless asked to fail — and a reminder between
 * parentheses never counted as a long form.
 */
final class OnePieceKeywordsLongFormsCommandTest extends TestCase
{
    private const PLUGIN = __DIR__ . '/../../../../src/Plugin/OnePieceCardGame';
    private const KEYWORDS = self::PLUGIN . '/Resources/Dictionary/keywords.json';

    private ?string $keywords = null;

    protected function tearDown(): void
    {
        if ($this->keywords !== null && is_file($this->keywords)) {
            unlink($this->keywords);
        }

        parent::tearDown();
    }

    public function testTheTrackedCorpusPrintsTheDeclaredFormOnEightCardsAndOneNeighbour(): void
    {
        $tester = self::tester(self::KEYWORDS);
        $tester->execute(['--format' => 'json']);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        $report = json_decode($tester->getDisplay(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame(
            ['EB02-019', 'OP04-096', 'OP07-032', 'OP11-001', 'OP11-027', 'OP11-031', 'OP14-090', 'P-091'],
            array_column($report['declared'], 'card'),
        );
        self::assertSame(['OP08-043'], array_column($report['neighbours'], 'card'));
        self::assertSame('can attack', $report['neighbours'][0]['stem']);
        self::assertStringStartsWith('can attack unless', $report['neighbours'][0]['text']);
    }

    public function testItFailsOnANeighbourOnlyWhenAsked(): void
    {
        $tester = self::tester(self::KEYWORDS);

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertStringContainsString('OP08-043', $tester->getDisplay());
        self::assertSame(Command::FAILURE, $tester->execute(['--fail-on-neighbour' => true]));
        self::assertSame(Command::INVALID, $tester->execute(['--format' => 'xml']));
    }

    /**
     * `[Rush]`'s reminder, « This card can attack on the turn in which it is played », is printed on 66 cards — all
     * between parentheses. Declared as a long form, it is found on none: a reminder is never a long form.
     */
    public function testAReminderBetweenParenthesesIsNeverALongForm(): void
    {
        $document = json_decode((string) file_get_contents(self::KEYWORDS), true, 512, \JSON_THROW_ON_ERROR);
        foreach ($document['keywords'] as &$keyword) {
            if ($keyword['id'] === 'rush') {
                $keyword['english']['longForms'] = [['form' => 'can attack on the turn in which it is played',
                    'card' => 'OP01-008', 'stem' => 'can attack on', 'distinct' => 'test']];
            }
        }
        unset($keyword);
        $this->keywords = (string) tempnam(sys_get_temp_dir(), 'keywords');
        file_put_contents($this->keywords, json_encode($document, \JSON_THROW_ON_ERROR));
        $tester = self::tester($this->keywords);
        $tester->execute(['--format' => 'json']);

        $report = json_decode($tester->getDisplay(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame([], array_values(array_filter($report['declared'], static fn (array $d): bool
            => $d['keyword'] === 'rush')));
        self::assertSame([], array_values(array_filter($report['neighbours'], static fn (array $n): bool
            => $n['keyword'] === 'rush')));
    }

    private static function tester(string $keywords): CommandTester
    {
        $corpus = new TrackedCardCorpus(self::PLUGIN . '/Cards/cards.normalized.json', self::PLUGIN
            . '/Resources/Dictionary');

        return new CommandTester(new OnePieceKeywordsLongFormsCommand(new OnePieceLongFormGuard($corpus, $keywords)));
    }
}
