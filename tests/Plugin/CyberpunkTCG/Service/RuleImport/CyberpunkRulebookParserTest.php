<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\RuleImport;

use App\Core\Rule\Entity\RuleKind;
use App\Core\Rule\Import\ParsedRule;
use App\Core\Rule\Import\RulebookParseResult;
use App\Plugin\CyberpunkTCG\Service\RuleImport\CyberpunkRulebookParser;
use PHPUnit\Framework\TestCase;

/**
 * The Cyberpunk TCG Comprehensive Rules read form by form, then end to end.
 *
 * **Every count on the real document is a MEASUREMENT** (the relevé of cyberpunk E0/2.1), not a threshold: a revision
 * of the rules moves them, and that is the result to read, not a defect to silence.
 */
final class CyberpunkRulebookParserTest extends TestCase
{
    private const DOCUMENT = '/src/Plugin/CyberpunkTCG/document/RULE_Cyberpunk_TCG_EN_2026.md';

    private CyberpunkRulebookParser $parser;

    protected function setUp(): void
    {
        $this->parser = new CyberpunkRulebookParser();
    }

    public function test_a_chapter_is_a_section_numbered_without_its_printed_zero(): void
    {
        $chapter = $this->parser->parse('## 01 GAME OVERVIEW')->rules[0];

        self::assertSame(['1', RuleKind::Section, 'GAME OVERVIEW', 'GAME OVERVIEW'], [
            $chapter->ruleIndex, $chapter->kind, $chapter->title, $chapter->text,
        ]);
        self::assertSame([1, null, null, null], [
            $chapter->depth, $chapter->parentIndex, $chapter->sectionIndex, $chapter->partIndex,
        ]);
    }

    public function test_a_rule_is_read_with_its_space_its_depth_and_its_parent(): void
    {
        $result = $this->parser->parse(implode("\n", [
            '## 01 GAME OVERVIEW',
            '1.7 Every game piece has an owner.',
            '1.7.2 You “control” the pieces…',
            '1.7.2.1 Pieces you control are considered “friendly” pieces.',
        ]));

        $deep = $result->rules[3];
        self::assertSame('Pieces you control are considered “friendly” pieces.', $deep->text);
        self::assertSame([RuleKind::Rule, null, 4, '1.7.2', '1', 3, 4], [
            $deep->kind, $deep->title, $deep->depth, $deep->parentIndex, $deep->sectionIndex, $deep->position,
            $deep->sourceLine,
        ]);
        self::assertSame('1', $result->rules[1]->parentIndex);
        self::assertSame([], $result->unrecognised);
    }

    public function test_a_numbered_subtitle_is_a_rule_with_a_title_and_no_text_parent_of_its_rules(): void
    {
        $result = $this->parser->parse(implode("\n", [
            '## 03 CARD INFORMATION',
            '##### 3.9 NAME',
            '3.9.1 A card’s name is printed at the top.',
        ]));

        [, $subtitle, $rule] = $result->rules;
        self::assertSame(['3.9', RuleKind::Rule, 'NAME', '', 2, '3', '3'], [
            $subtitle->ruleIndex, $subtitle->kind, $subtitle->title, $subtitle->text, $subtitle->depth,
            $subtitle->parentIndex, $subtitle->sectionIndex,
        ]);
        self::assertSame('3.9', $rule->parentIndex);
        self::assertSame([], $result->unrecognised);
    }

    public function test_a_subtitle_with_no_number_is_no_row_but_encompasses_the_rules_after_it(): void
    {
        $reading = $this->parser->read(implode("\n", [
            '## 01 GAME OVERVIEW',
            '',
            '##### WIN CONDITIONS',
            '1.10 If you have seven (7) or more Gig dice…',
            '1.10.1 The game checks this win condition…',
        ]));

        self::assertCount(3, $reading->result->rules);
        self::assertSame(1, $reading->result->prose);
        self::assertSame([], $reading->result->unrecognised);
        $subtitle = $reading->subtitles[0];
        self::assertSame([3, null, 'WIN CONDITIONS', '1', null, ['1.10', '1.10.1'], []], [
            $subtitle->line, $subtitle->number, $subtitle->title, $subtitle->chapter, $subtitle->parentLine,
            $subtitle->rules, $subtitle->children,
        ]);
        self::assertSame(['1.10' => 3, '1.10.1' => 3], $reading->subtitleOf);
    }

