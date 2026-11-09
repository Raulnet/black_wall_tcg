<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\Playbook;

use App\Plugin\Riftbound\Ast\Index\ChainLink;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckArchetype;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckModifier;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlan;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\CostDimension;
use PHPUnit\Framework\TestCase;

/**
 * **Le schéma du Playbook documente la v1, et la v2 que les 34 fichiers portent** (tasks E2/1.11, E2/4.2).
 *
 * `Playbook.schema.json` est un `oneOf` sur `formatVersion`. Sa branche 1 décrit la forme que
 * `DeckPlaybookLoader` relit SANS la changer : ce test parcourt la copie figée d'une v1
 * (`fixture_v1_frozen`, Ornn au commit de la 2.6) et vérifie que chaque clef qu'elle porte est une clef de la
 * branche 1 — la forme du test schéma ↔ lecteur de E1 2.12 (`ScenarioReaderTest`). Sa branche 2 déclare les sept
 * données du deck de la guideline §5.2, écrites en aveux en E2 (⚖️ E2-7) : les 34 fichiers suivis la portent
 * depuis la 4.2, et le même parcours les tient contre elle. Aucun validateur JSON Schema ne tourne dans le code
 * (`NoopJsonSchemaValidator`) : ce test tient les vocabulaires recopiés d'un enum PHP, il ne valide aucune
 * instance (le lecteur de la v2 est la task 2.6).
 */
final class PlaybookSchemaContractTest extends TestCase
{
    private const SCHEMA = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Schema/Playbook.schema.json';
    private const PLAY_SCHEMA = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Schema/Play.schema.json';
    private const DECKS = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Decks';
    private const V2_FIXTURE = __DIR__ . '/../../Fixtures/Playbooks/fixture_v2.playbook.json';

    /** Les sept données du deck de la guideline §5.2, dans l'ordre de sa table. */
    private const DECK_VALUES = [
        'importanceClasses', // 04-2-1 §8
        'costPriority',      // 08-6-2 §8
        'rigidity',          // note snapshot §9 bis
        'theta',             // 07-5-1 §8
        'epsilon',           // 06-4-3 §10
        'riskAttitude',      // 07-5-4 §8
        'planPrior',         // §3.3
    ];

    private const V1_FROZEN = __DIR__ . '/../../Fixtures/Playbooks/fixture_v1_frozen.playbook.json';

    /**
     * Les chemins de la branche 1 que la v1 figée ne porte pas, deux formes que le lecteur accepte et que le dériveur
     * n'écrivait jamais : un `DeckPlan` nommé (les 34 portaient l'aveu `underived`), et la forme de groupes du KPI 6
     * (`PlaybookEntry::$combos` ; le dériveur ne dérive qu'une chaîne).
     */
    private const V1_PATHS_NO_FILE_CARRIES = [
        'archetype[]',
        'entries[].combos[]',
        'entries[].combos[].name',
        'entries[].combos[].groups',
        'entries[].combos[].groups[]',
        'entries[].combos[].groups[].cards',
        'entries[].combos[].groups[].cards[]',
        'entries[].combos[].groups[].guaranteed',
    ];

    /**
     * Les chemins de la branche 2 qu'aucun des 34 ne porte (task E2/4.2) : les deux formes de la v1 ci-dessus, une
     * référence de Play (aucune en E2) et la forme mesurée de chaque donnée du deck — toutes des aveux `null` en E2
     * (⚖️ E2-7). Le jour où le dériveur en écrit une, ce test rougit et la liste se relit.
     */
    private const V2_PATHS_NO_FILE_CARRIES = [
        'archetype[]',
        'deckValues.costPriority[]',
        'deckValues.epsilon.boundary',
        'deckValues.importanceClasses[]',
        'deckValues.importanceClasses[].classes',
        'deckValues.importanceClasses[].classes[]',
        'deckValues.importanceClasses[].classes[][]',
        'deckValues.importanceClasses[].objective',
        'deckValues.planPrior[]',
        'deckValues.planPrior[].play',
        'deckValues.planPrior[].viability',
        'deckValues.riskAttitude.firstEntrant',
        'deckValues.riskAttitude.threat',
        'deckValues.theta.boundary',
        'entries[].combos[]',
        'entries[].combos[].groups',
        'entries[].combos[].groups[]',
        'entries[].combos[].groups[].cards',
        'entries[].combos[].groups[].cards[]',
        'entries[].combos[].groups[].guaranteed',
        'entries[].combos[].name',
        'plays[]',
        'plays[].id',
        'plays[].role',
        'plays[].version',
    ];

