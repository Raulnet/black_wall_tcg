<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Interaction;

use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use PHPUnit\Framework\TestCase;

/**
 * **The closed vocabulary of the interaction keys** (cyberpunk E5/1.3): `Resources/Dictionary/interactions.json`,
 * validated by its schema like the other dictionaries of the plugin. Every rule it cites is a rule or a numbered
 * subtitle of the tracked rulebook, every verb an entry of `verbs.json`, every keyword an effect keyword of
 * `keywords.json`, every witness a card of the tracked corpus, every decision an ADR — nothing is guessed.
 */
final class InteractionsDictionaryTest extends TestCase
{
    private const string ROOT = __DIR__.'/../../../../..';
    private const string PLUGIN = '/src/Plugin/CyberpunkTCG';
    private const string SCHEMA = self::PLUGIN.'/Resources/Schema/Interactions.schema.json';
    private const string FILE = self::PLUGIN.'/Resources/Dictionary/interactions.json';

    /** The five feeds of the rulebook ADR 0597 names, and the activation of {Blocker} ADR 0600 adds. */
    private const array RULE_FEEDS = ['11.14', '9.20.1.2', '8.6.5', '4.14', '11.4.2.3', '11.28.2'];

    public function testTheSchemaUsesOnlyTheKeywordsItsValidatorChecks(): void
    {
        self::assertSame([], CyberpunkJsonSchema::unsupportedKeywords(self::json(self::SCHEMA)));
    }

    public function testTheFileValidatesItsSchemaAndTheSchemaRefusesWhatItCloses(): void
    {
        $file = self::json(self::FILE);
        $schema = self::json(self::SCHEMA);
        self::assertSame([], CyberpunkJsonSchema::validate($file, $schema));

        $broken = $file;
        $broken['keys'][0]['note'] = 'x';
        self::assertNotSame([], CyberpunkJsonSchema::validate($broken, $schema), 'extra property');
        $broken = $file;
        $broken['keys'][0]['providers'][0]['by'] = 'guess';
        self::assertNotSame([], CyberpunkJsonSchema::validate($broken, $schema), 'unknown provider');
        $broken = $file;
        $broken['keys'][0]['parameter'] = 'name';
        self::assertNotSame([], CyberpunkJsonSchema::validate($broken, $schema), 'unknown parameter');
    }

    public function testEveryRuleCitedIsInTheRulebookAndARuleIsDefinedIffItHasANumber(): void
    {
        $numbers = self::rulebookNumbers();
        foreach (self::json(self::FILE)['keys'] as $key) {
            self::assertSame(null !== $key['rule'], $key['defined'], $key['id']);
            if (null !== $key['rule']) {
                self::assertContains($key['rule'], $numbers, $key['id'].' cites '.$key['rule']);
            }
            foreach ($key['providers'] as $provider) {
                self::assertSame('rule' === $provider['by'], isset($provider['rule']), $key['id'].' rule provider');
                if ('rule' === $provider['by']) {
                    self::assertContains($provider['rule'], $numbers, $key['id'].' fed by '.$provider['rule']);
                    self::assertArrayHasKey('feeds', $provider, $key['id']);
                    self::assertArrayHasKey('label', $provider, $key['id']);
                }
            }
        }
    }

    /** ADR 0597 and ADR 0600: the rulebook feeds six keys, and one rule has one label wherever it feeds. */
    public function testTheRulesThatFeedAreTheDecidedOnesAndOneRuleHasOneLabel(): void
    {
        $labels = [];
        foreach (self::json(self::FILE)['keys'] as $key) {
            foreach ($key['providers'] as $provider) {
                if ('rule' === $provider['by']) {
                    $labels[$provider['rule']][$provider['label']] = true;
                }
            }
        }
        $fed = array_keys($labels);
        sort($fed, \SORT_STRING);
        $expected = self::RULE_FEEDS;
        sort($expected, \SORT_STRING);

        self::assertSame($expected, $fed);
        foreach ($labels as $rule => $byLabel) {
            self::assertCount(1, $byLabel, $rule.' has one label');
        }
    }

