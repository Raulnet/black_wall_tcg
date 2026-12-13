<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Resources;

use App\Plugin\CyberpunkTCG\Ast\Census\CyberpunkCensusCorpusReader;
use App\Plugin\CyberpunkTCG\Keyword\CyberpunkKeywordDictionary;
use App\Plugin\CyberpunkTCG\Keyword\CyberpunkKeywordDiscovery;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use App\Plugin\CyberpunkTCG\Service\RuleImport\CyberpunkRulebookParser;
use App\Plugin\CyberpunkTCG\Service\RuleImport\CyberpunkRulebookReading;
use App\Plugin\CyberpunkTCG\Service\RuleImport\CyberpunkRuleSubtitle;
use PHPUnit\Framework\TestCase;

/**
 * **The closed keyword dictionary of Cyberpunk TCG, held against the rulebook it cites and the corpus that prints
 * it** (cyberpunk E2/1.1, E2/1.2 — the `☆` symbol, ADR 0533 —, E2/1.3 — the `€$` symbol, ADR 0540, and the value
 * notation `+`, ADR 0541).
 *
 * Every rule number, title and glossary group is read from the tracked rulebook through
 * {@see CyberpunkRulebookParser} — never from a list copied here; every printed form, variant and reminder text is
 * looked up in the tracked corpus on the card the entry names as its witness.
 */
final class KeywordDictionaryTest extends TestCase
{
    private const ROOT = __DIR__.'/../../../..';
    private const SCHEMA = '/src/Plugin/CyberpunkTCG/Resources/Schema/Keywords.schema.json';
    private const DOCUMENT = '/src/Plugin/CyberpunkTCG/document/';
    private const CORPUS = '/src/Plugin/CyberpunkTCG/Cards/cards.json';

    /** The genre is the glossary group the rule lives under, as an identifier: the only mapping written here. */
    private const GENRES = [
        'GENERAL TERMS' => 'general_term',
        'TRIGGER KEYWORDS' => 'trigger_keyword',
        'EFFECT KEYWORDS' => 'effect_keyword',
        'ACTIVATION SHORTHAND' => 'activation_shorthand',
    ];

    private ?CyberpunkRulebookReading $reading = null;

    public function testTheSchemaUsesOnlyTheKeywordsItsValidatorChecks(): void
    {
        self::assertSame([], CyberpunkJsonSchema::unsupportedKeywords(self::json(self::SCHEMA)));
    }

    public function testTheDictionaryValidatesItsSchema(): void
    {
        self::assertSame([], CyberpunkJsonSchema::validate(self::dictionary(), self::json(self::SCHEMA)));
    }

    public function testTheSchemaRejectsWhatItCloses(): void
    {
        $entry = self::keywords()[0];
        $missing = $entry;
        unset($missing['rule']);
        $broken = [
            'extra property' => ['note' => 'x'] + $entry,
            'genre outside the enum' => ['genre' => 'ability'] + $entry,
            'rule with a trailing dot' => ['rule' => '11.24.'] + $entry,
            'printed without braces' => ['printed' => 'Play'] + $entry,
            'symbol followed by a letter' => ['printed' => '☆X'] + $entry,
            'genre of no glossary group' => ['genre' => 'general_terms'] + $entry,
            'id not snake_case' => ['id' => 'Go-Solo'] + $entry,
            'variant without its decision' => [
                'variants' => [['printed' => '{Play}:', 'card' => 'x', 'decisions' => []]],
            ] + $entry,
            'rule missing' => $missing,
        ];

        foreach ($broken as $case => $keyword) {
            $document = ['keywords' => [$keyword]] + self::dictionary();
            self::assertNotSame([], CyberpunkJsonSchema::validate($document, self::json(self::SCHEMA)), $case);
        }
        $notation = self::dictionary()['notations'][0];
        $form = $notation['forms'][0];
        $brokenNotations = [
            'notation defined by a rule' => ['defined' => true] + $notation,
            'notation without its decision' => ['decisions' => []] + $notation,
            'form without its number' => ['forms' => [['form' => '+'] + $form]] + $notation,
            'meaning outside the enum' => ['forms' => [['meaning' => 'sign'] + $form]] + $notation,
            'notation citing a rule' => ['rule' => '2.10'] + $notation,
        ];
        foreach ($brokenNotations as $case => $entry) {
            $document = ['notations' => [$entry]] + self::dictionary();
            self::assertNotSame([], CyberpunkJsonSchema::validate($document, self::json(self::SCHEMA)), $case);
        }
    }