    public function testTheSchemaDecodesAsTwoFormatVersions(): void
    {
        $schema = self::schema();

        self::assertSame('https://json-schema.org/draft/2020-12/schema', $schema['$schema']);
        self::assertSame('object', $schema['type']);
        self::assertSame(['#/$defs/PlaybookV1', '#/$defs/PlaybookV2'], array_column($schema['oneOf'], '$ref'));
        self::assertSame(1, self::branch(1)['properties']['formatVersion']['const']);
        self::assertSame(2, self::branch(2)['properties']['formatVersion']['const']);
    }

    public function testEveryObjectIsClosedAndEveryPropertyIsDescribed(): void
    {
        $objects = 0;
        foreach (self::subschemas(self::schema(), '#') as $path => $node) {
            // La racine n'est qu'un aiguillage sur `formatVersion` : ce sont ses deux branches qui sont fermées.
            if ($path === '#' || (($node['type'] ?? null) !== 'object' && !isset($node['properties']))) {
                continue;
            }
            ++$objects;
            self::assertFalse($node['additionalProperties'] ?? null, "{$path} n'est pas fermé.");
            foreach ($node['properties'] ?? [] as $name => $property) {
                self::assertIsArray($property);
                self::assertNotEmpty($property['description'] ?? '', "{$path}.{$name} n'a pas de description.");
            }
        }

        self::assertGreaterThan(20, $objects, 'Le parcours ne trouve presque aucun objet : le schéma a changé de forme.');
    }

    public function testTheFrozenV1CarriesOnlyTheKeysOfTheFirstBranch(): void
    {
        self::assertCarriesOnly([self::V1_FROZEN], 1, self::V1_PATHS_NO_FILE_CARRIES);
    }

    public function testTheThirtyFourFilesCarryOnlyTheKeysOfTheSecondBranch(): void
    {
        $files = glob(self::DECKS . '/*.playbook.json') ?: [];
        self::assertCount(34, $files, 'Le corpus de Playbooks a changé : la v2 se documente sur ce qu\'il porte.');

        self::assertCarriesOnly($files, 2, self::V2_PATHS_NO_FILE_CARRIES);
    }

    /**
     * @param list<string> $files
     * @param list<string> $notCarried les chemins déclarés qu'aucun de ces fichiers ne porte
     */
    private static function assertCarriesOnly(array $files, int $version, array $notCarried): void
    {
        $defs = self::schema()['$defs'];
        $carried = [];
        foreach ($files as $file) {
            $data = json_decode((string) file_get_contents($file), false, 512, \JSON_THROW_ON_ERROR);
            self::assertSame($version, $data->formatVersion, basename($file));
            self::walkDocument($data, self::branch($version), '', $defs, $carried);
        }
        $carried = array_values(array_unique($carried));
        sort($carried);

        $declared = [];
        self::walkSchema(self::branch($version), '', $defs, $declared);
        $declared = array_values(array_unique($declared));
        sort($declared);

        self::assertSame([], array_values(array_diff($carried, $declared)), "Un fichier porte une clef que la v{$version} ne déclare pas.");
        self::assertEqualsCanonicalizing(
            $notCarried,
            array_values(array_diff($declared, $carried)),
            "La v{$version} déclare une clef qu'aucun fichier ne porte, hors des formes nommées.",
        );
    }

    /**
     * **La fixture v2 du chargeur ne porte que des clefs de la branche 2** (task E2/2.6) — la même lecture clef à clef
     * que les 34 contre la branche 1. Aucun validateur ne tourne dans le code : la validité complète de la fixture
     * contre le schéma est vérifiée hors du code (Draft 2020-12, voir la fiche 2.6), ce test en tient la forme.
     */
    public function testTheV2FixtureOfTheLoaderCarriesOnlyTheKeysOfTheSecondBranch(): void
    {
        $data = json_decode((string) file_get_contents(self::V2_FIXTURE), false, 512, \JSON_THROW_ON_ERROR);
        self::assertSame(2, $data->formatVersion);

        $defs = self::schema()['$defs'];
        $carried = [];
        self::walkDocument($data, self::branch(2), '', $defs, $carried);
        $declared = [];
        self::walkSchema(self::branch(2), '', $defs, $declared);

        self::assertSame([], array_values(array_diff(array_unique($carried), $declared)));
        self::assertEqualsCanonicalizing(self::branch(2)['required'], array_keys(get_object_vars($data)));
        self::assertSame(self::DECK_VALUES, array_keys(get_object_vars($data->deckValues)));
    }

