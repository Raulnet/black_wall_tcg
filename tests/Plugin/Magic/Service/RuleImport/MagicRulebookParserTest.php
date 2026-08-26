<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Magic\Service\RuleImport;

use App\Core\Rule\Entity\RuleKind;
use App\Core\Rule\Import\ParsedRule;
use App\Plugin\Magic\Service\RuleImport\MagicRulebookParser;
use PHPUnit\Framework\TestCase;

/**
 * Magic's comprehensive rules are the one document here that needs a parser of its own, and
 * every test below pins one of the reasons why.
 *
 * The census comes first for the same reason as everywhere else in this project: a parser
 * that reads most of a document reports success, and the holes only surface months later in
 * a page nobody opened. 3 153 rules is the number to beat, and it is the number to fail on.
 */
final class MagicRulebookParserTest extends TestCase
{
    private const DOCUMENT = '/src/Plugin/Magic/document/magic_comp_rules_2020260619.txt';

    private MagicRulebookParser $parser;

    protected function setUp(): void
    {
        $this->parser = new MagicRulebookParser();
    }

    public function test_it_accounts_for_every_line_of_the_real_rulebook(): void
    {
        $result = $this->parser->parse($this->document());

        $kinds = ['part' => 0, 'section' => 0, 'rule' => 0];
        foreach ($result->rules as $entry) {
            ++$kinds[$entry->kind->value];
        }

        self::assertSame(['part' => 9, 'section' => 147, 'rule' => 3153], $kinds);
        self::assertSame([], $result->unrecognised);
    }

    /**
     * **The document lists every section twice — once in its own table of contents, once as
     * the body — and the two forms are identical.**
     *
     * Parsed naively, each section is imported twice and the second row silently replaces
     * the first: same number, same title, no rules under it. Nothing errors, and the browser
     * shows 147 empty sections. So the body is bounded explicitly, and a duplicate index
     * anywhere in the result means the bounds slipped.
     */
    public function test_it_reads_the_body_and_not_the_table_of_contents(): void
    {
        $result = $this->parser->parse($this->document());

        $seen = [];
        foreach ($result->rules as $entry) {
            self::assertArrayNotHasKey($entry->ruleIndex, $seen, sprintf(
                'Entry %s was read twice — the table of contents is being parsed as body.',
                $entry->ruleIndex,
            ));
            $seen[$entry->ruleIndex] = true;
        }

        // `1. Game Concepts` is printed at line 13 (contents) and line 182 (body). Only the
        // second one is a part, and it is the one whose rules follow.
        self::assertGreaterThan(180, $this->entry($result->rules, '1')->sourceLine);
    }

    /**
     * The glossary is 2 250 lines of unnumbered term definitions, several of which open with
     * `1.` and `2.` enumerations inside a definition. Those parse as rules 1 and 2 — which is
     * why the body is bounded rather than filtered, and why the test asserts the highest
     * section rather than the absence of a word.
     */
    public function test_it_stops_before_the_glossary(): void
    {
        $rules = $this->parser->parse($this->document())->rules;

        self::assertSame('905.6', $rules[array_key_last($rules)]->ruleIndex);
    }

    /**
     * A document whose landmarks moved is a document this parser has not read. Reading the
     * half it recognises would produce a corpus that looks complete — 700 rules, no error,
     * and no way to tell.
     */
    public function test_it_refuses_a_document_whose_layout_it_does_not_recognise(): void
    {
        $result = $this->parser->parse("100. General\n100.1. A rule with no Credits or Glossary around it.\n");

        self::assertSame([], $result->rules);
        self::assertCount(1, $result->unrecognised);
    }

    /**
     * `704.5k` is one token, not `704.5.k`: the letter is glued to its parent, so the number
     * has to be split on a pattern rather than on dots.
     */
    public function test_it_splits_a_subrule_glued_to_its_parent(): void
    {
        $rule = $this->entry($this->parser->parse($this->document())->rules, '704.5k');

        self::assertSame(RuleKind::Rule, $rule->kind);
        self::assertSame(3, $rule->depth);
        self::assertSame('704.5', $rule->parentIndex);
        self::assertSame('704', $rule->sectionIndex);
        self::assertSame('7', $rule->partIndex);
    }

    /**
     * A rule with no letter hangs under its section, not under a parent rule — `103.3` is a
     * rule of section `103`, and `103` is a heading, recorded separately.
     */
    public function test_a_rule_without_a_letter_hangs_under_its_section(): void
    {
        $rule = $this->entry($this->parser->parse($this->document())->rules, '103.3');

        self::assertSame(2, $rule->depth);
        self::assertNull($rule->parentIndex);
        self::assertSame('103', $rule->sectionIndex);
    }

    /**
     * Examples are printed as their own line, 277 times. Left unattached they would be
     * reported as unrecognised on every run; given rows of their own they would be rules
     * with no number. They belong to the rule above, and the `Example:` marker stays in the
     * text because that is what the renderer pulls the block out on.
     */
    public function test_it_attaches_an_example_line_to_the_rule_above_it(): void
    {
        $rule = $this->entry($this->parser->parse($this->document())->rules, '103.4b');

        self::assertStringContainsString('Vanguard game', $rule->text);
        self::assertSame(3, $rule->depth);
    }

    /**
     * Two rules carry an indented continuation of their paragraph on the next line. It is
     * the same sentence, and splitting it would leave half a rule in the database.
     */
    public function test_it_attaches_an_indented_continuation_to_the_rule_above_it(): void
    {
        $rule = $this->entry($this->parser->parse($this->document())->rules, '509.1b');

        self::assertStringContainsString('A restriction may be created by an evasion ability', $rule->text);
    }

    /**
     * Rules first, sections second: `100.1.` also matches the section pattern's prefix, and
     * testing the shorter form first would file every rule of section 100 as a section.
     */
    public function test_it_does_not_mistake_a_rule_for_a_section(): void
    {
        $result = $this->parser->parse($this->document());

        self::assertSame(RuleKind::Section, $this->entry($result->rules, '100')->kind);
        self::assertSame(RuleKind::Rule, $this->entry($result->rules, '100.1')->kind);
        self::assertSame(RuleKind::Part, $this->entry($result->rules, '1')->kind);
    }

    /**
     * La révision que le document déclare — une PHRASE, et la seule ligne que ce parseur lit
     * hors du corps qu'il borne (task-46).
     *
     * Elle est imprimée deux fois, en tête et en pied ; le premier passage gagne. Elle vit
     * au-dessus de la table des matières, donc `bodyBounds()` l'exclut par construction — c'est
     * ce qui oblige à la chercher à part plutôt qu'à la ramasser en chemin.
     */
    public function test_it_reads_the_revision_the_preamble_declares(): void
    {
        self::assertSame('June 19, 2026', $this->parser->parse($this->document())->version);
    }

    /**
     * Un document dont les repères ont bougé ne rend AUCUNE règle — et dit quand même quelle
     * révision il prétend être.
     *
     * Les deux réponses sont indépendantes, et le savoir compte le jour d'une mise à jour : « je
     * n'ai pas su lire ce document » et « je ne sais pas de quand il date » sont deux pannes
     * différentes, et les confondre enverrait soupçonner la mauvaise.
     */
    public function test_a_document_it_cannot_read_still_reports_its_revision(): void
    {
        $result = $this->parser->parse("These rules are effective as of June 19, 2026.\nNothing else.\n");

        self::assertSame([], $result->rules);
        self::assertNotSame([], $result->unrecognised);
        self::assertSame('June 19, 2026', $result->version);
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
