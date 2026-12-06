<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Resources;

use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use App\Plugin\OnePieceCardGame\Service\RuleImport\OnePieceRulebookParser;
use PHPUnit\Framework\TestCase;

/**
 * one-piece E8/1.1 — **the closed vocabulary of the interaction keys, `interactions.json`**, held against its
 * schema, against the plugin's dictionaries, the rulebook, the tracked corpus and its ledger. Every verb, keyword, selector
 * filter, category, owner, zone, state, predicate, modifier and comparator it cites is an entry of its dictionary,
 * every rule a number of the rulebook, every witness a card the ledger reads, every decision an ADR — nothing is
 * guessed. No service reads the file yet (E8/2.1).
 */
final class InteractionsDictionaryTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../..';
    private const PLUGIN = '/src/Plugin/OnePieceCardGame';
    private const DICTIONARIES = self::PLUGIN . '/Resources/Dictionary/';
    private const FILE = self::DICTIONARIES . 'interactions.json';
    private const SCHEMA = self::PLUGIN . '/Resources/Schema/Interactions.schema.json';
    private const RULEBOOK = self::PLUGIN . '/document/OnePiece_Regles_completes_fr_FR.md';

    /** The seven feeds of the rulebook ADR 0610 names, from the survey (`0.1#fournit-sans-texte-op`). */
    private const RULE_FEEDS = ['2.9.2', '3.5.1', '4.6.2.1', '6.4.1', '6.5.5.1', '7.1.1.1', '7.1.4.1.2'];

    /** Where each kind of identifier a side reads is declared: file, list, field. */
    private const NODE_SOURCES = [
        'keywords' => [['keywords.json', 'keywords', 'id']],
        'filters' => [['selector.json', 'filters', 'id']],
        'categories' => [['selector.json', 'categories', 'id']],
        'owners' => [['selector.json', 'owners', 'id']],
        'comparators' => [['selector.json', 'comparators', 'id']],
        'zones' => [['zones.json', 'zones', 'id']],
        'states' => [['card-states.json', 'states', 'id']],
        'predicates' => [['predicates.json', 'predicates', 'id']],
        'modifiers' => [['modifiers.json', 'modifiers', 'id']],
        'verbs' => [
            ['instructions.json', 'instructions', 'id'],
            ['instructions.json', 'keywordReferences', 'keyword'],
        ],
    ];

    public function testTheFileValidatesItsSchemaWhichUsesOnlyTheSubset(): void
    {
        $schema = self::json(self::SCHEMA);
        $file = self::json(self::FILE);

        self::assertSame([], JsonSchemaSubset::unsupportedKeywords($schema));
        self::assertSame([], JsonSchemaSubset::validate($file, $schema));
        self::assertSame($file['version'], $schema['properties']['version']['const']);
        self::assertSame(
            ['document' => 'OnePiece_Regles_completes_fr_FR.md', 'revision' => '1.2.1',
            'corpus' => 'Cards/cards.normalized.json', 'ledger' => 'resources/ast-coverage/one_piece.cards.json'],
            $file['source'],
        );

        $broken = $file;
        $broken['keys'][0]['note'] = 'x';
        self::assertNotSame([], JsonSchemaSubset::validate($broken, $schema), 'extra property');
        $broken = $file;
        $broken['keys'][0]['providers'][0]['by'] = 'guess';
        self::assertNotSame([], JsonSchemaSubset::validate($broken, $schema), 'unknown provider');
        $broken = $file;
        $broken['keys'][0]['demand']['witnesses']['rival'] = 'OP01-001';
        self::assertNotSame([], JsonSchemaSubset::validate($broken, $schema), 'unknown side');
        $broken = $file;
        $broken['keys'][0]['rule'] = '2-1-2';
        self::assertNotSame([], JsonSchemaSubset::validate($broken, $schema), 'a number written with dashes');
    }

    public function testEveryRuleCitedIsANumberOfTheRulebook(): void
    {
        $numbers = [];
        $contents = (string) file_get_contents(self::ROOT . self::RULEBOOK);
        foreach ((new OnePieceRulebookParser())->parse($contents)->rules as $rule) {
            $numbers[$rule->ruleIndex] = true;
        }
        $cited = self::citedRules(self::json(self::FILE));

        self::assertNotSame([], $cited);
        foreach ($cited as $where => $rule) {
            self::assertArrayHasKey($rule, $numbers, $where . ' cites ' . $rule);
        }
    }

    /** ADR 0610: the rulebook feeds through seven numbers, one label each; a rule provider names no card. */
    public function testTheRulesThatFeedAreTheDecidedSevenAndOneRuleHasOneLabel(): void
    {
        $labels = [];
        foreach (self::json(self::FILE)['keys'] as $key) {
            foreach ($key['providers'] as $provider) {
                $isRule = $provider['by'] === 'rule';
                self::assertSame($isRule, isset($provider['rule']), $key['id'] . ' rule provider');
                self::assertSame($isRule, isset($provider['label']), $key['id'] . ' rule label');
                self::assertSame(!$isRule, isset($provider['card']), $key['id'] . ' provider witness');
                if ($isRule) {
                    $labels[$provider['rule']][$provider['label']] = true;
                }
            }
        }
        $fed = array_keys($labels);
        sort($fed, \SORT_STRING);

        self::assertSame(self::RULE_FEEDS, $fed);
        foreach ($labels as $rule => $byLabel) {
            self::assertCount(1, $byLabel, $rule . ' has one label');
        }
    }

    public function testEveryIdentifierCitedIsAnEntryOfItsDictionary(): void
    {
        $file = self::json(self::FILE);
        $known = self::knownIdentifiers();
        foreach (self::citedNodes($file) as $where => $nodes) {
            foreach ($nodes as $kind => $ids) {
                foreach ($ids as $id) {
                    self::assertContains($id, $known[$kind], "{$where}: {$kind} {$id}");
                }
            }
        }
        foreach ($file['sides'] as $side) {
            self::assertSame([], array_diff($side['owners'], $known['owners']), $side['id']);
            self::assertSame([], array_diff($side['subjects'], $known['categories']), $side['id']);
        }
        $composition = $file['composition'];
        self::assertSame([], array_diff(
            [...$composition['refinements'], ...$composition['separate']],
            $known['filters'],
        ));
        self::assertSame([], array_diff($composition['categories'], $known['categories']));
    }

    /** ADR 0612: the precedence names the description keys, every one once, and a refinement is never separate. */
    public function testTheCompositionNamesTheDescriptionKeys(): void
    {
        $file = self::json(self::FILE);
        $composition = $file['composition'];
        $families = array_column($file['keys'], 'family', 'id');

        self::assertSame(array_values(array_unique($composition['precedence'])), $composition['precedence']);
        foreach ($composition['precedence'] as $id) {
            self::assertContains($families[$id] ?? null, ['characteristic', 'keyword'], $id);
        }
        self::assertSame([], array_values(array_intersect($composition['refinements'], $composition['separate'])));
        foreach ($file['keys'] as $key) {
            if ($key['family'] === 'characteristic') {
                self::assertContains($key['id'], $composition['precedence'], $key['id']);
            }
        }
    }

    public function testEveryWitnessIsACardTheLedgerReads(): void
    {
        $read = [];
        foreach (self::json('/resources/ast-coverage/one_piece.cards.json')['cards'] as $entry) {
            $read[$entry['number']] = \in_array($entry['state'], ['treated', 'no_text'], true);
        }
        $corpus = array_column(self::json(self::PLUGIN . '/Cards/cards.normalized.json')['cards'], 'number');
        foreach (self::witnesses(self::json(self::FILE)) as $where => $number) {
            self::assertContains($number, $corpus, $where);
            self::assertTrue($read[$number] ?? false, $where . ' ' . $number . ' is read');
        }
    }

    /** ADR 0615 and ADR 0616: the opponent family demands on the opponent only; the unsided side alone is marked. */
    public function testTheSidesFollowTheFamiliesAndOnlyTheUnsidedSideIsMarked(): void
    {
        $file = self::json(self::FILE);
        $marks = array_column($file['sides'], 'mark', 'id');
        self::assertSame(['own', 'unsided', 'self', 'opponent'], array_keys($marks));
        self::assertSame(['unsided'], array_keys(array_filter($marks)));

        $opponent = array_column($file['families'], 'opponent', 'id');
        self::assertSame(['opponent'], array_keys(array_filter($opponent)));
        foreach ($file['keys'] as $key) {
            $sides = array_keys($key['demand']['witnesses']);
            self::assertNotSame([], $sides, $key['id']);
            self::assertSame($opponent[$key['family']], $sides === ['opponent'], $key['id']);
            if (\in_array('self', $sides, true)) {
                self::assertContains('rule', array_column($key['providers'], 'by'), $key['id'] . ' (ADR 0614)');
            }
        }
    }

    /** ADR 0611, ADR 0613 and ADR 0619, entry by entry. */
    public function testTheDecidedProvidersAreThere(): void
    {
        $file = self::json(self::FILE);
        $by = [];
        $rules = [];
        $ids = [];
        foreach ($file['keys'] as $key) {
            self::assertArrayNotHasKey($key['id'], $ids, 'one entry per key');
            $ids[$key['id']] = true;
            $by[$key['id']] = array_column($key['providers'], 'by');
            $rules[$key['id']] = array_column($key['providers'], 'rule');
            if ($key['family'] === 'characteristic') {
                self::assertContains('characteristic', $by[$key['id']], $key['id']);
            }
        }
        self::assertSame(['leader'], $by['leader_condition']);
        self::assertSame(['text', 'rule'], $by['life_low']);
        self::assertSame(['4.6.2.1'], $rules['life_low']);
        self::assertContains('hand_discard', array_column($file['withoutKey'], 'id'));
        $families = array_column($file['families'], 'id');
        self::assertSame($families, array_values(array_unique(array_column($file['keys'], 'family'))));
    }

    public function testTheDecisionsExist(): void
    {
        $file = self::json(self::FILE);
        $decisions = [...$file['decisions'], ...array_merge(...array_column($file['families'], 'decisions')),
            ...array_merge(...array_column($file['keys'], 'decisions'))];
        foreach (array_unique($decisions) as $adr) {
            self::assertNotSame([], glob(self::ROOT . '/docs/adr/' . $adr . '-*.md') ?: [], 'ADR ' . $adr);
        }
    }

    /**
     * @param array<string, mixed> $file
     *
     * @return array<string, string> every rule number the file cites, by where it is cited
     */
    private static function citedRules(array $file): array
    {
        $cited = [];
        foreach ($file['keys'] as $key) {
            $entries = ['' => $key];
            foreach ($key['providers'] as $i => $provider) {
                $entries['.providers.' . $i] = $provider;
            }
            foreach ($entries as $suffix => $entry) {
                $rules = [...(isset($entry['rule']) ? [$entry['rule']] : []), ...($entry['related'] ?? [])];
                foreach ($rules as $i => $rule) {
                    $cited[$key['id'] . $suffix . '#' . $i] = $rule;
                }
            }
        }
        foreach ($file['withoutKey'] as $entry) {
            if ($entry['rule'] !== null) {
                $cited[$entry['id']] = $entry['rule'];
            }
        }

        return $cited;
    }

    /**
     * @param array<string, mixed> $file
     *
     * @return array<string, array<string, list<string>>> the node identifiers of every side, by where they are cited
     */
    private static function citedNodes(array $file): array
    {
        $cited = [];
        foreach ($file['keys'] as $key) {
            $cited[$key['id'] . '.demand'] = $key['demand']['nodes'];
            foreach ($key['providers'] as $i => $provider) {
                $cited[$key['id'] . '.providers.' . $i] = $provider['nodes'] ?? [];
            }
        }
        foreach ($file['withoutKey'] as $entry) {
            $cited[$entry['id']] = $entry['nodes'];
        }

        return $cited;
    }

    /**
     * @param array<string, mixed> $file
     *
     * @return array<string, string> every witness number, by where it is cited
     */
    private static function witnesses(array $file): array
    {
        $witnesses = [];
        foreach ($file['keys'] as $key) {
            foreach ($key['demand']['witnesses'] as $side => $number) {
                $witnesses[$key['id'] . '.demand.' . $side] = $number;
            }
            foreach ($key['providers'] as $i => $provider) {
                if (isset($provider['card'])) {
                    $witnesses[$key['id'] . '.providers.' . $i] = $provider['card'];
                }
            }
        }
        foreach ($file['withoutKey'] as $entry) {
            $witnesses[$entry['id']] = $entry['card'];
        }

        return $witnesses;
    }

    /** @return array<string, list<string>> */
    private static function knownIdentifiers(): array
    {
        $known = [];
        foreach (self::NODE_SOURCES as $kind => $sources) {
            $known[$kind] = [];
            foreach ($sources as [$file, $list, $field]) {
                $entries = self::json(self::DICTIONARIES . $file)[$list];
                $known[$kind] = [...$known[$kind], ...array_column($entries, $field)];
            }
        }

        return $known;
    }

    /** @return array<string, mixed> */
    private static function json(string $file): array
    {
        $decoded = json_decode((string) file_get_contents(self::ROOT . $file), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }
}