    public function testTheArchetypeIsWhatDeckPlanKnowsHowToWrite(): void
    {
        $archetype = self::schema()['$defs']['Archetype']['oneOf'];

        self::assertSame(DeckPlan::UNDERIVED, $archetype[0]['const']);
        self::assertSame(2, $archetype[1]['maxItems'], 'DeckPlan nomme un archétype, ou deux pour un midrange.');
        self::assertEqualsCanonicalizing(
            array_map(static fn (DeckArchetype $case): string => $case->value, DeckArchetype::cases()),
            $archetype[1]['items']['enum'],
        );
        self::assertSame(
            [],
            array_values(array_intersect(
                array_map(static fn (DeckModifier $case): string => $case->value, DeckModifier::cases()),
                $archetype[1]['items']['enum'],
            )),
            'DeckModifier est un autre axe : aucun de ses cas n\'est un archétype.',
        );
        self::assertSame('#/$defs/Archetype', self::branch(1)['properties']['archetype']['$ref']);
        self::assertSame('#/$defs/Archetype', self::branch(2)['properties']['archetype']['$ref']);
    }

    public function testTheDeckValuesAreTheSevenOfTheGuideline(): void
    {
        $schema = self::schema();
        $deckValues = $schema['$defs']['DeckValues'];

        self::assertSame(self::DECK_VALUES, array_keys($deckValues['properties']));
        self::assertSame(self::DECK_VALUES, $deckValues['required']);
        foreach (self::DECK_VALUES as $key) {
            self::assertSame(['type' => 'null'], $deckValues['properties'][$key]['oneOf'][0], "{$key} n'admet pas null.");
            self::assertArrayNotHasKey('default', $deckValues['properties'][$key], "{$key} a une valeur par défaut.");
            self::assertContains(['$ref' => "#/\$defs/AveuOfDeckValue/{$key}"], self::branch(2)['allOf']);
            self::assertArrayHasKey($key, $schema['$defs']['AveuOfDeckValue']);
        }
    }

    public function testTheSecondBranchRequiresAProvenancePerDeckValueAndForThePlays(): void
    {
        $values = self::schema()['$defs']['DerivedFromV2']['properties']['values'];
        $expected = [...self::DECK_VALUES, 'plays', 'archetype'];

        self::assertEqualsCanonicalizing($expected, $values['required']);
        foreach ($expected as $key) {
            self::assertSame('#/$defs/Provenance', $values['properties'][$key]['$ref']);
        }
        self::assertSame(['measure', 'derivation'], array_keys(self::schema()['$defs']['Provenance']['properties']));
    }

    public function testTheSecondBranchEntryIsTheFirstWithoutAgainst(): void
    {
        $defs = self::schema()['$defs'];
        $v1 = array_keys($defs['EntryV1']['properties']);

        self::assertContains('against', $v1);
        self::assertSame(array_values(array_diff($v1, ['against'])), array_keys($defs['EntryV2']['properties']));
        self::assertSame(array_values(array_diff($v1, ['against'])), $defs['EntryV2']['required']);
    }

    public function testAPlayReferenceIsAnIdOfThePlaySchemaAPinnedVersionAndARole(): void
    {
        $defs = self::schema()['$defs'];
        $play = json_decode((string) file_get_contents(self::PLAY_SCHEMA), true, 512, \JSON_THROW_ON_ERROR);
        $reference = $defs['PlayReference']['properties'];

        self::assertSame(['id', 'version', 'role'], array_keys($reference));
        self::assertSame('#/$defs/Slug', $reference['id']['$ref']);
        self::assertSame($play['$defs']['Slug']['pattern'], $defs['Slug']['pattern']);
        self::assertSame(1, $reference['version']['minimum']);
        self::assertSame(['main', 'variant', 'defense', 'fallback', 'unspecified'], $reference['role']['enum']);
    }

    public function testTheCopiedVocabulariesAreTheirEnums(): void
    {
        $defs = self::schema()['$defs'];

        self::assertEqualsCanonicalizing(
            array_map(static fn (CostDimension $case): string => $case->value, CostDimension::cases()),
            $defs['DeckValues']['properties']['costPriority']['oneOf'][1]['items']['enum'],
        );
        self::assertEqualsCanonicalizing(ChainLink::LEVELS, $defs['ChainLinkMeasure']['properties']['level']['enum']);
        self::assertSame(
            [],
            array_values(array_diff(
                $defs['ChainProvenance']['properties']['nature']['enum'],
                array_keys(InteractionIndex::NATURES),
            )),
        );
    }

