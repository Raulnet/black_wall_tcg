<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckList;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListLine;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListParser;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListRefusal;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListRefusalReason as Reason;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The deck list parser — cyberpunk E4/2.1: one case per form of line, the reference deck whole, a sideboard, the
 * refusals, and the invariant that every line of the text is read, ignored or refused.
 */
final class CyberpunkDeckListParserTest extends TestCase
{
    private const string DECK = '/src/Plugin/CyberpunkTCG/Resources/Decks/gig_control_ggy.txt';

    public function testTheReferenceDeckReadsWhole(): void
    {
        $list = $this->parse((string) file_get_contents(dirname(__DIR__, 4).self::DECK));

        self::assertSame('gig control GGY', $list->title);
        self::assertTrue($list->isReadable());
        self::assertSame([], $list->countGaps());
        self::assertSame(
            ['Legends' => 3, 'Units' => 15, 'Gears' => 12, 'Programs' => 13],
            array_combine(
                array_map(static fn ($h): string => $h->heading, $list->headings),
                array_map(static fn ($h): int => $h->read, $list->headings),
            ),
        );
        self::assertSame(3, $list->quantity(CyberpunkDeckSection::Legends));
        self::assertSame(40, $list->quantity(CyberpunkDeckSection::Main));
        self::assertSame(0, $list->quantity(CyberpunkDeckSection::Sideboard));
        self::assertCount(18, $list->lines);
        self::assertSame('Hanako Arasaka: Daughter of the Emperor', $list->lines[0]->displayName());
        $this->assertEveryLineHasOneOutcome($list);
    }

    public function testACardLineWithASubtitle(): void
    {
        $line = $this->onlyLine("# d\n// Legends (1)\n1 Kerry Eurodyne: Axe, Attitude, Audience");

        self::assertSame(1, $line->quantity);
        self::assertSame('Kerry Eurodyne', $line->name);
        self::assertSame('Axe, Attitude, Audience', $line->subtitle);
        self::assertSame(CyberpunkDeckSection::Legends, $line->section);
        self::assertSame(3, $line->lineNumber);
    }

    public function testACardLineWithoutASubtitle(): void
    {
        $line = $this->onlyLine("# d\n// Units (3)\n3 Corpo Security");

        self::assertSame('Corpo Security', $line->name);
        self::assertNull($line->subtitle);
        self::assertSame('Corpo Security', $line->displayName());
        self::assertSame(CyberpunkDeckSection::Main, $line->section);
        self::assertSame('Units', $line->heading);
    }

    public function testTheThreeMainHeadingsAreOneSection(): void
    {
        $list = $this->parse("# d\n// Units\n2 A\n// Gears\n3 B\n// Programs\n4 C");

        self::assertSame(9, $list->quantity(CyberpunkDeckSection::Main));
        $headings = array_map(static fn ($l): string => $l->heading, $list->lines);
        self::assertSame(['Units', 'Gears', 'Programs'], $headings);
    }

    public function testToleratedSpellings(): void
    {
        $list = $this->parse("\u{FEFF}#  d  \r\n//legends (1)\r\n  1 X: Y   \r\n// UNITS(2)\r\n2 corpo security\r\n");

        self::assertSame('d', $list->title);
        self::assertSame([], $list->refusals);
        self::assertSame(['Legends', 'Units'], array_map(static fn ($h): string => $h->heading, $list->headings));
        self::assertSame('corpo security', $list->lines[1]->name);
        self::assertSame(5, $list->lineCount);
        $this->assertEveryLineHasOneOutcome($list);
    }

    public function testBlankLinesAndCommentsAreIgnoredAndCounted(): void
    {
        $list = $this->parse("# d\n\n// a note on this deck\n// Units (1)\n\n1 A\n");

        self::assertSame([2 => 'blank', 3 => 'comment', 5 => 'blank'], $list->ignored);
        self::assertSame(6, $list->lineCount);
        $this->assertEveryLineHasOneOutcome($list);
    }

    public function testASideboard(): void
    {
        $list = $this->parse("# d\n// Legends (1)\n1 L: S\n// Units (2)\n2 A\n// Sideboard (3)\n2 A\n1 L: S");

        self::assertTrue($list->isReadable());
        self::assertSame(3, $list->quantity(CyberpunkDeckSection::Sideboard));
        self::assertSame(2, $list->quantity(CyberpunkDeckSection::Main));
        self::assertSame(CyberpunkDeckSection::Sideboard, $list->lines[3]->section);
    }

    public function testTheSameCardOnTwoLinesStaysTwoLines(): void
    {
        $list = $this->parse("# d\n// Units (3)\n1 A\n2 A");

        self::assertCount(2, $list->lines);
        self::assertSame(3, $list->quantity(CyberpunkDeckSection::Main));
    }