    /**
     * ADR 0530 — the outline's three edges, each printed by the document: the rules of a chapter before its first
     * subtitle (`9.1`), a subtitle with no rule of its own that encompasses numbered ones (`CARD DATA`, the glossary
     * groups), and a numbered subtitle with no rule before the next one (`8.13 PLAY A CARD`).
     */
    public function test_the_outline_nests_numbered_subtitles_in_the_group_above_them(): void
    {
        $reading = $this->parser->read(implode("\n", [
            '## 03 CARD INFORMATION',
            '3.1 Before any subtitle.',
            '##### CARD DATA',
            '##### 3.9 NAME',
            '3.9.1 A name.',
            '3.9.1.1 Deeper.',
            '##### 3.10 SUBTITLE',
            '##### ORIENTATION',
            '3.11 Under the second group.',
            '## 04 CARD TYPES',
            '4.1 Under none again.',
        ]));

        self::assertSame(
            ['3.1' => null, '3.9' => 3, '3.9.1' => 4, '3.9.1.1' => 4, '3.10' => 3, '3.11' => 8, '4.1' => null],
            $reading->subtitleOf,
        );
        [$group, $name, $subtitle, $orientation] = $reading->subtitles;
        self::assertSame([[], [4, 7]], [$group->rules, $group->children]);
        self::assertSame([3, ['3.9.1', '3.9.1.1']], [$name->parentLine, $name->rules]);
        self::assertSame([3, [], []], [$subtitle->parentLine, $subtitle->rules, $subtitle->children]);
        self::assertSame([null, ['3.11']], [$orientation->parentLine, $orientation->rules]);
    }

    public function test_an_example_and_a_tip_join_the_rule_above_them(): void
    {
        $result = $this->parser->parse(implode("\n", [
            '## 01 GAME OVERVIEW',
            '1.14 When you must draw a card from an empty deck, you lose immediately.',
            '1.14.1 If you attempt to draw more cards than remain…',
            '',
            'EXAMPLE: A card effect says “Draw 2”.',
            '',
            'TIP: We recommend both players roll a d20.',
        ]));

        self::assertCount(3, $result->rules);
        self::assertSame(
            'If you attempt to draw more cards than remain… EXAMPLE: A card effect says “Draw 2”. '
                . 'TIP: We recommend both players roll a d20.',
            $result->rules[2]->text,
        );
        self::assertSame(3, $result->rules[2]->sourceLine);
        self::assertSame([], $result->unrecognised);
    }

    public function test_an_example_with_no_rule_above_it_is_reported(): void
    {
        $result = $this->parser->parse(implode("\n", ['## 01 GAME OVERVIEW', '##### 1.1 TITLE', 'EXAMPLE: x.']));

        self::assertSame([['line' => 3, 'content' => 'EXAMPLE: x.']], $result->unrecognised);
    }

    public function test_the_revision_and_the_title_are_read_and_a_stray_sentence_is_reported(): void
    {
        $result = $this->parser->parse(implode("\n", [
            '# COMPREHENSIVE RULES',
            '## NOV 17, 2026',
            '## 08 TURN ORDER',
            '##### 8.11 SELL FOR TURN',
            'As an action during your Main phase, you may “Sell for Turn”.',
        ]));

        self::assertSame('NOV 17, 2026', $result->version);
        self::assertSame(1, $result->prose);
        self::assertSame(
            [['line' => 5, 'content' => 'As an action during your Main phase, you may “Sell for Turn”.']],
            $result->unrecognised,
        );
        self::assertSame(['8', '8.11'], $this->indexes($result));
    }

    public function test_a_number_whose_parent_is_missing_or_repeated_is_reported_and_kept(): void
    {
        $result = $this->parser->parse(implode("\n", [
            '## 01 GAME OVERVIEW',
            '1.2.1 A child with no parent.',
            '1.2.1 Printed twice.',
            '1.4. A dotted number is not this document’s form.',
        ]));

        self::assertSame([
            [
                'line' => 2,
                'content' => 'orphan 1.2.1: parent 1.2 is not printed above it — 1.2.1 A child with no parent.',
            ],
            ['line' => 3, 'content' => 'duplicate 1.2.1: already printed above — 1.2.1 Printed twice.'],
            ['line' => 4, 'content' => '1.4. A dotted number is not this document’s form.'],
        ], $result->unrecognised);
        self::assertSame(['1', '1.2.1', '1.2.1'], $this->indexes($result));
        self::assertNull($result->version);
    }

    public function test_it_accounts_for_every_line_of_the_real_rulebook(): void
    {
        $contents = $this->document();
        $reading = $this->parser->read($contents);

        // The relevé of cyberpunk E0/2.1: twelve forms, 1 042 lines.
        self::assertSame([
            'blank' => 272,
            'document_title' => 1,
            'revision' => 1,
            'chapter' => 11,
            'numbered_subtitle' => 61,
            'bare_subtitle' => 41,
            'rule' => 619,
            'annotation' => 31,
            'unclassified' => 5,
        ], $reading->forms);
        self::assertSame(substr_count($contents, "\n"), array_sum($reading->forms));

        $result = $reading->result;
        self::assertSame(['section' => 11, 'rule' => 680], $this->kinds($result));
        self::assertSame(42, $result->prose, 'The title and the 41 subtitles with no number.');
        self::assertSame('NOV 17, 2026', $result->version);
        // The five unnumbered sentences under 8.11 … 8.15 — the five anomalies of RULES_INDEX.md.
        self::assertSame([543, 550, 557, 561, 567], array_column($result->unrecognised, 'line'));
    }