    public function testTheSourceIsTheTrackedRulebookAtItsDeclaredRevision(): void
    {
        $source = self::dictionary()['source'];

        self::assertSame($source['revision'], $this->reading()->result->version);
        self::assertFileExists(self::ROOT.'/src/Plugin/CyberpunkTCG/'.$source['corpus']);
    }

    public function testIdsAndPrintedFormsAreUnique(): void
    {
        $ids = array_column(self::keywords(), 'id');
        $forms = [...array_column(self::keywords(), 'printed')];
        foreach (self::keywords() as $keyword) {
            $forms = [...$forms, ...array_column($keyword['variants'], 'printed')];
        }

        self::assertSame($ids, array_values(array_unique($ids)));
        self::assertSame($forms, array_values(array_unique($forms)));
    }

    public function testEveryEntryCitesTheGlossarySubtitleThatDefinesItsTerm(): void
    {
        foreach (self::defined() as $keyword) {
            self::assertTrue($keyword['defined'], $keyword['id']);
            $subtitle = $this->subtitle($keyword['rule']);
            self::assertNotNull($subtitle, $keyword['id'].' : '.$keyword['rule'].' is no subtitle of the rulebook');
            self::assertSame('11', $subtitle->chapter, $keyword['id']);
            self::assertSame($keyword['title'], $subtitle->title, $keyword['id']);
            self::assertStringContainsString(strtoupper(self::termName($keyword)), $subtitle->title, $keyword['id']);
        }
    }

    public function testTheGenreIsTheGlossaryGroupTheRuleLivesUnder(): void
    {
        foreach (self::defined() as $keyword) {
            $group = $this->group($this->subtitle($keyword['rule']));
            self::assertSame($keyword['group'], $group->title, $keyword['id']);
            self::assertSame(self::GENRES[$group->title] ?? null, $keyword['genre'], $keyword['id']);
            // A group's introductory rule is the one it holds directly: `11.21`, `11.26`, none for the shorthand.
            self::assertSame($group->rules === [] ? null : $group->rules[0], $keyword['groupRule'], $keyword['id']);
        }
    }

    public function testTheRulebookFormIsPrintedInTheRulesOfItsSubtitle(): void
    {
        $texts = [];
        foreach ($this->reading()->result->rules as $rule) {
            $texts[$rule->ruleIndex] = $rule->text;
        }
        foreach (self::defined() as $keyword) {
            $rules = $this->subtitle($keyword['rule'])->rules ?? [];
            $printing = array_filter(
                $rules,
                static fn (string $number): bool => str_contains(
                    $texts[$number] ?? '',
                    (string) $keyword['rulebookForm'],
                ),
            );
            self::assertNotSame([], $printing, $keyword['id'].' : '.$keyword['rulebookForm']);
        }
    }

    /** A name the cards do not print (`€$` → Eddies, ADR 0540) is read in a rule of the subtitle the entry cites. */
    public function testEveryDeclaredNameIsPrintedInTheRulesOfItsSubtitle(): void
    {
        $texts = [];
        foreach ($this->reading()->result->rules as $rule) {
            $texts[$rule->ruleIndex] = $rule->text;
        }
        $named = array_filter(self::keywords(), static fn (array $keyword): bool => isset($keyword['name']));
        self::assertNotSame([], $named);
        foreach ($named as $keyword) {
            $rules = $this->subtitle($keyword['rule'])->rules ?? [];
            $printing = array_filter(
                $rules,
                static fn (string $number): bool => preg_match(
                    '/\\b'.preg_quote($keyword['name'], '/').'\\b/u',
                    $texts[$number] ?? '',
                ) === 1,
            );
            self::assertNotSame([], $printing, $keyword['id'].' : '.$keyword['name']);
        }
    }

    public function testEveryFormVariantAndReminderIsPrintedByItsWitnessCard(): void
    {
        $texts = self::corpusTexts();
        foreach (self::defined() as $keyword) {
            $forms = [['printed' => $keyword['printed'], 'card' => $keyword['card']], ...$keyword['variants']];
            foreach ($forms as $form) {
                self::assertMatchesRegularExpression(
                    '/'.preg_quote($form['printed'], '/').'(?!:)/u',
                    $texts[$form['card']] ?? '',
                    $keyword['id'].' : '.$form['printed'].' on '.$form['card'],
                );
            }
            foreach ($keyword['reminders'] as $reminder) {
                self::assertStringContainsString('('.$reminder['text'].')', $texts[$reminder['card']] ?? '');
            }
        }
    }

