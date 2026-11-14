<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\RuleImport;

use App\Core\Rule\Entity\RuleKind;
use App\Core\Rule\Import\ParsedRule;
use App\Core\Rule\Import\RulebookParseResult;
use App\Plugin\OnePieceCardGame\Service\RuleImport\OnePieceRulebookParser;
use PHPUnit\Framework\TestCase;

/**
 * The One Piece « Règles complètes » 1.2.1 read end to end, then the two failures the parser
 * must report rather than swallow.
 *
 * **Every count below is a MEASUREMENT of the document** (task 1.1 of one-piece/E0, re-read by
 * this parser), not a threshold: a revision of the rules moves them, and that is the result to
 * read, not a defect to silence.
 */
final class OnePieceRulebookParserTest extends TestCase
{
    private const DOCUMENT = '/src/Plugin/OnePieceCardGame/document/OnePiece_Regles_completes_fr_FR.md';

    private OnePieceRulebookParser $parser;

    protected function setUp(): void
    {
        $this->parser = new OnePieceRulebookParser();
    }

    public function test_it_accounts_for_every_line_of_the_real_rulebook(): void
    {
        $result = $this->parser->parse($this->document());

        $kinds = ['part' => 0, 'section' => 0, 'rule' => 0];
        $depths = [];
        foreach ($result->rules as $entry) {
            ++$kinds[$entry->kind->value];
            $depths[$entry->depth] = ($depths[$entry->depth] ?? 0) + 1;
        }
        ksort($depths);

        // Measured: 11 chapters, 474 entries — 485 in all, the count of task 1.1.
        self::assertSame(['part' => 0, 'section' => 11, 'rule' => 474], $kinds);
        self::assertSame([1 => 11, 2 => 64, 3 => 221, 4 => 149, 5 => 36, 6 => 4], $depths);
        // No line unclassified, no orphan, no duplicate: all three would land here.
        self::assertSame([], $result->unrecognised);
        // The four header lines: title, version, date, « Contenu des Règles complètes ».
        self::assertSame(4, $result->prose);
        self::assertSame('28/08/2026', $result->version);
    }

    public function test_every_entry_hangs_under_a_number_printed_before_it(): void
    {
        $seen = [];
        foreach ($this->parser->parse($this->document())->rules as $position => $entry) {
            self::assertSame($position, $entry->position);
            self::assertNull($entry->partIndex, 'This rulebook has no part above its chapters.');
            self::assertArrayNotHasKey($entry->ruleIndex, $seen);

            if ($entry->kind === RuleKind::Rule) {
                self::assertArrayHasKey((string) $entry->parentIndex, $seen, $entry->ruleIndex);
                self::assertSame(explode('.', $entry->ruleIndex)[0], $entry->sectionIndex);
            }

            $seen[$entry->ruleIndex] = true;
        }
    }

    /**
     * ADR 0183: the five numbers the PDF prints off-form (`2-13`, `3-1-3`, `8-1-3-4` without their
     * final dot, `8.4.`, `8.6.3.` with dots) are written in the common form by the converter, so they
     * are ordinary entries here — with their parent, and the document's text.
     */
    public function test_the_five_numbers_printed_off_form_are_ordinary_entries(): void
    {
        $rules = $this->byIndex($this->parser->parse($this->document()));

        $expected = [
            '2.13' => ['2', 231],
            '3.1.3' => ['3.1', 265],
            '8.1.3.4' => ['8.1.3', 687],
            '8.4' => ['8', 761],
            '8.6.3' => ['8.6', 809],
        ];
        foreach ($expected as $index => [$parent, $line]) {
            self::assertArrayHasKey($index, $rules);
            self::assertSame([$parent, $line], [$rules[$index]->parentIndex, $rules[$index]->sourceLine]);
        }
        self::assertSame('Activation et résolution', $rules['8.4']->text);
        self::assertSame('Rareté', $rules['2.13']->text);
    }

