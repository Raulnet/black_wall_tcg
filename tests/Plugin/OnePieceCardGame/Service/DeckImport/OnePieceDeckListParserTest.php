<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\DeckImport;

use App\Plugin\OnePieceCardGame\Service\DeckImport\DeckListForm;
use App\Plugin\OnePieceCardGame\Service\DeckImport\DeckListIssue;
use App\Plugin\OnePieceCardGame\Service\DeckImport\DeckListIssueKind;
use App\Plugin\OnePieceCardGame\Service\DeckImport\DeckListWithoutName;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckListParser;
use App\Plugin\OnePieceCardGame\Service\DeckImport\ParsedDeckList;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **A One Piece deck list, read as the format of `Resources/Decks/CLAUDE.md` writes it** (one-piece E2/2.1).
 *
 * The card numbers are real numbers of the tracked corpus (`Cards/cards.normalized.json`), one per form it prints.
 * Since E2/2.1.1 it also reads the JSON array of onepiecetopdecks (ADR 0198): the `testJson…` cases below; the line
 * cases above them are those of E2/2.1, unchanged.
 */
final class OnePieceDeckListParserTest extends TestCase
{
    private const CORPUS = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame/Cards/cards.normalized.json';

    public function testBothLineFormsAreReadInTheOrderOfTheFile(): void
    {
        $list = $this->parse("# Rouge Luffy\n1xOP16-001\n4 ST21-014\n2xEB02-001\n3 PRB02-001\n1xP-001");

        self::assertSame('Rouge Luffy', $list->name);
        self::assertSame(
            ['OP16-001' => 1, 'ST21-014' => 4, 'EB02-001' => 2, 'PRB02-001' => 3, 'P-001' => 1],
            $list->quantities(),
        );
        self::assertSame([2, 3, 4, 5, 6], array_map(static fn ($line): int => $line->line, $list->lines));
        self::assertTrue($list->report->isEmpty());
    }

    public function testANameAfterTheNumberIsToleratedAndIgnored(): void
    {
        $list = $this->parse("# Deck\n4xOP16-001 Monkey D. Luffy\n2 ST21-014\tZoro");

        self::assertSame(['OP16-001' => 4, 'ST21-014' => 2], $list->quantities());
        self::assertTrue($list->report->isEmpty());
    }

    public function testBlankLinesAndCommentsAreIgnoredAnywhereEvenBeforeTheName(): void
    {
        $list = $this->parse("\xEF\xBB\xBF\r\n// exporté le 15\r\n\r\n#   Deck démo  \r\n// le Leader\r\n\r\n1xOP16-001\r\n");

        self::assertSame('Deck démo', $list->name);
        self::assertSame(['OP16-001' => 1], $list->quantities());
        self::assertSame(7, $list->lines[0]->line);
        self::assertTrue($list->report->isEmpty());
    }

    /**
     * @return iterable<string, array{string, DeckListIssueKind}>
     */
    public static function refusals(): iterable
    {
        yield 'no quantity' => ['OP16-001', DeckListIssueKind::Unreadable];
        yield 'spaced x' => ['4 x OP16-001', DeckListIssueKind::Unreadable];
        yield 'capital X' => ['4XOP16-001', DeckListIssueKind::Unreadable];
        yield 'lower-case number' => ['4xop16-001', DeckListIssueKind::Unreadable];
        yield 'not a number' => ['4xLuffy', DeckListIssueKind::Unreadable];
        yield 'a second name' => ['# Autre nom', DeckListIssueKind::Unreadable];
        yield 'zero' => ['0xOP16-001', DeckListIssueKind::NonPositiveQuantity];
        yield 'negative' => ['-2 OP16-001', DeckListIssueKind::NonPositiveQuantity];
        yield 'parallel printing' => ['1xOP16-001_p1', DeckListIssueKind::PrintingId];
        yield 'reprint' => ['2 P-001_r1 Luffy', DeckListIssueKind::PrintingId];
    }

