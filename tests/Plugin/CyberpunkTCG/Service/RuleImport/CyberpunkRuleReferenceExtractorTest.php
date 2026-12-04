<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\RuleImport;

use App\Core\Rule\Entity\RuleKind;
use App\Plugin\CyberpunkTCG\Service\RuleImport\CyberpunkRulebookParser;
use App\Plugin\CyberpunkTCG\Service\RuleImport\CyberpunkRuleReference;
use App\Plugin\CyberpunkTCG\Service\RuleImport\CyberpunkRuleReferenceExtractor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Every citation form of the Cyberpunk TCG Comprehensive Rules (« NOV 17, 2026 »), every refusal, then the whole
 * document against the « Renvois » table of its index.
 *
 * **The counts on the real document are MEASUREMENTS** (the relevé of cyberpunk E0/2.2), not thresholds: a revision
 * of the rules moves them, and that is the result to read.
 */
final class CyberpunkRuleReferenceExtractorTest extends TestCase
{
    private const DOCUMENT = '/src/Plugin/CyberpunkTCG/document/RULE_Cyberpunk_TCG_EN_2026.md';
    private const INDEX = '/src/Plugin/CyberpunkTCG/document/RULES_INDEX.md';

    /** A miniature of the document: two chapters with a group and a subtitle with no number, numbered subtitles. */
    private const EXCERPT = <<<'MD'
        ## 04 CARD TYPES
        ##### GENERAL
        4.1 Cards have types.
        ##### GEARS
        4.2 A Gear is a card.
        ## 09 ATTACK, FIGHT, AND STEAL
        ##### GENERAL
        9.1 An attack is a step.
        ##### ENDING AN ATTACK
        9.2 An attack ends.
        ## 11 TERMS
        ##### GAME ACTIONS
        ##### 11.8 DRAW
        11.8.1 Draw a card.
        ##### 11.11 PAY
        11.11.1 Pay a cost.
        ##### 11.12 SELL
        11.12.1 Sell a card.
        ##### 11.20 X €$
        11.20.1 X is a number.
        ##### 11.30 QUICK
        11.30.1 Quick is a keyword.
        MD;

