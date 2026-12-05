<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Resources;

use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstCorpus;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstVocabulary;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkCardAstCompiler;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use PHPUnit\Framework\TestCase;

/**
 * **The closed vocabularies of the Cyberpunk CardAst, held against the corpus that prints them, the rulebook they cite
 * and the schema that enumerates them** (cyberpunk E2/2.1 T1).
 *
 * No term enters without a card that prints it: every printed form is looked up, word-bounded, in the English text of
 * the witness card it names. No rule number is guessed: every cited number is a rule or a numbered subtitle of the
 * tracked rulebook. The schema's enumerations are the dictionaries' ids, so neither can grow without the other.
 * What the keyword dictionary says of a symbol is what the compiler reads (cyberpunk E2/1.3): a keyword at the head
 * of a line is a braced term, and the two readings of `+` (ADR 0541) are a bonus and a comparison.
 */
final class AstVocabularyTest extends TestCase
{
    private const ROOT = __DIR__.'/../../../..';
    private const DICTIONARY = '/src/Plugin/CyberpunkTCG/Resources/Dictionary/';
    private const SCHEMAS = '/src/Plugin/CyberpunkTCG/Resources/Schema/';
    private const RULEBOOK = '/src/Plugin/CyberpunkTCG/document/RULE_Cyberpunk_TCG_EN_2026.md';
    private const VOCABULARIES = ['verbs', 'targets', 'filters', 'durations', 'zones', 'comparisons'];

    /** Which `$defs` enumeration of the CardAst schema each vocabulary (and category) fills. */
    private const ENUMS = [
        'verbs' => 'VerbId',
        'targets:type' => 'TypeId',
        'targets:player' => 'PlayerId',
        'targets:allegiance' => 'AllegianceId',
        'targets:state' => 'StateId',
        'targets:color' => 'ColorId',
        'targets:die' => 'DieId',
        'filters:property' => 'PropertyId',
        'comparisons' => 'ComparisonId',
        'durations:duration' => 'DurationId',
        'durations:while' => 'WhileId',
        'durations:timing' => 'TimingId',
        'zones' => 'ZoneId',
    ];

    public function testTheSchemasUseOnlyTheKeywordsTheirValidatorChecks(): void
    {
        foreach (['CardAst', 'Vocabulary', 'Questions'] as $schema) {
            self::assertSame([], CyberpunkJsonSchema::unsupportedKeywords(self::schema($schema)), $schema);
        }
    }

    public function testEveryVocabularyValidatesItsSchema(): void
    {
        foreach (self::VOCABULARIES as $name) {
            $document = self::json(self::DICTIONARY.$name.'.json');
            self::assertSame([], CyberpunkJsonSchema::validate($document, self::schema('Vocabulary')), $name);
            self::assertSame($name, $document['vocabulary']);
        }
    }

    public function testEveryPrintedFormIsPrintedByItsWitnessCard(): void
    {
        $texts = self::corpusTexts();
        foreach (self::entries() as $label => $entry) {
            foreach ($entry['printed'] as $printed) {
                self::assertArrayHasKey($printed['card'], $texts, $label);
                self::assertMatchesRegularExpression(
                    self::wordPattern($printed['text']),
                    $texts[$printed['card']],
                    $label.' : « '.$printed['text'].' » on '.$printed['card'],
                );
            }
        }
    }

    public function testEveryCitedRuleIsARuleOrANumberedSubtitleOfTheTrackedRulebook(): void
    {
        $numbers = self::rulebookNumbers();
        foreach (self::entries() as $label => $entry) {
            self::assertSame($entry['rule'] !== null, $entry['defined'], $label);
            if ($entry['rule'] !== null) {
                self::assertContains($entry['rule'], $numbers, $label.' cites '.$entry['rule']);
            }
        }
    }

    public function testIdsAreUniqueWithinTheirCategory(): void
    {
        $keys = array_keys(self::entries());

        self::assertSame($keys, array_values(array_unique($keys)));
    }

    public function testTheSchemaEnumerationsAreTheDictionaryIds(): void
    {
        $byField = [];
        foreach (self::entries() as $label => $entry) {
            [$vocabulary] = explode(':', $label);
            $field = isset($entry['category']) ? $vocabulary.':'.$entry['category'] : $vocabulary;
            $byField[$field][] = $entry['id'];
        }
        $defs = self::schema('CardAst')['$defs'];
        foreach (self::ENUMS as $field => $def) {
            self::assertSame($byField[$field] ?? [], $defs[$def]['enum'], $field.' ↔ '.$def);
        }
        self::assertSame(
            $byField['durations:frequency'] ?? [],
            $defs['Instruction']['properties']['frequency']['enum'],
        );
        $braced = array_filter(
            self::json(self::DICTIONARY.'keywords.json')['keywords'],
            static fn (array $keyword): bool => preg_match(CyberpunkAstVocabulary::BRACED, $keyword['printed']) === 1,
        );
        self::assertSame(array_column(array_values($braced), 'id'), $defs['KeywordId']['enum']);
    }