    #[DataProvider('refusals')]
    public function testEveryOtherLineIsRefusedWithItsLineNumberAndNothingIsGuessed(
        string $line,
        DeckListIssueKind $kind,
    ): void {
        $list = $this->parse("# Deck\n4xST21-014\n" . $line . "\n1xOP16-001");

        self::assertSame(['ST21-014' => 4, 'OP16-001' => 1], $list->quantities());
        self::assertEquals([new DeckListIssue(3, $kind, $line)], $list->report->issues);
        self::assertEquals($list->report->issues, $list->report->refusals());
    }

    public function testTwoLinesOfTheSameNumberAddUpAndTheReportSaysSo(): void
    {
        $list = $this->parse("# Deck\n2xOP16-001\n4 ST21-014\n2 OP16-001\n1xOP16-001");

        self::assertSame(['OP16-001' => 5, 'ST21-014' => 4], $list->quantities());
        self::assertSame(2, $list->lines[0]->line);
        self::assertSame(
            [
                ['line' => 4, 'kind' => 'merged', 'text' => '2 OP16-001'],
                ['line' => 5, 'kind' => 'merged', 'text' => '1xOP16-001'],
            ],
            $list->report->toArray(),
        );
        self::assertSame([], $list->report->refusals());
        self::assertCount(2, $list->report->of(DeckListIssueKind::Merged));
    }