    public function test_every_entry_hangs_under_a_number_printed_before_it(): void
    {
        $seen = [];
        $depths = [];
        foreach ($this->parser->parse($this->document())->rules as $position => $entry) {
            self::assertSame($position, $entry->position);
            self::assertNull($entry->partIndex);
            self::assertArrayNotHasKey($entry->ruleIndex, $seen);

            if ($entry->kind === RuleKind::Rule) {
                self::assertArrayHasKey((string) $entry->parentIndex, $seen, $entry->ruleIndex);
                self::assertSame(explode('.', $entry->ruleIndex)[0], $entry->sectionIndex);
                $depths[$entry->depth] = ($depths[$entry->depth] ?? 0) + 1;
            }

            $seen[$entry->ruleIndex] = true;
        }
        ksort($depths);

        // 619 rules and 61 numbered subtitles, by number of segments.
        self::assertSame([2 => 139 + 61, 3 => 325, 4 => 131, 5 => 20, 6 => 4], $depths);
    }

    public function test_it_reads_entries_of_the_real_rulebook_word_for_word(): void
    {
        /** @var array<int|string, ParsedRule> $rules a chapter number is an integer key, as PHP casts it */
        $rules = [];
        foreach ($this->parser->parse($this->document())->rules as $entry) {
            $rules[$entry->ruleIndex] = $entry;
        }

        self::assertSame(['TERMS', 781], [$rules['11']->title, $rules['11']->sourceLine]);
        $icon = $rules['11.27'];
        self::assertSame(['ADRENALINE', '', '11'], [$icon->title, $icon->text, $icon->parentIndex]);
        self::assertSame('11.27', $rules['11.27.1']->parentIndex);
        self::assertStringStartsWith('The {ADRENALINE} keyword', $rules['11.27.1']->text);
        self::assertStringEndsWith('The deck is now empty, so you lose immediately.', $rules['1.14.1']->text);
        self::assertStringContainsString('See 11.8 Draw. EXAMPLE: A card effect says', $rules['1.14.1']->text);
    }

    /**
     * ADR 0530 measured on the document: 102 subtitles, every numbered one nested in a group, and 52 rules under
     * none — chapter 6 has no subtitle, 9 and 10 open on rules.
     */
    public function test_the_outline_of_the_real_rulebook(): void
    {
        $reading = $this->parser->read($this->document());

        $groups = array_filter($reading->subtitles, static fn ($subtitle): bool => $subtitle->number === null);
        $entries = array_filter($reading->subtitles, static fn ($subtitle): bool => $subtitle->number !== null);
        self::assertSame([102, 41, 61], [count($reading->subtitles), count($groups), count($entries)]);
        self::assertNotContains(null, array_map(static fn ($entry): ?int => $entry->parentLine, $entries));

        $direct = static fn (array $subtitles): int => array_sum(array_map(
            static fn ($subtitle): int => count($subtitle->rules),
            $subtitles,
        ));
        $none = array_keys(array_filter($reading->subtitleOf, static fn (?int $line): bool => $line === null));
        // 619 rules: 276 directly under a group, 291 under a numbered subtitle, 52 under none.
        self::assertSame([276, 291, 52], [$direct($groups), $direct($entries), count($none)]);
        self::assertSame(['9.1', '9.2'], array_values(array_filter(
            $none,
            static fn (string $number): bool => str_starts_with($number, '9.'),
        )));

        $byTitle = [];
        foreach ($reading->subtitles as $subtitle) {
            $byTitle[$subtitle->number ?? $subtitle->title] = $subtitle;
        }
        self::assertSame([[], 12], [$byTitle['GAME ACTIONS']->rules, count($byTitle['GAME ACTIONS']->children)]);
        self::assertSame([[], []], [$byTitle['8.13']->rules, $byTitle['8.13']->children]);
        self::assertSame(['11.21'], $byTitle['TRIGGER KEYWORDS']->rules);
        self::assertSame($byTitle['GAME ACTIONS']->line, $reading->subtitleOf['11.8']);
        self::assertSame($byTitle['11.8']->line, $reading->subtitleOf['11.8.1']);
    }

