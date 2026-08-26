<?php

declare(strict_types=1);

namespace App\Tests\Core\Rule\Import;

use App\Core\Rule\Entity\RuleKind;
use App\Core\Rule\Import\NumberedMarkdownRulebookParser;
use App\Core\Rule\Import\ParsedRule;
use PHPUnit\Framework\TestCase;

/**
 * A rulebook is a document produced outside this project and replaced wholesale at every
 * revision. The failure mode of its parser is therefore never a crash — it is reading
 * 2 300 lines out of 2 484 and reporting success, leaving a browser that looks complete and
 * has holes in it.
 *
 * So the backbone of this class is a **census against the real documents**: every line
 * accounted for, nothing unrecognised, every parent resolving. A future revision that
 * changes a heading level or a numbering habit fails here — where a hand-written fixture
 * could not, since by construction it only contains the forms we already knew about.
 *
 * Two documents, because this parser serves a format and not a game: the Riftbound Core
 * Rules and the Cyberpunk TCG Core Rules, the latter written in the same format on purpose.
 * Their two censuses differ in a way worth pinning — Cyberpunk carries a preamble, a
 * glossary and two appendices that hold no rule number at all, and Riftbound carries none.
 */
final class NumberedMarkdownRulebookParserTest extends TestCase
{
    private const DOCUMENT = '/src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md';

    private const CYBERPUNK_EN = '/src/Plugin/CyberpunkTCG/document/CyberpunkTCG_CoreRules_EN.md';

    private const CYBERPUNK_FR = '/src/Plugin/CyberpunkTCG/document/CyberpunkTCG_ReglesCompletes_FR.md';

    private NumberedMarkdownRulebookParser $parser;

