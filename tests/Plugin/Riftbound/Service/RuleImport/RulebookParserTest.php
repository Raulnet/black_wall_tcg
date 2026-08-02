<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\RuleImport;

use App\Core\Rule\Entity\RuleKind;
use App\Plugin\Riftbound\Service\RuleImport\ParsedRule;
use App\Plugin\Riftbound\Service\RuleImport\RulebookParser;
use PHPUnit\Framework\TestCase;

/**
 * The rulebook is a document produced outside this project and replaced wholesale at every
 * revision. The failure mode of its importer is therefore never a crash — it is reading
 * 2 300 lines out of 2 484 and reporting success, leaving a browser that looks complete and
 * has holes in it.
 *
 * So the first test is a **census against the real document**: every line accounted for,
 * nothing unrecognised, every parent resolving. If a future revision changes a heading level
 * or a numbering habit, that is what catches it — not a hand-written fixture, which by
 * construction only contains the forms we already knew about.
 */
final class RulebookParserTest extends TestCase
{
    private const DOCUMENT = '/src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md';

    private RulebookParser $parser;

    protected function setUp(): void
    {
        $this->parser = new RulebookParser();
    }

    public function test_it_accounts_for_every_line_of_the_real_rulebook(): void
    {
        $result = $this->parser->parse($this->document());

        $kinds = ['part' => 0, 'section' => 0, 'rule' => 0];
        foreach ($result->rules as $entry) {
            ++$kinds[$entry->kind->value];
        }

        // 4 parts, 45 sections, 2 332 rules — the same counts `docs/getdesign.md` §12.5
        // designed the browser against.
        self::assertSame(['part' => 4, 'section' => 45, 'rule' => 2332], $kinds);
        self::assertSame([], $result->unrecognised);
    }

    /**
     * Every parent a rule names must exist, and every rule must sit under a section.
     *
     * Both are silent failures otherwise: an unresolved parent empties the "Contexte" block
     * of §12.6 — the block that exists because a 105-character rule means nothing alone —
     * and a rule with no section is a rule no page of the browser can reach.
     */
    public function test_every_rule_resolves_its_parent_and_its_section(): void
    {
        $result = $this->parser->parse($this->document());

        $indexes = [];
        foreach ($result->rules as $entry) {
            self::assertArrayNotHasKey(
                $entry->ruleIndex,
                $indexes,
                sprintf('Rule %s is printed twice (line %d).', $entry->ruleIndex, $entry->sourceLine),
            );
            $indexes[$entry->ruleIndex] = true;
        }

        foreach ($result->rules as $entry) {
            if ($entry->parentIndex !== null) {
                self::assertArrayHasKey($entry->parentIndex, $indexes, sprintf(
                    'Rule %s hangs under %s, which no line defines.',
                    $entry->ruleIndex,
                    $entry->parentIndex,
                ));
            }

            if ($entry->kind === RuleKind::Rule) {
                self::assertNotNull($entry->sectionIndex, sprintf(
                    'Rule %s belongs to no section (line %d).',
                    $entry->ruleIndex,
                    $entry->sourceLine,
                ));
            }
        }
    }

    /**
     * Sections are printed at two heading levels with no difference in meaning — `301. The
     * Turn` is `####` and `193. Winning` is `###`. Keying the structure on the number of
     * hashes would split the table of contents in two for a typographic accident.
     */
    public function test_it_reads_both_heading_levels_as_sections(): void
    {
        $result = $this->parser->parse(<<<'MD'
            ## 100. Game Concepts

            #### 101. Deck Construction

            102. A rule under a four-hash section.

            ### 193. Winning

            194. A rule under a three-hash section.
            MD);

        self::assertSame(RuleKind::Section, $this->entry($result->rules, '101')->kind);
        self::assertSame(RuleKind::Section, $this->entry($result->rules, '193')->kind);
        self::assertSame('193', $this->entry($result->rules, '194')->sectionIndex);
        self::assertSame('100', $this->entry($result->rules, '194')->partIndex);
    }

    /**
     * `#### Last Updated: 2026-07-16` is a markdown heading and is not part of the numbering
     * space. Given a row it would put a date in the table of contents.
     */
    public function test_it_ignores_unnumbered_headings(): void
    {
        $result = $this->parser->parse("# Riftbound Core Rules\n\n#### Last Updated: 2026-07-16\n");

        self::assertSame([], $result->rules);
        self::assertSame([], $result->unrecognised);
    }

    /**
     * A line the parser cannot classify is reported, never dropped. This is the assertion
     * that makes the census above meaningful — without it, "0 unrecognised" could just as
     * well mean the parser has no way to say so.
     */
    public function test_it_reports_a_line_it_cannot_classify(): void
    {
        $result = $this->parser->parse("101. A rule.\nA paragraph carrying no number at all.\n");

        self::assertCount(1, $result->rules);
        self::assertSame(
            [['line' => 2, 'content' => 'A paragraph carrying no number at all.']],
            $result->unrecognised,
        );
    }

    /**
     * Four rules are written `053.1. * Units and legends say "I," …` — a list marker left
     * over from the PDF conversion, on lines that are already numbered.
     */
    public function test_it_strips_a_leftover_bullet_from_the_body(): void
    {
        $result = $this->parser->parse("#### 050. Silver Rule\n053.1. * Units and legends say \"I,\" \"me,\" etc.\n");

        self::assertSame('Units and legends say "I," "me," etc.', $this->entry($result->rules, '053.1')->text);
    }

    public function test_it_splits_the_number_from_the_body_and_keeps_the_markdown(): void
    {
        $result = $this->parser->parse(
            "#### 101. Deck Construction\n103.2.b. Your **Main Deck** can include up to 3 copies.\n",
        );

        $rule = $this->entry($result->rules, '103.2.b');

        self::assertSame('Your **Main Deck** can include up to 3 copies.', $rule->text);
        self::assertSame(3, $rule->depth);
        self::assertSame('103.2', $rule->parentIndex);
        self::assertNull($rule->title);
    }

    /**
     * A heading is not filed under itself. Without that, the table of contents would list
     * section 101 as its own parent.
     */
    public function test_a_section_belongs_to_its_part_and_not_to_itself(): void
    {
        $result = $this->parser->parse("## 100. Game Concepts\n#### 101. Deck Construction\n");

        $section = $this->entry($result->rules, '101');

        self::assertSame('100', $section->partIndex);
        self::assertNull($section->sectionIndex);
        self::assertSame('Deck Construction', $section->title);
    }

    /**
     * A part closes the section opened by the previous one — otherwise the first rules of a
     * new part stay filed under the last section of the old one, which is invisible until
     * someone opens that section and finds foreign rules in it.
     */
    public function test_a_new_part_closes_the_previous_section(): void
    {
        $result = $this->parser->parse(<<<'MD'
            ## 100. Game Concepts

            #### 101. Deck Construction

            ## 300. Playing the Game

            302. A rule printed before the first section of its part.
            MD);

        $orphan = $this->entry($result->rules, '302');

        self::assertSame('300', $orphan->partIndex);
        self::assertNull($orphan->sectionIndex);
    }

    private function document(): string
    {
        return (string) file_get_contents(\dirname(__DIR__, 5) . self::DOCUMENT);
    }

    /**
     * @param list<ParsedRule> $rules
     */
    private function entry(array $rules, string $index): ParsedRule
    {
        foreach ($rules as $rule) {
            if ($rule->ruleIndex === $index) {
                return $rule;
            }
        }

        self::fail(sprintf('No entry numbered %s was parsed.', $index));
    }
}
