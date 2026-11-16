<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Resources;

use App\Plugin\OnePieceCardGame\Ast\Index\EffectFamilies;
use App\Plugin\OnePieceCardGame\Ast\Index\FamilyMatcher;
use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use App\Plugin\OnePieceCardGame\Service\RuleImport\OnePieceRulebookParser;
use PHPUnit\Framework\TestCase;

/**
 * one-piece E4/5.2 — **the closed table of effect families, `effect-families.json`**, held against its schema, against
 * the compiler's dictionaries and against the rulebook. The guard the task asks for: every verb of `instructions.json`
 * and of its `keywordReferences` is either named by a family's pattern or set aside in `unclassified` — never both,
 * never neither —, so a verb added to the dictionary turns this test red until someone ranges it.
 */
final class EffectFamiliesTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../..';
    private const DICTIONARIES = '/src/Plugin/OnePieceCardGame/Resources/Dictionary/';
    private const FILE = self::DICTIONARIES . 'effect-families.json';
    private const SCHEMA = '/src/Plugin/OnePieceCardGame/Resources/Schema/EffectFamilies.schema.json';
    private const RULEBOOK = '/src/Plugin/OnePieceCardGame/document/OnePiece_Regles_completes_fr_FR.md';

    public function testTheTableValidatesItsSchemaWhichUsesOnlyTheSubset(): void
    {
        $schema = self::json(self::SCHEMA);
        $document = self::json(self::FILE);

        self::assertSame([], JsonSchemaSubset::unsupportedKeywords($schema));
        self::assertSame([], JsonSchemaSubset::validate($document, $schema));
        self::assertSame('1.1', $document['version']);
        self::assertSame($document['version'], $schema['properties']['version']['const']);
        $source = ['document' => 'OnePiece_Regles_completes_fr_FR.md', 'revision' => '1.2.1'];
        self::assertSame($source, $document['source']);

        $broken = $document;
        $broken['families'][0]['match'][0]['zone'] = 'deck_zone';
        self::assertNotSame([], JsonSchemaSubset::validate($broken, $schema), 'a pattern key the schema does not name');
        $broken = $document;
        unset($broken['families'][0]['match'][0]['predicate']);
        self::assertNotSame([], JsonSchemaSubset::validate($broken, $schema), 'a pattern leaving the predicate open');
    }

    public function testEveryVerbOfTheDictionaryIsRangedOrSetAsideAndNeverBoth(): void
    {
        $instructions = self::json(self::DICTIONARIES . 'instructions.json');
        $verbs = [...array_column($instructions['instructions'], 'id'),
            ...array_column($instructions['keywordReferences'], 'keyword')];
        $families = self::families();
        $ranged = [];
        foreach ($families->families() as $family) {
            foreach ($family->matchers as $matcher) {
                $verb = $matcher->constraints()['verb'] ?? null;
                if ($verb !== null) {
                    $ranged[$verb] = true;
                }
            }
        }
        $aside = $families->unclassified();

        self::assertSame([], array_values(array_intersect(array_keys($ranged), array_keys($aside))), 'both');
        self::assertSame([], array_values(array_diff($verbs, array_keys($ranged), array_keys($aside))), 'neither');
        self::assertSame([], array_values(array_diff(array_keys($ranged), $verbs)), 'a verb no dictionary defines');
        self::assertSame([], array_values(array_diff(array_keys($aside), $verbs)), 'a verb no dictionary defines');
        self::assertCount(8, $families->families());
        self::assertCount(15, $aside);
    }

    public function testEveryIdentifierOfAPatternIsAnEntryOfItsDictionary(): void
    {
        $document = self::json(self::FILE);
        $known = [
            'predicate' => self::ids('predicates.json', 'predicates'),
            'modifier' => self::ids('modifiers.json', 'modifiers'),
            'from' => self::ids('zones.json', 'zones'),
            'to' => self::ids('zones.json', 'zones'),
        ];
        $categories = self::ids('selector.json', 'categories');
        self::assertSame([], array_values(array_diff($document['fieldCategories'], $categories)));
        foreach ($document['families'] as $family) {
            foreach ($family['match'] as $pattern) {
                foreach ($known as $key => $ids) {
                    if (\is_string($pattern[$key] ?? null)) {
                        self::assertContains($pattern[$key], $ids, "{$family['id']}: {$key}");
                    }
                }
                if (\is_array($pattern['targetCategories'] ?? null)) {
                    self::assertSame([], array_values(array_diff($pattern['targetCategories'], $categories)));
                }
            }
        }
    }

    public function testEveryRuleIsANumberOfTheRulebook(): void
    {
        $rules = [];
        $contents = (string) file_get_contents(self::ROOT . self::RULEBOOK);
        foreach ((new OnePieceRulebookParser())->parse($contents)->rules as $rule) {
            $rules[$rule->ruleIndex] = true;
        }
        $cited = 0;
        foreach (self::families()->families() as $family) {
            if ($family->rule !== null) {
                ++$cited;
                self::assertArrayHasKey($family->rule, $rules, $family->id);
            }
        }
        self::assertSame(4, $cited);
    }

    public function testAPatternConstrainsWhatItNamesAndOnlyThat(): void
    {
        $matcher = FamilyMatcher::of(['node' => 'instruction', 'verb' => 'rest', 'predicate' => null,
            'targetCategories' => 'field'], ['character', 'leader']);
        $rest = ['verb' => 'rest', 'predicate' => null, 'target' => ['categories' => ['character']]];

        self::assertTrue($matcher->matches($rest, FamilyMatcher::INSTRUCTION));
        self::assertFalse($matcher->matches($rest, FamilyMatcher::REPLACED_EVENT));
        self::assertFalse($matcher->matches(['predicate' => 'cannot'] + $rest, FamilyMatcher::INSTRUCTION));
        self::assertFalse($matcher->matches(['target' => ['categories' => ['pronoun']]] + $rest, 'instruction'));
        self::assertFalse($matcher->matches(['target' => ['categories' => []]] + $rest, 'instruction'));
        self::assertFalse($matcher->matches(['target' => null] + $rest, 'instruction'));

        $zone = FamilyMatcher::of(['node' => 'instruction', 'verb' => 'look_at', 'predicate' => null,
            'from' => 'deck_zone'], []);
        self::assertTrue($zone->matches(['verb' => 'look_at', 'from' => ['zone' => 'deck_zone']], 'instruction'));
        self::assertFalse($zone->matches(['verb' => 'look_at', 'from' => ['zone' => 'life_zone']], 'instruction'));
        self::assertFalse($zone->matches(['verb' => 'look_at', 'from' => null], 'instruction'));
    }

    private static function families(): EffectFamilies
    {
        return new EffectFamilies(self::ROOT . self::FILE);
    }

    /** @return list<string> */
    private static function ids(string $file, string $list): array
    {
        return array_column(self::json(self::DICTIONARIES . $file)[$list], 'id');
    }

    /** @return array<string, mixed> */
    private static function json(string $file): array
    {
        $decoded = json_decode((string) file_get_contents(self::ROOT . $file), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }
}