    protected function setUp(): void
    {
        $this->parser = new NumberedMarkdownRulebookParser();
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

    public function test_it_accounts_for_every_line_of_the_cyberpunk_rulebook(): void
    {
        $result = $this->parser->parse($this->read(self::CYBERPUNK_EN));

        $kinds = ['part' => 0, 'section' => 0, 'rule' => 0];
        foreach ($result->rules as $entry) {
            ++$kinds[$entry->kind->value];
        }

        self::assertSame(['part' => 8, 'section' => 51, 'rule' => 501], $kinds);
        self::assertSame([], $result->unrecognised);
        // Preamble, `## 900. Glossary` and the two appendices: content the document holds
        // outside its numbering, counted rather than listed so the report stays readable.
        self::assertSame(76, $result->prose);
    }

    /**
     * **The property the two-table model rests on.**
     *
     * `GameRule` holds the structure once and each language attaches its wording to it,
     * which is only worth anything if a translation can actually attach. Cyberpunk's two
     * documents were written together and are index-for-index identical, so its French
     * import matches 560 entries and creates nothing — the opposite of Riftbound's French,
     * which carries 346 numbers the English does not and stays out of `make db` for it.
     *
     * If this ever fails, `make db` is loading a French text onto an English structure that
     * has moved under it, and the browser will show two revisions of the game at once.
     */
    public function test_the_cyberpunk_translation_is_aligned_with_its_reference(): void
    {
        $english = $this->parser->parse($this->read(self::CYBERPUNK_EN));
        $french = $this->parser->parse($this->read(self::CYBERPUNK_FR));

        $indexOf = static fn (array $entries): array => array_map(
            static fn (ParsedRule $entry): string => $entry->ruleIndex,
            $entries,
        );

        self::assertSame($indexOf($english->rules), $indexOf($french->rules));
    }

    /**
     * The regression guard for the `★` trap.
     *
     * Without the `u` modifier, PCRE's `\R` matches the byte `0x85` — the third byte of
     * `★` U+2605 (`e2 98 85`), which the Cyberpunk rules print for Street Cred. A byte-mode
     * split cut those lines in half mid-character, and nothing said so until Postgres
     * rejected the insert with "invalid byte sequence for encoding UTF8", three layers away
     * from the cause.
     */
    public function test_it_does_not_split_a_line_inside_a_multibyte_character(): void
    {
        $result = $this->parser->parse("#### 100. Section\n101. A cost of ★★ Street Cred is required.\n");

        self::assertSame('A cost of ★★ Street Cred is required.', $this->entry($result->rules, '101')->text);

        foreach ($this->parser->parse($this->read(self::CYBERPUNK_EN))->rules as $entry) {
            self::assertTrue(
                mb_check_encoding($entry->text, 'UTF-8'),
                sprintf('Rule %s was cut mid-character.', $entry->ruleIndex),
            );
        }
    }

    /**
     * A heading opens a window in which prose is content; the first rule under it closes the
     * window, and from then on prose is an anomaly worth reporting.
     *
     * The distinction is what lets `## 900. Glossary` — a *numbered* heading holding 35
     * unnumbered term definitions — be skipped quietly while a stray line between two rules
     * still raises.
     */
    public function test_prose_is_content_under_a_heading_and_an_anomaly_between_rules(): void
    {
        $result = $this->parser->parse(<<<'MD'
            #### 900. Glossary

            **ADRENALINE.** Keyword. This Unit can attack the turn it's played.

            #### 100. Section

            An introductory sentence before the first rule.

            101. A rule.

            A line that has no business being here.
            MD);

        self::assertSame(['900', '100', '101'], array_map(
            static fn (ParsedRule $entry): string => $entry->ruleIndex,
            $result->rules,
        ));
        self::assertSame(2, $result->prose);
        self::assertSame(
            [['line' => 11, 'content' => 'A line that has no business being here.']],
            $result->unrecognised,
        );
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

    /**
     * La révision de chacun des trois documents à ce format — et le fait qu'ils ne l'écrivent
     * PAS de la même façon (task-46).
     *
     * C'est le motif de la mesure : le rang du titre change (`####` chez Riftbound, `###` dans sa
     * traduction), le libellé change de langue, et le français de Cyberpunk pose une espace avant
     * le deux-points. Un motif qui n'aurait connu que la forme anglaise aurait rendu `null` sur
     * la moitié du dossier **en silence**, `null` étant une réponse légitime ici.
     */
    public function test_it_reads_the_revision_each_document_declares_about_itself(): void
    {
        self::assertSame('2026-07-16', $this->parser->parse($this->document())->version);
        self::assertSame('2026-08-02', $this->parser->parse($this->read(self::CYBERPUNK_EN))->version);
        self::assertSame('2026-08-02', $this->parser->parse($this->read(self::CYBERPUNK_FR))->version);
    }

    /**
     * Un document qui n'en déclare aucune rend `null` — un AVEU, jamais une date inventée.
     *
     * Le règlement de TOURNOI est ce cas (`.agent/roadmap.md`), et c'est pourquoi rien ici ne se
     * rabat sur un `mtime` ou sur un nom de fichier : les deux répondraient toujours, et
     * répondraient faux la moitié du temps.
     */
    public function test_a_document_that_declares_no_revision_says_so(): void
    {
        self::assertNull($this->parser->parse("# A rulebook\n\n## 100. Something\n\n100.1. A rule.\n")->version);
    }

    /**
     * La ligne de révision n'est pas une RÈGLE, et le compte de la première assertion de cette
     * classe le prouve déjà : elle porte un titre markdown non numéroté, donc `HEADING` l'écarte.
     * Ce test le dit à l'endroit où on le cherchera.
     */
    public function test_the_revision_line_never_becomes_a_row(): void
    {
        $result = $this->parser->parse($this->document());

        foreach ($result->rules as $rule) {
            self::assertStringNotContainsStringIgnoringCase('last updated', (string) $rule->text);
        }
    }

    private function document(): string
    {
        return $this->read(self::DOCUMENT);
    }

    private function read(string $path): string
    {
        return (string) file_get_contents(\dirname(__DIR__, 4) . $path);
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