    /**
     * A general term of the keyword dictionary (`☆`, ADR 0533) is the `filters` property the compiler reads: the same
     * identifier, its printed form being the symbol followed by its reminder, so that renaming either side is red.
     */
    public function testEveryGeneralTermIsTheFilterPropertyTheCompilerReads(): void
    {
        $vocabulary = CyberpunkAstVocabulary::fromDirectory(self::ROOT.'/'.CyberpunkAstVocabulary::DIRECTORY);
        $terms = array_filter(
            self::json(self::DICTIONARY.'keywords.json')['keywords'],
            static fn (array $keyword): bool => $keyword['genre'] === CyberpunkAstVocabulary::GENERAL_TERM,
        );
        self::assertNotSame([], $terms);
        foreach ($terms as $term) {
            self::assertNotSame([], $term['reminders'], $term['id']);
            foreach ($term['reminders'] as $reminder) {
                $printed = $term['printed'].' ('.$reminder['text'].')';
                self::assertSame($term['id'], $vocabulary->idFor('filters:property', $printed), $printed);
            }
            self::assertNull($vocabulary->keyword($term['printed']), $term['id'].' is not a braced keyword');
        }
        self::assertSame('spend', $vocabulary->keyword('{Spend}:'));
    }

    /**
     * A keyword at the head of a line is a term between braces, read on its printed form and not on its genre: `€$`
     * (ADR 0540) shares the genre of `{Spend}` (ACTIVATION SHORTHAND) and is no keyword of the CardAst, like `☆`.
     */
    public function testAKeywordAtTheHeadOfALineIsABracedTermWhateverItsGenre(): void
    {
        $vocabulary = CyberpunkAstVocabulary::fromDirectory(self::ROOT.'/'.CyberpunkAstVocabulary::DIRECTORY);
        $genres = ['braced' => [], 'symbol' => []];
        foreach (self::json(self::DICTIONARY.'keywords.json')['keywords'] as $keyword) {
            $braced = preg_match(CyberpunkAstVocabulary::BRACED, $keyword['printed']) === 1;
            $genres[$braced ? 'braced' : 'symbol'][] = $keyword['genre'];
            self::assertSame($braced ? $keyword['id'] : null, $vocabulary->keyword($keyword['printed']), $keyword['id']);
        }
        self::assertNull($vocabulary->keyword('€$'));
        self::assertNull($vocabulary->keyword('☆'));
        // The genre alone cannot be the criterion: a symbol shares its genre with a braced keyword.
        self::assertNotSame([], array_intersect($genres['symbol'], $genres['braced']));
    }

    /**
     * The two forms of the value notation `+` (ADR 0541) are what the compiler reads on their witness cards: `+N` a
     * bonus of N carried by an instruction, `N+` the comparison `ge` of a filter or a condition, whose printed forms
     * the `comparisons` vocabulary holds.
     */
    public function testTheTwoReadingsOfPlusAreThoseTheCompilerReads(): void
    {
        $vocabulary = CyberpunkAstVocabulary::fromDirectory(self::ROOT.'/'.CyberpunkAstVocabulary::DIRECTORY);
        $compiler = new CyberpunkCardAstCompiler($vocabulary, 'NOV 17, 2026');
        $cards = [];
        foreach ((new CyberpunkAstCorpus())->read(self::ROOT.'/src/Plugin/CyberpunkTCG/Cards/cards.json') as $card) {
            $cards[$card->slug] = $card;
        }
        $meanings = [];
        foreach (self::json(self::DICTIONARY.'keywords.json')['notations'] as $notation) {
            foreach ($notation['forms'] as $form) {
                $meanings[] = $form['meaning'];
                self::assertArrayHasKey($form['card'], $cards, $form['form']);
                $number = (int) preg_replace('/\D/', '', $form['text']);
                $nodes = self::nodesPrinting($compiler->compile($cards[$form['card']]), $form['text']);
                $read = array_filter($nodes, static fn (array $node): bool => match ($form['meaning']) {
                    'bonus' => ($node['kind'] ?? null) === 'instruction' && \in_array(
                        ['value' => $number],
                        array_filter($node, 'is_array'),
                        true,
                    ),
                    'at_least' => ($node['comparison'] ?? null) === 'ge' && ($node['value'] ?? null) === $number,
                    default => false,
                });
                self::assertNotSame([], $read, $form['form'].' on '.$form['card']);
                if ($form['meaning'] === 'at_least') {
                    $comparison = (string) preg_replace('/^[0-9]+/', '', $form['text']);
                    self::assertSame('ge', $vocabulary->idFor('comparisons', $comparison), $comparison);
                }
            }
        }
        self::assertSame(['bonus', 'at_least'], $meanings);
    }

