<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Scenario;

use App\Plugin\Riftbound\Exception\InvalidScenario;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Scenario\ScenarioConfidence;
use App\Plugin\Riftbound\Scenario\ScenarioPositionKind;
use App\Plugin\Riftbound\Scenario\ScenarioReader;
use App\Plugin\Riftbound\Scenario\ScenarioSourceKind;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Task 2.12 — ce que l'objet de la 1.11 ne peut pas voir : la forme JSON, les clefs inconnues, les types, la
 * `formatVersion`, le nom du fichier. Les invariants de l'objet sont tenus par `ScenarioTest` et ne sont pas
 * re-testés ici.
 *
 * Et le test qui tient le SCHÉMA et le LECTEUR d'accord (`ScenarioReader` `#forme-declaree`) : deux ensembles de
 * chemins de forme, égaux.
 */
final class ScenarioReaderTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/fixtures';
    private const SCHEMA = __DIR__ . '/../../../../src/Plugin/Riftbound/Resources/Schema/Scenario.schema.json';

    /** La fixture v2 `from_state` (task E3/1.18), qui porte les clefs de la v2. */
    private const V2_FIXTURE = __DIR__ . '/../Fixtures/Scenarios/lux-garen-frozen-after-mulligans.json';

    public function testAFileFromTheStartIsReadIntoTheValueObject(): void
    {
        $scenario = (new ScenarioReader())->read(self::FIXTURES . '/valid/from-start.json');

        self::assertSame('from-start', $scenario->slug);
        self::assertSame(ScenarioSourceKind::Sheet, $scenario->source->kind);
        self::assertSame('tests/Plugin/Riftbound/Scenario/fixtures', $scenario->source->locator);
        self::assertSame(ScenarioPositionKind::FromStart, $scenario->position->kind);
        self::assertSame(['Lux Proving Grounds', 'Garen Proving Grounds'], $scenario->position->decks());
        self::assertSame(['OGN-001', 'OGN-002'], $scenario->position->orders()['shuffle:main_deck:0']);
        self::assertSame(['turn_order' => 1, 'battlefield_selection:0' => 2], $scenario->position->picks());
        self::assertSame(0, $scenario->seatUnderTest->index);
        self::assertSame('deck_plan', $scenario->seatUnderTest->behaviour);
        self::assertTrue($scenario->seatUnderTest->boxes->has(InformationBox::OwnHand));
        self::assertCount(8, $scenario->opponentAnswers);
        self::assertSame(['keep'], $scenario->opponentAnswers['mulligan']);
        self::assertSame(['hold', 'commit'], $scenario->lineNames());
        self::assertSame(['play:0', 'pass'], $scenario->expectedLine()->actions);
        self::assertSame("l'adversaire tient une réaction", $scenario->expectedLine()->punitive->condition);
        self::assertSame(ScenarioConfidence::Medium, $scenario->verdict->confidence);
        self::assertSame('2026-11-07', $scenario->revisions[0]->iso());
    }

    public function testAFileFromASnapshotIsReadIntoTheValueObject(): void
    {
        $scenario = (new ScenarioReader())->read(self::FIXTURES . '/valid/from-snapshot.json');

        self::assertSame(ScenarioPositionKind::FromSnapshot, $scenario->position->kind);
        self::assertSame(12, $scenario->position->session());
        self::assertSame(0, $scenario->position->rank());
        self::assertNull($scenario->source->locator);
        self::assertSame([], $scenario->opponentAnswers);
        self::assertCount(2, $scenario->revisions);
    }

    public function testADirectoryIsReadInFileNameOrder(): void
    {
        $slugs = array_map(
            static fn ($scenario): string => $scenario->slug,
            (new ScenarioReader())->readAll(self::FIXTURES . '/valid'),
        );

        self::assertSame(['from-snapshot', 'from-start'], $slugs);
    }

    public function testAMissingDirectoryIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new ScenarioReader())->readAll(self::FIXTURES . '/absent');
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function refusedFiles(): iterable
    {
        yield 'JSON cassé' => ['broken-json', '$', InvalidScenario::INVALID_JSON];
        yield 'formatVersion 3' => ['format-version-3', 'formatVersion', InvalidScenario::FORMAT_VERSION];
        yield 'formatVersion absente' => ['no-format-version', 'formatVersion', InvalidScenario::FORMAT_VERSION];
        yield 'clef inconnue à la racine' => ['unknown-root-key', 'comment', InvalidScenario::UNKNOWN_KEY];
        yield 'clef inconnue imbriquée' => ['unknown-nested-key', 'lines[1].foo', InvalidScenario::UNKNOWN_KEY];
        yield 'type faux' => ['wrong-type', 'position.from_snapshot.session', InvalidScenario::TYPE];
        yield 'slug autre que le fichier' => ['slug-mismatch', 'slug', InvalidScenario::SLUG_MISMATCH];
    }

    #[DataProvider('refusedFiles')]
    public function testARefusedFileNamesItsPathAndItsFile(string $name, string $path, string $refusal): void
    {
        $file = self::FIXTURES . '/refused/' . $name . '.json';
        try {
            (new ScenarioReader())->read($file);
            self::fail('The file should have been refused.');
        } catch (InvalidScenario $refused) {
            self::assertSame($path, $refused->path);
            self::assertSame($refusal, $refused->refusal);
            self::assertSame($file, $refused->scenarioFile);
            self::assertStringContainsString($file, $refused->getMessage());
        }
    }

    public function testARefusalOfTheValueObjectCarriesTheFile(): void
    {
        $file = $this->tempScenario(static function (array $data): array {
            $data['verdict']['expected_line'] = 'bluff';

            return $data;
        });
        try {
            (new ScenarioReader())->read($file);
            self::fail('The file should have been refused.');
        } catch (InvalidScenario $refused) {
            self::assertSame(InvalidScenario::UNKNOWN_EXPECTED_LINE, $refused->refusal);
            self::assertSame($file, $refused->scenarioFile);
        } finally {
            @unlink($file);
            @rmdir(dirname($file));
        }
    }

    /**
     * @return iterable<string, array{\Closure, string, string}>
     */
    public static function refusedShapes(): iterable
    {
        yield 'une liste à la place d\'un objet' => [
            static fn (array $d): array => ['source' => []] + $d,
            'source',
            InvalidScenario::TYPE,
        ];
        yield 'un objet à la place d\'une liste' => [
            static fn (array $d): array => ['lines' => ['a' => $d['lines'][0]]] + $d,
            'lines',
            InvalidScenario::TYPE,
        ];
        yield 'une clef requise absente' => [
            static function (array $d): array {
                unset($d['verdict']['confidence']);

                return $d;
            },
            'verdict.confidence',
            InvalidScenario::MISSING_KEY,
        ];
        yield 'une valeur hors de la liste fermée' => [
            static function (array $d): array {
                $d['source']['kind'] = 'podcast';

                return $d;
            },
            'source.kind',
            InvalidScenario::UNKNOWN_VALUE,
        ];
        yield 'les deux formes de position' => [
            static function (array $d): array {
                $d['position']['from_start'] = ['decks' => ['a', 'b'], 'orders' => [], 'picks' => []];

                return $d;
            },
            'position',
            InvalidScenario::TYPE,
        ];
        yield 'un entier en texte dans une famille' => [
            static function (array $d): array {
                $start = ['decks' => ['a', 'b'], 'orders' => new \stdClass(), 'picks' => ['turn_order' => '1']];
                $d['position'] = ['from_start' => $start];

                return $d;
            },
            'position.from_start.picks.turn_order',
            InvalidScenario::TYPE,
        ];
        yield 'une clef inconnue dans une issue' => [
            static function (array $d): array {
                $d['lines'][0]['punitive']['score'] = 3;

                return $d;
            },
            'lines[0].punitive.score',
            InvalidScenario::UNKNOWN_KEY,
        ];
        yield 'une racine qui n\'est pas un objet' => [
            static fn (array $d): array => [$d],
            '$',
            InvalidScenario::TYPE,
        ];
    }

    /**
     * @param \Closure $mutate une transformation du document décodé en tableaux
     */
    #[DataProvider('refusedShapes')]
    public function testAShapeTheObjectCannotSeeIsRefused(\Closure $mutate, string $path, string $refusal): void
    {
        $file = $this->tempScenario($mutate);
        try {
            (new ScenarioReader())->read($file);
            self::fail('The file should have been refused.');
        } catch (InvalidScenario $refused) {
            self::assertSame($path, $refused->path);
            self::assertSame($refusal, $refused->refusal);
        } finally {
            @unlink($file);
            @rmdir(dirname($file));
        }
    }

    /**
     * Le garde de la task 2.12 : chaque propriété déclarée par le schéma est lue par le lecteur, chaque clef que
     * le lecteur accepte est déclarée par le schéma.
     */
    public function testTheSchemaAndTheReaderDeclareTheSameKeys(): void
    {
        $schema = json_decode((string) file_get_contents(self::SCHEMA), true, 512, JSON_THROW_ON_ERROR);
        $paths = [];
        self::walkSchema($schema, '', $schema['$defs'], $paths);
        sort($paths);

        self::assertSame(ScenarioReader::acceptedPaths(), array_values(array_unique($paths)));
    }

    /**
     * Les deux fixtures valides et la fixture v2 (task E3/1.18) portent ensemble CHAQUE clef acceptée : lues sans
     * `LogicException`, elles prouvent qu'aucune clef déclarée n'est acceptée sans être lue (`ScenarioJsonNode`
     * `#lu-ou-refuse`). L'état gelé est une charge opaque (`ScenarioReader::OPAQUE`), dont les clefs ne sont pas
     * celles du format.
     */
    public function testTheValidFixturesCarryEveryAcceptedKey(): void
    {
        $paths = [];
        $files = [
            self::FIXTURES . '/valid/from-start.json',
            self::FIXTURES . '/valid/from-snapshot.json',
            self::V2_FIXTURE,
        ];
        foreach ($files as $file) {
            (new ScenarioReader())->read($file);
            $data = json_decode((string) file_get_contents($file), false);
            self::walkDocument($data, '', $paths);
        }
        sort($paths);

        self::assertSame(ScenarioReader::acceptedPaths(), array_values(array_unique($paths)));
    }

    /**
     * @param array<string, mixed> $node
     * @param array<string, mixed> $defs
     * @param array<int, string>   $paths
     */
    private static function walkSchema(array $node, string $path, array $defs, array &$paths): void
    {
        if (isset($node['$ref'])) {
            $node = $defs[substr($node['$ref'], strlen('#/$defs/'))] + $node;
        }
        foreach ($node['oneOf'] ?? [] as $branch) {
            self::walkSchema($branch, $path, $defs, $paths);
        }
        foreach ($node['properties'] ?? [] as $key => $property) {
            $child = $path === '' ? (string) $key : $path . '.' . $key;
            $paths[] = $child;
            self::walkSchema($property, $child, $defs, $paths);
        }
        foreach ($node['patternProperties'] ?? [] as $property) {
            $paths[] = $path . '.*';
            self::walkSchema($property, $path . '.*', $defs, $paths);
        }
        if (isset($node['items'])) {
            self::walkSchema($node['items'], $path . '[]', $defs, $paths);
        }
    }

    /** @param array<int, string> $paths */
    private static function walkDocument(mixed $value, string $path, array &$paths): void
    {
        if (is_array($value)) {
            foreach ($value as $item) {
                self::walkDocument($item, $path . '[]', $paths);
            }

            return;
        }
        if (!$value instanceof \stdClass) {
            return;
        }
        if (in_array($path, ScenarioReader::OPAQUE, true)) {
            return;
        }
        $family = in_array($path, ScenarioReader::FAMILIES, true);
        foreach (get_object_vars($value) as $key => $child) {
            $childPath = $family ? $path . '.*' : ($path === '' ? (string) $key : $path . '.' . $key);
            $paths[] = $childPath;
            self::walkDocument($child, $childPath, $paths);
        }
    }

    /**
     * Une copie de la fixture `from-snapshot` transformée, écrite sous le nom de son slug.
     *
     * @param \Closure $mutate une transformation du document décodé en tableaux
     */
    private function tempScenario(\Closure $mutate): string
    {
        $data = json_decode((string) file_get_contents(self::FIXTURES . '/valid/from-snapshot.json'), true);
        $dir = sys_get_temp_dir() . '/scenario-reader-' . bin2hex(random_bytes(4));
        mkdir($dir);
        $file = $dir . '/from-snapshot.json';
        $mutated = $mutate($data);
        if (isset($mutated['opponent_answers']) && $mutated['opponent_answers'] === []) {
            $mutated['opponent_answers'] = new \stdClass(); // `{}` décodé en tableau se réécrirait `[]`
        }
        file_put_contents($file, json_encode($mutated, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));

        return $file;
    }
}