    /** @return array<string, mixed> */
    private static function schema(): array
    {
        $schema = json_decode((string) file_get_contents(self::SCHEMA), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($schema);

        return $schema;
    }

    /** @return array<string, mixed> */
    private static function branch(int $formatVersion): array
    {
        return self::schema()['$defs']['PlaybookV' . $formatVersion];
    }

    /**
     * Les sous-schémas qui décrivent une valeur, et non les conditions d'un `allOf`, qui restreignent un objet déjà
     * fermé (la forme de `PlaySchemaContractTest`).
     *
     * @param array<mixed> $node
     *
     * @return iterable<string, array<mixed>>
     */
    private static function subschemas(array $node, string $path): iterable
    {
        yield $path => $node;
        foreach (['properties', '$defs', 'patternProperties'] as $map) {
            foreach ($node[$map] ?? [] as $name => $child) {
                if (\is_array($child) && $name !== 'AveuOfDeckValue') {
                    yield from self::subschemas($child, "{$path}.{$name}");
                }
            }
        }
        if (\is_array($node['items'] ?? null)) {
            yield from self::subschemas($node['items'], "{$path}[]");
        }
        foreach ($node['oneOf'] ?? [] as $index => $branch) {
            if (\is_array($branch)) {
                yield from self::subschemas($branch, "{$path}|{$index}");
            }
        }
    }

    /**
     * Chaque chemin qu'un schéma déclare : une propriété par son nom, une `patternProperties` par `{motif}`, un
     * élément par `[]`, les branches d'un `oneOf` réunies.
     *
     * @param array<string, mixed> $node
     * @param array<string, mixed> $defs
     * @param array<int, string>   $paths
     */
    private static function walkSchema(array $node, string $path, array $defs, array &$paths): void
    {
        $node = self::resolve($node, $defs);
        foreach ($node['oneOf'] ?? [] as $branch) {
            self::walkSchema($branch, $path, $defs, $paths);
        }
        foreach ($node['properties'] ?? [] as $key => $property) {
            $child = self::join($path, (string) $key);
            $paths[] = $child;
            self::walkSchema($property, $child, $defs, $paths);
        }
        foreach ($node['patternProperties'] ?? [] as $pattern => $property) {
            $child = self::join($path, '{' . $pattern . '}');
            $paths[] = $child;
            self::walkSchema($property, $child, $defs, $paths);
        }
        if (isset($node['items'])) {
            $paths[] = $path . '[]';
            self::walkSchema($node['items'], $path . '[]', $defs, $paths);
        }
    }

    /**
     * Chaque chemin qu'un document porte, nommé comme le schéma le nomme : une clef que seul un motif admet
     * (`entries[0].name` dans `derivedFrom.values`) devient `{motif}`, une clef que rien n'admet garde son nom et
     * rougira contre les chemins déclarés.
     *
     * @param array<string, mixed> $node
     * @param array<string, mixed> $defs
     * @param array<int, string>   $paths
     */
    private static function walkDocument(mixed $value, array $node, string $path, array $defs, array &$paths): void
    {
        $node = self::flatten($node, $defs);
        if (\is_array($value)) {
            foreach ($value as $item) {
                $paths[] = $path . '[]';
                self::walkDocument($item, $node['items'] ?? [], $path . '[]', $defs, $paths);
            }

            return;
        }
        if (!$value instanceof \stdClass) {
            return;
        }
        foreach (get_object_vars($value) as $key => $child) {
            [$segment, $schema] = self::segment((string) $key, $node);
            $childPath = self::join($path, $segment);
            $paths[] = $childPath;
            self::walkDocument($child, $schema, $childPath, $defs, $paths);
        }
    }

    /**
     * @param array<string, mixed> $node
     *
     * @return array{string, array<string, mixed>}
     */
    private static function segment(string $key, array $node): array
    {
        if (isset($node['properties'][$key])) {
            return [$key, $node['properties'][$key]];
        }
        foreach ($node['patternProperties'] ?? [] as $pattern => $schema) {
            if (preg_match('/' . $pattern . '/', $key) === 1) {
                return ['{' . $pattern . '}', $schema];
            }
        }

        return [$key, []];
    }

    /**
     * Un nœud résolu et ses branches `oneOf` réunies : ce qu'un document peut porter à cet endroit.
     *
     * @param array<string, mixed> $node
     * @param array<string, mixed> $defs
     *
     * @return array<string, mixed>
     */
    private static function flatten(array $node, array $defs): array
    {
        $node = self::resolve($node, $defs);
        foreach ($node['oneOf'] ?? [] as $branch) {
            $branch = self::flatten($branch, $defs);
            $node['properties'] = ($node['properties'] ?? []) + ($branch['properties'] ?? []);
            $node['patternProperties'] = ($node['patternProperties'] ?? []) + ($branch['patternProperties'] ?? []);
            $node['items'] ??= $branch['items'] ?? null;
        }

        return $node;
    }

    /**
     * @param array<string, mixed> $node
     * @param array<string, mixed> $defs
     *
     * @return array<string, mixed>
     */
    private static function resolve(array $node, array $defs): array
    {
        if (isset($node['$ref'])) {
            $node = $defs[substr($node['$ref'], \strlen('#/$defs/'))] + $node;
            unset($node['$ref']);
        }

        return $node;
    }

    private static function join(string $path, string $segment): string
    {
        return $path === '' ? $segment : $path . '.' . $segment;
    }
}