    /**
     * A term the rulebook does not define yet (`[BREACH]`, `[CHROME X]`, cyberpunk E1/1.7, ADR 0805) is printed between
     * square brackets by its witness card, a value read as `X`; it cites no rule, no title, no group, no form of the
     * rulebook and no reminder, and the tracked rulebook prints its name nowhere — the day it does, the entry is
     * defined from it.
     */
    public function testEveryUndefinedTermIsPrintedBetweenBracketsAndAbsentFromTheRulebook(): void
    {
        $texts = self::corpusTexts();
        $rulebook = (string) file_get_contents(
            self::ROOT.self::DOCUMENT.self::dictionary()['source']['document'],
        );
        $undefined = array_filter(self::keywords(), static fn (array $keyword): bool => $keyword['defined'] === false);
        self::assertEqualsCanonicalizing(['breach', 'chrome'], array_column($undefined, 'id'));
        foreach ($undefined as $keyword) {
            self::assertMatchesRegularExpression('/^\[[A-Z]+( [A-Z]+)*\]$/', $keyword['printed'], $keyword['id']);
            self::assertContains(
                $keyword['printed'],
                CyberpunkKeywordDiscovery::bracketed($texts[$keyword['card']] ?? ''),
                $keyword['id'].' on '.$keyword['card'],
            );
            foreach (['rulebookForm', 'genre', 'group', 'groupRule', 'rule', 'title'] as $field) {
                self::assertNull($keyword[$field], $keyword['id'].' : '.$field);
            }
            self::assertSame([], $keyword['variants'], $keyword['id']);
            self::assertSame([], $keyword['reminders'], $keyword['id']);
            $name = preg_replace('/ X$/', '', trim($keyword['printed'], '[]'));
            self::assertDoesNotMatchRegularExpression('/\b'.preg_quote((string) $name, '/').'\b/i', $rulebook);
        }
    }

    public function testTheCorpusPrintsEveryDeclaredFormAndNoUndeclaredOne(): void
    {
        $report = (new CyberpunkKeywordDiscovery())->discover(
            (new CyberpunkCensusCorpusReader())->read(self::ROOT.self::CORPUS),
            CyberpunkKeywordDictionary::fromFile(self::ROOT.'/'.CyberpunkKeywordDictionary::PATH),
        );

        self::assertSame([], $report['unknown']);
        self::assertSame([], $report['unprinted']);
        $undecided = array_column(self::dictionary()['undecided'], 'printed');
        self::assertEqualsCanonicalizing($undecided, $report['undecided']);
        self::assertEqualsCanonicalizing(array_column(self::dictionary()['notations'], 'printed'), $report['notations']);
        self::assertSame(['[BREACH]', '[CHROME X]'], $report['undefined']);
    }

    /**
     * Every printing of a value notation is one of its declared forms (`+N`, `N+`, ADR 0541), `N` standing for a
     * number, and every form is printed by its witness card as the text it quotes.
     */
    public function testEveryPrintingOfANotationIsOneOfItsForms(): void
    {
        $texts = self::corpusTexts();
        foreach (self::dictionary()['notations'] as $notation) {
            $symbol = preg_quote($notation['printed'], '/');
            $patterns = [];
            foreach ($notation['forms'] as $form) {
                $pattern = '/'.str_replace('N', '[0-9]+', preg_quote($form['form'], '/')).'/u';
                self::assertMatchesRegularExpression($pattern, $form['text'], $form['form']);
                self::assertStringContainsString($form['text'], $texts[$form['card']] ?? '', $form['card']);
                $patterns[] = $pattern;
            }
            foreach ($texts as $slug => $text) {
                $read = array_sum(array_map(static fn (string $p): int => (int) preg_match_all($p, $text), $patterns));
                self::assertSame((int) preg_match_all('/'.$symbol.'/u', $text), $read, $slug);
            }
        }
    }

    public function testEveryReminderTheCorpusPrintsAfterATermIsDeclared(): void
    {
        $dictionary = CyberpunkKeywordDictionary::fromFile(self::ROOT.'/'.CyberpunkKeywordDictionary::PATH);
        $declared = [];
        foreach (self::keywords() as $keyword) {
            foreach ($keyword['reminders'] as $reminder) {
                $declared[] = $keyword['id'].' | '.$reminder['text'];
            }
        }
        $printed = [];
        foreach (self::corpusTexts() as $text) {
            preg_match_all('/(\{[^{}]+\}:?|\p{S}+)\s*\(([^()]+)\)/u', $text, $matches, \PREG_SET_ORDER);
            foreach ($matches as $match) {
                $printed[] = $dictionary->keywordFor($match[1]).' | '.$match[2];
            }
        }

        self::assertEqualsCanonicalizing($declared, array_values(array_unique($printed)));
    }