    /**
     * @return iterable<string, array{string, list<array{string, string|null, string|null}>}>
     */
    public static function citations(): iterable
    {
        yield 'a numbered subtitle, its name checked (1.14.1)' => [
            'You draw a card. See 11.8 Draw.',
            [['11.8 Draw', '11.8', null]],
        ];
        yield 'a chapter without its printed zero (3.17.1)' => [
            'See 9 ATTACK, FIGHT, AND STEAL.',
            [['9 ATTACK, FIGHT, AND STEAL', '9', null]],
        ];
        yield 'a subtitle with no number under its chapter: found, no row (3.18.3)' => [
            'See 4 CARD TYPES > Gears.',
            [['4 CARD TYPES > Gears', null, CyberpunkRuleReference::SUBTITLE_WITH_NO_NUMBER]],
        ];
        yield 'a subtitle with no number by its name alone (9.20.2)' => [
            'The attack ends. See Ending an Attack.',
            [['Ending an Attack', null, CyberpunkRuleReference::SUBTITLE_WITH_NO_NUMBER]],
        ];
        yield 'two citations in one « See », cut on « and » + number (3.11.1)' => [
            'See 11.11 Pay and 11.20 X €$.',
            [['11.11 Pay', '11.11', null], ['11.20 X €$', '11.20', null]],
        ];
        yield 'punctuation and case carry nothing: a stray brace, an icon (9.5, 9.10)' => [
            'See 9 ATTACK, FIGHT, AND STEAL > Ending an Attack}. See 11.30 {QUICK}.',
            [
                [
                    '9 ATTACK, FIGHT, AND STEAL > Ending an Attack}',
                    null,
                    CyberpunkRuleReference::SUBTITLE_WITH_NO_NUMBER,
                ],
                ['11.30 {QUICK}', '11.30', null],
            ],
        ];
        yield 'a numbered subtitle by its name alone' => [
            'See Sell.',
            [['Sell', '11.12', null]],
        ];
        yield 'a dot inside a number does not end the citation, the end of the text does' => [
            'See 11.12 Sell',
            [['11.12 Sell', '11.12', null]],
        ];
        yield 'a lower-case « see » is not this document\'s citation' => [
            'For the full rules on attacking, see 9 ATTACK, FIGHT, AND STEAL.',
            [],
        ];
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function refusals(): iterable
    {
        yield 'a number and a name in disagreement' => ['See 11.8 Pay.', CyberpunkRuleReference::NAME_DISAGREES];
        yield 'a number nothing carries' => ['See 11.9 Equip.', CyberpunkRuleReference::NO_SUCH_NUMBER];
        yield 'a rule number, no title to check' => ['See 4.2 Gear.', CyberpunkRuleReference::NO_SUCH_NUMBER];
        yield 'a plural is not forgiven' => ['See 11.8 Draws.', CyberpunkRuleReference::NAME_DISAGREES];
        yield '« & » is not « and »' => ['See 9 ATTACK, FIGHT & STEAL.', CyberpunkRuleReference::NAME_DISAGREES];
        yield 'a path under a subtitle' => ['See 11.8 Draw > Pay.', CyberpunkRuleReference::PATH_UNDER_SUBTITLE];
        yield 'a subtitle of another chapter' => ['See 11 TERMS > Gears.', CyberpunkRuleReference::NO_SUCH_SUBTITLE];
        yield 'a chapter that does not exist' => ['See CARDS > Gears.', CyberpunkRuleReference::NO_SUCH_CHAPTER];
        yield 'a name no title carries' => ['See Upkeep.', CyberpunkRuleReference::NO_SUCH_TITLE];
        yield 'a name two chapters carry' => ['See General.', CyberpunkRuleReference::SEVERAL_TITLES];
    }

    /**
     * @param list<array{string, string|null, string|null}> $expected
     */
    #[DataProvider('citations')]
    public function test_a_citation_form(string $text, array $expected): void
    {
        self::assertSame($expected, $this->rows($this->excerpt()->references($text)));
    }

    #[DataProvider('refusals')]
    public function test_a_citation_that_does_not_fall_right_is_never_guessed(string $text, string $reason): void
    {
        $references = $this->excerpt()->references($text);

        self::assertCount(1, $references);
        self::assertNull($references[0]->number);
        self::assertSame($reason, $references[0]->reason);
    }

    public function test_extract_returns_the_row_or_the_citation_as_printed_once_each(): void
    {
        self::assertSame(
            ['11.8', '11.8 Pay'],
            $this->excerpt()->extract('See 11.8 Draw. See 4 CARD TYPES > Gears. See 11.8 Draw. See 11.8 Pay.'),
        );
        self::assertSame([], $this->excerpt()->extract('No citation here.'));
    }

    /**
     * ADR 0535: a subtitle with no number leads to its table-of-contents title — the chapter it is printed in and its
     * title AS PRINTED, by a path or by its name alone; `GENERAL`, printed in two chapters, is never guessed.
     */
    public function test_extract_headings_returns_the_chapter_and_the_printed_title(): void
    {
        $headings = $this->excerpt()->extractHeadings(
            'See 4 CARD TYPES > Gears. See 11.8 Draw. See Ending an Attack. See 9 ATTACK, FIGHT, AND STEAL > General.'
            . ' See General.',
        );

        self::assertSame(
            [
                ['4', 'GEARS', '4 CARD TYPES > Gears'],
                ['9', 'ENDING AN ATTACK', 'Ending an Attack'],
                ['9', 'GENERAL', '9 ATTACK, FIGHT, AND STEAL > General'],
            ],
            array_map(static fn ($h): array => [$h->sectionIndex, $h->heading, $h->citation], $headings),
        );
        self::assertSame(['General'], $this->excerpt()->extract('See General.'));
    }

    /**
     * The 70 citations of the document, row for row the « Renvois » table of `document/RULES_INDEX.md`: the same
     * rule, the same citation, the same target — a numbered row resolved to its number, a subtitle with no number
     * left unresolved (reading A).
     */
    public function test_it_resolves_the_real_rulebook_as_its_index_does(): void
    {
        $contents = (string) file_get_contents(dirname(__DIR__, 5) . self::DOCUMENT);
        $parser = new CyberpunkRulebookParser();
        $extractor = CyberpunkRuleReferenceExtractor::forDocument($contents, $parser);

        $ours = [];
        foreach ($parser->parse($contents)->rules as $rule) {
            foreach ($extractor->references($rule->text) as $reference) {
                $ours[] = [$rule->ruleIndex, $reference->citation, $reference->number, $reference->reason];
            }
        }

        $expected = array_map(static fn (array $row): array => [
            $row[0],
            $row[1],
            $row[3] === '—' ? null : ltrim($row[3], '0'),
            $row[3] === '—' ? CyberpunkRuleReference::SUBTITLE_WITH_NO_NUMBER : null,
        ], $this->indexReferences());

        self::assertCount(70, $expected);
        self::assertSame($expected, $ours);
        self::assertSame(
            [47, 23],
            [count(array_filter($ours, static fn (array $r): bool => $r[2] !== null)),
                count(array_filter($ours, static fn (array $r): bool => $r[2] === null))],
        );
    }

    /**
     * What the importer will see: every number names a row of the document, no rule cites itself, and the 23
     * citations of a subtitle with no number come as a chapter and a title some row of that chapter carries
     * (ADR 0531, ADR 0535) — none left dangling.
     */
    public function test_extract_on_the_real_rulebook_feeds_the_importer_47_links_and_23_titles(): void
    {
        $contents = (string) file_get_contents(dirname(__DIR__, 5) . self::DOCUMENT);
        $parser = new CyberpunkRulebookParser();
        $extractor = CyberpunkRuleReferenceExtractor::forDocument($contents, $parser);
        $rules = $parser->parse($contents)->rules;
        $known = array_flip(array_map(static fn ($rule): string => $rule->ruleIndex, $rules));

        [$resolved, $dangling, $sections] = [0, 0, 0];
        foreach ($rules as $rule) {
            foreach ($extractor->extract($rule->text) as $target) {
                self::assertNotSame($rule->ruleIndex, $target);
                isset($known[$target]) ? ++$resolved : ++$dangling;
                $sections += (int) (isset($known[$target]) && $rules[$known[$target]]->kind === RuleKind::Section);
            }
        }

        self::assertSame([47, 0, 10], [$resolved, $dangling, $sections]);

        $titles = [];
        foreach ($rules as $rule) {
            if ($rule->heading !== null && $rule->sectionIndex !== null) {
                $titles[$rule->sectionIndex . ' > ' . $rule->heading] = true;
            }
        }
        $cited = [];
        foreach ($rules as $rule) {
            foreach ($extractor->extractHeadings($rule->text) as $heading) {
                $cited[] = $heading->sectionIndex . ' > ' . $heading->heading;
            }
        }

        self::assertCount(23, $cited);
        self::assertSame([], array_values(array_filter($cited, static fn (string $key): bool => !isset($titles[$key]))));
    }

    /**
     * ADR 0064: nothing of another plugin is read by this extractor, and the Core's import reads no plugin.
     */
    public function test_the_extractor_imports_nothing_from_another_plugin(): void
    {
        $root = dirname(__DIR__, 5);
        foreach (['CyberpunkRuleReferenceExtractor', 'CyberpunkRuleTargets', 'CyberpunkRuleReference'] as $class) {
            $path = $root . '/src/Plugin/CyberpunkTCG/Service/RuleImport/' . $class . '.php';
            $source = (string) file_get_contents($path);
            preg_match_all('/^use\s+App\\\\Plugin\\\\(\w+)\\\\/m', $source, $matches);
            self::assertSame([], array_diff(array_unique($matches[1]), ['CyberpunkTCG']), $class);
        }

        foreach (glob($root . '/src/Core/Rule/Import/*.php') ?: [] as $file) {
            self::assertStringNotContainsString('App\\Plugin\\', (string) file_get_contents($file), basename($file));
        }
    }

    private function excerpt(): CyberpunkRuleReferenceExtractor
    {
        return CyberpunkRuleReferenceExtractor::forDocument(self::EXCERPT, new CyberpunkRulebookParser());
    }

    /**
     * @param list<CyberpunkRuleReference> $references
     *
     * @return list<array{string, string|null, string|null}>
     */
    private function rows(array $references): array
    {
        return array_map(
            static fn (CyberpunkRuleReference $r): array => [$r->citation, $r->number, $r->reason],
            $references,
        );
    }

    /**
     * The rows of the « Renvois » table: Depuis, Renvoi, Cible, Numéro.
     *
     * @return list<list<string>>
     */
    private function indexReferences(): array
    {
        $index = (string) file_get_contents(dirname(__DIR__, 5) . self::INDEX);
        $start = (int) strpos($index, "\n## Renvois");
        $table = substr($index, $start, (int) strpos($index, '### Renvois non résolus', $start) - $start);
        preg_match_all('/^\| (\d[\d.]*) \| (.+?) \| (.+?) \| (.+?) \|$/m', $table, $matches, PREG_SET_ORDER);

        return array_map(static fn (array $m): array => [$m[1], $m[2], $m[3], $m[4]], $matches);
    }
}