    public function testEveryCitedDecisionIsAnAdrOfTheRepository(): void
    {
        foreach (self::entries() as $label => $entry) {
            foreach ($entry['decisions'] as $adr) {
                self::assertNotSame([], glob(self::ROOT.'/docs/adr/'.$adr.'-*.md') ?: [], $label.' : ADR '.$adr);
            }
        }
    }

    /** The FAQ is authoritative (ADR 0562): an entry it fixes cites a question the tracked FAQ asks and answers. */
    public function testEveryCitedFaqEntryIsAQuestionOfTheTrackedFaq(): void
    {
        $faq = (string) file_get_contents(self::ROOT.'/src/Plugin/CyberpunkTCG/document/FAQ_Cyberpunk_TCG_EN.md');
        $cited = 0;
        foreach (self::entries() as $label => $entry) {
            foreach ($entry['faq'] ?? [] as $number) {
                ++$cited;
                $n = substr($number, 1);
                self::assertMatchesRegularExpression('/^Q'.$n.' \S/m', $faq, $label.' : '.$number);
                self::assertMatchesRegularExpression('/^A'.$n.' \S/m', $faq, $label.' : '.$number);
                self::assertStringContainsString($number, $entry['note'] ?? '', $label.' : the note says why');
            }
        }
        self::assertGreaterThan(0, $cited);
    }

    public function testEveryRecordedQuestionIsPrintedByItsCard(): void
    {
        $document = self::json(self::DICTIONARY.'questions.json');
        self::assertSame([], CyberpunkJsonSchema::validate($document, self::schema('Questions')));
        $texts = self::corpusTexts();
        $ids = array_column($document['questions'], 'id');
        self::assertSame($ids, array_values(array_unique($ids)));
        foreach ($document['questions'] as $question) {
            self::assertStringContainsString($question['text'], $texts[$question['card']] ?? '', $question['id']);
        }
    }

    /**
     * Every node of an artifact whose printed `text` holds the given form.
     *
     * @return list<array<string, mixed>>
     */
    private static function nodesPrinting(mixed $node, string $printed): array
    {
        if (!\is_array($node)) {
            return [];
        }
        $found = \is_string($node['text'] ?? null) && str_contains($node['text'], $printed) ? [$node] : [];
        foreach ($node as $child) {
            $found = [...$found, ...self::nodesPrinting($child, $printed)];
        }

        return $found;
    }

    /** @return array<string, array<string, mixed>> `verbs:draw`, `targets:state:ready` → the entry */
    private static function entries(): array
    {
        $entries = [];
        foreach (self::VOCABULARIES as $name) {
            foreach (self::json(self::DICTIONARY.$name.'.json')['entries'] as $entry) {
                $label = $name.(isset($entry['category']) ? ':'.$entry['category'] : '').':'.$entry['id'];
                self::assertArrayNotHasKey($label, $entries, $label.' declared twice');
                $entries[$label] = $entry;
            }
        }

        return $entries;
    }

    /** A form that starts and ends with a word character is matched as a whole word; a symbol, as printed. */
    private static function wordPattern(string $form): string
    {
        $quoted = preg_quote($form, '/');
        if (preg_match('/^\w.*\w$|^\w$/u', $form) === 1) {
            return '/(?<![\w-])'.$quoted.'(?![\w-])/iu';
        }

        return '/'.$quoted.'/iu';
    }

    /** @return list<string> every rule number and numbered subtitle of the tracked rulebook */
    private static function rulebookNumbers(): array
    {
        $document = (string) file_get_contents(self::ROOT.self::RULEBOOK);
        preg_match_all('/^(?:##### )?([0-9]+(?:\.[0-9]+)+) /m', $document, $matches);

        return array_values(array_unique($matches[1]));
    }

    /** @return array<string, string> slug → English rules text, curly apostrophes read as straight ones */
    private static function corpusTexts(): array
    {
        $texts = [];
        foreach (self::json('/src/Plugin/CyberpunkTCG/Cards/cards.json')['cards'] as $card) {
            $texts[$card['slug']] = str_replace('’', "'", (string) ($card['official_rules_text_en'] ?? ''));
        }

        return $texts;
    }

    /** @return array<string, mixed> */
    private static function schema(string $name): array
    {
        return self::json(self::SCHEMAS.$name.'.schema.json');
    }

    /** @return array<string, mixed> */
    private static function json(string $path): array
    {
        return json_decode((string) file_get_contents(self::ROOT.$path), true, 512, \JSON_THROW_ON_ERROR);
    }
}