    /**
     * ADR 0531 — what the database keeps of the outline: every row carries the title of the subtitle with no number
     * it is printed under, a numbered subtitle and its rules alike, and an annotated rule keeps it; a chapter and a
     * rule before the first subtitle carry none.
     */
    public function test_a_row_carries_the_unnumbered_subtitle_it_is_printed_under_as_its_heading(): void
    {
        $result = $this->parser->parse(implode("\n", [
            '## 03 CARD INFORMATION',
            '3.1 Before any subtitle.',
            '##### CARD DATA',
            '##### 3.9 NAME',
            '3.9.1 A name.',
            'EXAMPLE: A name.',
            '##### ORIENTATION',
            '3.11 Under the second group.',
            '## 04 CARD TYPES',
            '4.1 Under none again.',
        ]));

        self::assertSame(
            ['3' => null, '3.1' => null, '3.9' => 'CARD DATA', '3.9.1' => 'CARD DATA', '3.11' => 'ORIENTATION',
                '4' => null, '4.1' => null],
            $this->headings($result),
        );
        self::assertSame('A name. EXAMPLE: A name.', $result->rules[3]->text);
    }

    /**
     * ADR 0531 on the document: the 276 rules directly under a subtitle with no number and the 291 under a numbered
     * one carry a heading, so do the 61 numbered subtitles; the 52 rules under none and the 11 chapters do not. And
     * the limit the ADR accepts is measured absent: no title is printed twice in one chapter, so a heading never
     * merges two subtitles.
     */
    public function test_the_headings_of_the_real_rulebook(): void
    {
        $reading = $this->parser->read($this->document());
        $headings = $this->headings($reading->result);

        $count = static fn (callable $keep): int => count(array_filter($reading->result->rules, $keep));
        self::assertSame([567, 52, 61, 11], [
            $count(static fn (ParsedRule $r): bool => $r->title === null && $r->heading !== null),
            $count(static fn (ParsedRule $r): bool => $r->kind === RuleKind::Rule && $r->title === null
                && $r->heading === null),
            $count(static fn (ParsedRule $r): bool => $r->kind === RuleKind::Rule && $r->title !== null
                && $r->heading !== null),
            $count(static fn (ParsedRule $r): bool => $r->kind === RuleKind::Section && $r->heading === null),
        ]);
        self::assertSame(['WIN CONDITIONS', 'GAME ACTIONS', 'GAME ACTIONS', 'CARD DATA'], [
            $headings['1.10'], $headings['11.8'], $headings['11.8.1'], $headings['3.9'],
        ]);

        // The heading is the outline read one level up: the group a row lives under, or the one its subtitle is in.
        $byLine = [];
        foreach ($reading->subtitles as $subtitle) {
            $byLine[$subtitle->line] = $subtitle;
        }
        foreach ($reading->subtitleOf as $number => $line) {
            $under = $line === null ? null : $byLine[$line];
            $group = $under === null ? null : $byLine[$under->parentLine ?? $under->line];
            self::assertSame($group?->title, $headings[$number], $number);
        }

        $perChapter = [];
        foreach ($reading->subtitles as $subtitle) {
            if ($subtitle->number === null) {
                $perChapter[$subtitle->chapter][] = $subtitle->title;
            }
        }
        foreach ($perChapter as $chapter => $titles) {
            self::assertSame(array_unique($titles), $titles, sprintf('chapter %s', $chapter));
        }
    }

    /**
     * ADR 0064: the parser of this plugin is its own — nothing of another plugin's code is read by it.
     */
    public function test_the_parser_imports_nothing_from_another_plugin(): void
    {
        $directory = dirname(__DIR__, 5) . '/src/Plugin/CyberpunkTCG/Service/RuleImport';
        $files = glob($directory . '/*.php') ?: [];
        self::assertNotEmpty($files);

        foreach ($files as $file) {
            $source = (string) file_get_contents($file);
            preg_match_all('/^use\s+App\\\\Plugin\\\\(\w+)\\\\/m', $source, $matches);
            self::assertSame([], array_diff(array_unique($matches[1]), ['CyberpunkTCG']), basename($file));
        }
    }

    /**
     * @return list<string>
     */
    private function indexes(RulebookParseResult $result): array
    {
        return array_map(static fn (ParsedRule $rule): string => $rule->ruleIndex, $result->rules);
    }

    /**
     * @return array<string, string|null> row number → heading, in document order
     */
    private function headings(RulebookParseResult $result): array
    {
        $headings = [];
        foreach ($result->rules as $entry) {
            $headings[$entry->ruleIndex] = $entry->heading;
        }

        return $headings;
    }

    /**
     * @return array<string, int>
     */
    private function kinds(RulebookParseResult $result): array
    {
        $kinds = [];
        foreach ($result->rules as $entry) {
            $kinds[$entry->kind->value] = ($kinds[$entry->kind->value] ?? 0) + 1;
        }

        return $kinds;
    }

    private function document(): string
    {
        $contents = file_get_contents(dirname(__DIR__, 5) . self::DOCUMENT);
        self::assertIsString($contents);

        return $contents;
    }
}