    public function testEveryVerbIsAVerbOfTheVocabularyAndEveryWitnessACardOfTheCorpus(): void
    {
        $verbs = array_column(self::json(self::PLUGIN.'/Resources/Dictionary/verbs.json')['entries'], 'id');
        $slugs = array_column(self::json(self::PLUGIN.'/Cards/cards.json')['cards'], 'slug');
        foreach (self::json(self::FILE)['keys'] as $key) {
            self::assertContains($key['demand']['card'], $slugs, $key['id'].' demand witness');
            foreach ($key['demand']['verbs'] ?? [] as $verb) {
                self::assertContains($verb, $verbs, $key['id'].' demand verb');
            }
            foreach ($key['providers'] as $provider) {
                if ('rule' !== $provider['by']) {
                    self::assertContains($provider['card'] ?? '', $slugs, $key['id'].' provider witness');
                }
                foreach ($provider['verbs'] ?? [] as $verb) {
                    self::assertContains($verb, $verbs, $key['id'].' provider verb');
                }
            }
        }
    }

    /** A rule of a parameterised entry names the one value it feeds: an effect keyword of `keywords.json`. */
    public function testAKeywordValueIsAnEffectKeyword(): void
    {
        $effect = [];
        foreach (self::json(self::PLUGIN.'/Resources/Dictionary/keywords.json')['keywords'] as $keyword) {
            if ('effect_keyword' === $keyword['genre']) {
                $effect[] = $keyword['id'];
            }
        }
        foreach (self::json(self::FILE)['keys'] as $key) {
            foreach ($key['providers'] as $provider) {
                if (isset($provider['value'])) {
                    self::assertSame('keyword', $key['parameter'] ?? null, $key['id']);
                    self::assertContains($provider['value'], $effect, $key['id']);
                }
            }
        }
        self::assertContains('blocker', $effect);
    }

    /** ADR 0601: the family « against the rival » is one, and its keys have no provider; every other key has one. */
    public function testEveryKeyHasADeclaredFamilyAndOnlyTheRivalFamilyHasNoProvider(): void
    {
        $file = self::json(self::FILE);
        $families = array_column($file['families'], 'rival', 'id');
        self::assertSame([true], array_values(array_filter($families)), 'one rival family');
        $ids = [];
        foreach ($file['keys'] as $key) {
            self::assertArrayHasKey($key['family'], $families, $key['id']);
            self::assertSame($families[$key['family']], [] === $key['providers'], $key['id']);
            self::assertArrayNotHasKey($key['id'], $ids, 'one entry per key');
            $ids[$key['id']] = true;
        }
        foreach (array_keys($families) as $family) {
            self::assertContains($family, array_column($file['keys'], 'family'), $family.' has a key');
        }
    }

    public function testTheDecisionsExist(): void
    {
        $file = self::json(self::FILE);
        $decisions = [...$file['decisions'], ...array_merge(...array_column($file['families'], 'decisions'))];
        foreach ($file['keys'] as $key) {
            $decisions = [...$decisions, ...$key['decisions']];
        }
        foreach (array_unique($decisions) as $adr) {
            self::assertNotSame([], glob(self::ROOT.'/docs/adr/'.$adr.'-*.md') ?: [], 'ADR '.$adr);
        }
    }

    /** @return list<string> every rule number and numbered subtitle of the tracked rulebook */
    private static function rulebookNumbers(): array
    {
        $document = (string) file_get_contents(self::ROOT.self::PLUGIN.'/document/RULE_Cyberpunk_TCG_EN_2026.md');
        preg_match_all('/^(?:##### )?([0-9]+(?:\.[0-9]+)+) /m', $document, $matches);

        return array_values(array_unique($matches[1]));
    }

    /** @return array<string, mixed> */
    private static function json(string $path): array
    {
        $document = json_decode((string) file_get_contents(self::ROOT.$path), true, 512, \JSON_THROW_ON_ERROR);
        \assert(\is_array($document));

        return $document;
    }
}