    public function testACountGapIsReportedWithoutRefusingTheList(): void
    {
        $list = $this->parse("# d\n// Units (15)\n3 A\n// Gears\n2 B");

        self::assertTrue($list->isReadable());
        self::assertCount(1, $list->countGaps());
        self::assertSame(15, $list->countGaps()[0]->announced);
        self::assertSame(3, $list->countGaps()[0]->read);
        self::assertFalse($list->headings[1]->hasGap());
    }

    public function testAListWithoutTitleIsNotReadableButRefusesNoLine(): void
    {
        $list = $this->parse("// Units (1)\n1 A");

        self::assertNull($list->title);
        self::assertSame([], $list->refusals);
        self::assertFalse($list->isReadable());
    }

    /**
     * @return iterable<string, array{string, int, Reason}>
     */
    public static function refusals(): iterable
    {
        yield 'a second title' => ["# d\n// Units\n# e", 3, Reason::MisplacedTitle];
        yield 'an empty title' => ["#\n// Units", 1, Reason::EmptyTitle];
        yield 'an unknown heading' => ["# d\n// Eddies (5)", 2, Reason::UnknownHeading];
        yield 'a count without parentheses' => ["# d\n// Units 15", 2, Reason::MalformedHeading];
        yield 'a count that is not an integer' => ["# d\n// Units (x)", 2, Reason::MalformedHeading];
        yield 'a card before any heading' => ["# d\n3 A", 2, Reason::CardBeforeHeading];
        yield 'no quantity' => ["# d\n// Units\nCorpo Security", 3, Reason::MissingQuantity];
        yield 'a quantity after its x' => ["# d\n// Units\nx3 Corpo Security", 3, Reason::MissingQuantity];
        yield 'a zero quantity' => ["# d\n// Units\n0 A", 3, Reason::ZeroQuantity];
        yield 'a decimal quantity' => ["# d\n// Units\n2.5 A", 3, Reason::QuantityNotAnInteger];
        yield 'a quantity glued to x' => ["# d\n// Units\n3x A", 3, Reason::QuantityNotAnInteger];
        yield 'a quantity alone' => ["# d\n// Units\n3", 3, Reason::MissingName];
        yield 'an empty subtitle' => ["# d\n// Units\n3 A:", 3, Reason::MissingName];
        yield 'an empty name' => ["# d\n// Units\n3 : B", 3, Reason::MissingName];
    }

    #[DataProvider('refusals')]
    public function testEachRefusalNamesItsLineAndReason(string $text, int $line, Reason $reason): void
    {
        $list = $this->parse($text);

        self::assertSame([[$line, $reason]], array_map(
            static fn (CyberpunkDeckListRefusal $refusal): array => [$refusal->lineNumber, $refusal->reason],
            $list->refusals,
        ));
        self::assertFalse($list->isReadable());
        self::assertStringStartsWith(sprintf('line %d ', $line), $list->refusals[0]->message());
        $this->assertEveryLineHasOneOutcome($list);
    }

    public function testTheCardsUnderARefusedHeadingAreRefusedNotFiledUnderThePreviousOne(): void
    {
        $list = $this->parse("# d\n// Units (1)\n1 A\n// Eddies (2)\n2 B");

        self::assertSame(1, $list->quantity(CyberpunkDeckSection::Main));
        self::assertSame([Reason::UnknownHeading, Reason::CardBeforeHeading], array_map(
            static fn (CyberpunkDeckListRefusal $refusal): Reason => $refusal->reason,
            $list->refusals,
        ));
    }

    public function testAnEmptyTextHasNoLine(): void
    {
        $list = $this->parse('');

        self::assertSame(0, $list->lineCount);
        self::assertNull($list->title);
    }

    public function testEveryReasonHasAMessageAndACase(): void
    {
        $covered = array_map(static fn (array $case): Reason => $case[2], iterator_to_array(self::refusals()));
        $covered[] = Reason::CardBeforeHeading;
        foreach (Reason::cases() as $reason) {
            self::assertNotSame('', $reason->message());
            self::assertContains($reason, $covered, $reason->name.' has no refusal case');
        }
    }

    private function onlyLine(string $text): CyberpunkDeckListLine
    {
        $list = $this->parse($text);
        self::assertSame([], $list->refusals);
        self::assertCount(1, $list->lines);

        return $list->lines[0];
    }

    private function parse(string $text): CyberpunkDeckList
    {
        return (new CyberpunkDeckListParser())->parse($text);
    }

    private function assertEveryLineHasOneOutcome(CyberpunkDeckList $list): void
    {
        $numbers = array_merge(
            null === $list->titleLine ? [] : [$list->titleLine],
            array_map(static fn ($h): int => $h->lineNumber, $list->headings),
            array_map(static fn ($l): int => $l->lineNumber, $list->lines),
            array_map(static fn ($r): int => $r->lineNumber, $list->refusals),
            array_keys($list->ignored),
        );
        sort($numbers);

        self::assertSame([] === $numbers ? [] : range(1, $list->lineCount), $numbers);
        self::assertSame($list->lineCount, $list->readLineCount() + count($list->refusals) + count($list->ignored));
    }
}