    /**
     * The PDF's dashed form is not a form of this document: a line written with it is reported.
     */
    public function test_a_number_written_with_dashes_is_reported_not_read(): void
    {
        $result = $this->parser->parse(implode("\n", ['## 1. Chapitre', '1.1. Intitulé', '1-1-1. Texte.']));

        self::assertSame([['line' => 3, 'content' => '1-1-1. Texte.']], $result->unrecognised);
        self::assertCount(2, $result->rules);
    }

    public function test_it_reads_three_entries_word_for_word_at_three_depths(): void
    {
        $rules = $this->byIndex($this->parser->parse($this->document()));

        $chapter = $rules['7'];
        self::assertSame(RuleKind::Section, $chapter->kind);
        self::assertSame('Attaques de carte et combats', $chapter->title);
        self::assertSame('Attaques de carte et combats', $chapter->text);
        self::assertSame(1, $chapter->depth);
        self::assertNull($chapter->parentIndex);
        self::assertNull($chapter->sectionIndex);

        // A bare label stays a rule with no title — the convention of the two other parsers.
        $label = $rules['1.1'];
        self::assertSame(RuleKind::Rule, $label->kind);
        self::assertSame('Nombre de joueurs', $label->text);
        self::assertNull($label->title);
        self::assertSame(
            [2, '1', '1', 11],
            [$label->depth, $label->parentIndex, $label->sectionIndex, $label->sourceLine],
        );

        $deep = $rules['7.1.4.1.1.3'];
        self::assertSame(
            'Si les dégâts subis sont de 2 ou plus à cause d\'un effet tel que [Double attaque], '
                . 'répétez 7.1.4.1.1.2. autant de fois que de dégâts subis.',
            $deep->text,
        );
        self::assertSame(
            [6, '7.1.4.1.1', '7', 633],
            [$deep->depth, $deep->parentIndex, $deep->sectionIndex, $deep->sourceLine],
        );
    }

    public function test_a_line_that_is_neither_chapter_nor_entry_is_reported_not_skipped(): void
    {
        $result = $this->parser->parse(implode("\n", [
            '# Titre',
            'Dernière mise à jour : 01/01/2027',
            '## 1. Chapitre',
            '1.1. Intitulé',
            'une ligne de suite égarée',
            '1.1.1. Texte.',
        ]));

        self::assertSame(2, $result->prose);
        self::assertSame('01/01/2027', $result->version);
        self::assertSame([['line' => 5, 'content' => 'une ligne de suite égarée']], $result->unrecognised);
        self::assertSame(
            ['1', '1.1', '1.1.1'],
            array_map(static fn (ParsedRule $rule): string => $rule->ruleIndex, $result->rules),
        );
    }

    public function test_an_entry_whose_parent_is_missing_is_reported_with_its_number_and_kept(): void
    {
        $result = $this->parser->parse(implode("\n", [
            '## 1. Chapitre',
            '1.1. Intitulé',
            '1.2.1. Un enfant sans parent.',
            '1.1. Intitulé répété',
        ]));

        self::assertSame([
            [
                'line' => 3,
                'content' => 'orphan 1.2.1: parent 1.2 is not printed above it — 1.2.1. Un enfant sans parent.',
            ],
            ['line' => 4, 'content' => 'duplicate 1.1: already printed above — 1.1. Intitulé répété'],
        ], $result->unrecognised);
        self::assertCount(4, $result->rules, 'A misplaced entry keeps its text: it is reported, not dropped.');
        self::assertNull($result->version);
    }

    /**
     * @return array<int|string, ParsedRule> a chapter number is an integer key, as PHP casts it
     */
    private function byIndex(RulebookParseResult $result): array
    {
        $byIndex = [];
        foreach ($result->rules as $entry) {
            $byIndex[$entry->ruleIndex] = $entry;
        }

        return $byIndex;
    }

    private function document(): string
    {
        $contents = file_get_contents(dirname(__DIR__, 5) . self::DOCUMENT);
        self::assertIsString($contents);

        return $contents;
    }
}