    public function testARefusedLineIsNotAddedToTheSameNumber(): void
    {
        $list = $this->parse("# Deck\n2xOP16-001\n0xOP16-001\n1xOP16-001_p1");

        self::assertSame(['OP16-001' => 2], $list->quantities());
        self::assertSame(
            [DeckListIssueKind::NonPositiveQuantity, DeckListIssueKind::PrintingId],
            array_map(static fn (DeckListIssue $issue): DeckListIssueKind => $issue->kind, $list->report->issues),
        );
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function namelessFiles(): iterable
    {
        yield 'empty' => ['', 'vide'];
        yield 'only comments' => ["// rien\n\n", 'vide'];
        yield 'a card first' => ["\n4xOP16-001\n# Deck", 'Ligne 2'];
        yield 'an empty name' => ["// x\n#  \n4xOP16-001", 'Ligne 2'];
    }

    #[DataProvider('namelessFiles')]
    public function testAFileWithoutANameIsTheOnlyThingItThrowsOn(string $text, string $message): void
    {
        $this->expectException(DeckListWithoutName::class);
        $this->expectExceptionMessage($message);

        $this->parse($text);
    }

    /**
     * The motif is the corpus's: every card number it tracks reads as a card, every printing id as a refusal.
     */
    public function testEveryNumberAndPrintingOfTheTrackedCorpusIsClassified(): void
    {
        /** @var array{cards: list<array{number: string, printings: list<array{id: string}>}>} $corpus */
        $corpus = json_decode((string) file_get_contents(self::CORPUS), true, flags: \JSON_THROW_ON_ERROR);
        $cards = $printings = [];
        foreach ($corpus['cards'] as $card) {
            $cards[] = '1x' . $card['number'];
            foreach ($card['printings'] as $printing) {
                if ($printing['id'] !== $card['number']) {
                    $printings[] = '1x' . $printing['id'];
                }
            }
        }
        $list = $this->parse("# Corpus\n" . implode("\n", array_merge($cards, $printings)));

        self::assertCount(\count($cards), $list->lines);
        self::assertNotSame([], $printings);
        self::assertCount(\count($printings), $list->report->of(DeckListIssueKind::PrintingId));
        self::assertCount(\count($printings), $list->report->issues);
    }

    public function testJsonOneElementPerCopyAddsUpWithoutAMergedNotice(): void
    {
        $list = $this->parse(
            "\xEF\xBB\xBF \n"
            . '["Koala","OP16-001","ST21-014","P-001","ST21-014","EB02-001","ST21-014","PRB02-001"]' . "\n",
        );

        self::assertSame(DeckListForm::JsonArray, $list->form);
        self::assertSame('Koala', $list->name);
        self::assertSame(
            ['OP16-001' => 1, 'ST21-014' => 3, 'P-001' => 1, 'EB02-001' => 1, 'PRB02-001' => 1],
            $list->quantities(),
        );
        self::assertSame([2, 3, 4, 6, 8], array_map(static fn ($line): int => $line->line, $list->lines));
        self::assertTrue($list->report->isEmpty());
    }

    public function testTheLineFormStaysTheDefaultAndSaysLigne(): void
    {
        $list = $this->parse("# Deck\n1xOP16-001");

        self::assertSame(DeckListForm::Lines, $list->form);
        self::assertSame('ligne 4', $list->form->locus(4));
        self::assertSame('élément 4', DeckListForm::JsonArray->locus(4));
    }

    /**
     * @return iterable<string, array{string, DeckListIssueKind, string}>
     */
    public static function jsonRefusals(): iterable
    {
        yield 'parallel printing' => ['"OP16-001_p1"', DeckListIssueKind::PrintingId, '"OP16-001_p1"'];
        yield 'reprint' => ['"P-001_r1"', DeckListIssueKind::PrintingId, '"P-001_r1"'];
        yield 'empty string' => ['""', DeckListIssueKind::Unreadable, '""'];
        yield 'a quantity in the element' => ['"4xOP16-001"', DeckListIssueKind::Unreadable, '"4xOP16-001"'];
        yield 'lower case' => ['"op16-001"', DeckListIssueKind::Unreadable, '"op16-001"'];
        yield 'padded' => ['" OP16-001"', DeckListIssueKind::Unreadable, '" OP16-001"'];
        yield 'a name' => ['"Luffy"', DeckListIssueKind::Unreadable, '"Luffy"'];
        yield 'an integer' => ['16', DeckListIssueKind::Unreadable, '16'];
        yield 'null' => ['null', DeckListIssueKind::Unreadable, 'null'];
        yield 'an array' => ['["OP16-001"]', DeckListIssueKind::Unreadable, '["OP16-001"]'];
        yield 'an object' => ['{"n":4}', DeckListIssueKind::Unreadable, '{"n":4}'];
    }

    #[DataProvider('jsonRefusals')]
    public function testJsonEveryOtherElementIsRefusedWithItsPositionInTheArray(
        string $element,
        DeckListIssueKind $kind,
        string $text,
    ): void {
        $list = $this->parse('["Deck","ST21-014",' . $element . ',"OP16-001","ST21-014"]');

        self::assertSame(['ST21-014' => 2, 'OP16-001' => 1], $list->quantities());
        self::assertEquals([new DeckListIssue(3, $kind, $text)], $list->report->issues);
        self::assertEquals($list->report->issues, $list->report->refusals());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function namelessJson(): iterable
    {
        yield 'invalid JSON' => ['["Deck","OP16-001"', 'JSON valide'];
        yield 'trailing comma' => ['["Deck","OP16-001",]', 'JSON valide'];
        yield 'empty array' => ['[]', 'tableau non vide'];
        yield 'a card first' => ['["OP16-001","ST21-014"]', 'premier élément'];
        yield 'a printing first' => ['["OP16-001_p1","ST21-014"]', 'premier élément'];
        yield 'a blank name' => ['["  ","OP16-001"]', 'premier élément'];
        yield 'a number first' => ['[16,"OP16-001"]', 'premier élément'];
    }

    #[DataProvider('namelessJson')]
    public function testJsonWithoutANameThrowsAsAFileWithoutAName(string $text, string $message): void
    {
        $this->expectException(DeckListWithoutName::class);
        $this->expectExceptionMessage($message);

        $this->parse($text);
    }

    public function testJsonANameOnlyIsAnEmptyListNotARefusal(): void
    {
        $list = $this->parse('[" Deck vide "]');

        self::assertSame('Deck vide', $list->name);
        self::assertSame([], $list->lines);
        self::assertTrue($list->report->isEmpty());
    }

    private function parse(string $text): ParsedDeckList
    {
        return (new OnePieceDeckListParser())->parse($text);
    }
}