    /**
     * A symbol left undecided (cyberpunk E2/1.2) is printed by its witness card, is no declared form, and names a
     * question the task file carries under its anchor — the guard stays green on it only while that question stands.
     */
    public function testEveryUndecidedSymbolIsPrintedUndeclaredAndAsked(): void
    {
        $texts = self::corpusTexts();
        $dictionary = CyberpunkKeywordDictionary::fromFile(self::ROOT.'/'.CyberpunkKeywordDictionary::PATH);
        $undecided = self::dictionary()['undecided'];
        // A symbol is undecided OR a value notation, never both: the guard would not know which to name.
        self::assertSame([], array_intersect(
            array_column($undecided, 'printed'),
            array_column(self::dictionary()['notations'], 'printed'),
        ));
        foreach ($undecided as $entry) {
            self::assertStringContainsString($entry['printed'], $texts[$entry['card']] ?? '', $entry['printed']);
            self::assertNull($dictionary->keywordFor($entry['printed']), $entry['printed']);
            [$file, $anchor] = explode('#', $entry['question'], 2);
            self::assertFileExists(self::ROOT.'/'.$file);
            self::assertStringContainsString('id="'.$anchor.'"', (string) file_get_contents(self::ROOT.'/'.$file));
        }
    }

    public function testEveryCitedDecisionIsAnAdrOfTheRepository(): void
    {
        $cited = [...self::dictionary()['decisions'], ...array_merge(...array_column(
            self::dictionary()['notations'],
            'decisions',
        ))];
        foreach (self::keywords() as $keyword) {
            $cited = [...$cited, ...$keyword['decisions']];
            foreach ($keyword['variants'] as $variant) {
                $cited = [...$cited, ...$variant['decisions']];
            }
        }
        foreach (array_unique($cited) as $adr) {
            self::assertNotSame([], glob(self::ROOT.'/docs/adr/'.$adr.'-*.md') ?: [], 'ADR '.$adr);
        }
    }

    private function reading(): CyberpunkRulebookReading
    {
        $document = self::ROOT.self::DOCUMENT.self::dictionary()['source']['document'];

        return $this->reading ??= (new CyberpunkRulebookParser())->read((string) file_get_contents($document));
    }

    private function subtitle(?string $number): ?CyberpunkRuleSubtitle
    {
        foreach ($this->reading()->subtitles as $subtitle) {
            if ($number !== null && $subtitle->number === $number) {
                return $subtitle;
            }
        }

        return null;
    }

    private function group(?CyberpunkRuleSubtitle $entry): CyberpunkRuleSubtitle
    {
        foreach ($this->reading()->subtitles as $subtitle) {
            if ($entry !== null && $subtitle->line === $entry->parentLine) {
                return $subtitle;
            }
        }
        self::fail('no glossary group above '.($entry->number ?? 'null'));
    }

    /**
     * The name the glossary subtitle carries: the braced term (`{Go Solo}` → `Go Solo`), or for a symbol the reminder
     * the cards print after it (`☆ (Street Cred)` → `Street Cred`).
     *
     * @param array<string, mixed> $keyword
     */
    private static function termName(array $keyword): string
    {
        if (str_starts_with($keyword['printed'], '{')) {
            return trim($keyword['printed'], '{}:');
        }

        return $keyword['reminders'][0]['text'] ?? $keyword['printed'];
    }

    /** @return array<string, string> slug → English rules text */
    private static function corpusTexts(): array
    {
        $texts = [];
        foreach ((new CyberpunkCensusCorpusReader())->read(self::ROOT.self::CORPUS) as $card) {
            $texts[$card->slug] = $card->text ?? '';
        }

        return $texts;
    }

    /** @return array<string, mixed> */
    private static function dictionary(): array
    {
        return self::json('/'.CyberpunkKeywordDictionary::PATH);
    }

    /** @return list<array<string, mixed>> */
    private static function keywords(): array
    {
        return self::dictionary()['keywords'];
    }

    /** @return list<array<string, mixed>> the entries the rulebook defines, each citing its rule */
    private static function defined(): array
    {
        return array_values(array_filter(self::keywords(), static fn (array $keyword): bool => $keyword['defined']));
    }

    /** @return array<string, mixed> */
    private static function json(string $path): array
    {
        return json_decode((string) file_get_contents(self::ROOT.$path), true, 512, \JSON_THROW_ON_ERROR);
    }
}
