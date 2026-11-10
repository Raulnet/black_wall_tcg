<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Playbook\Index;

use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationVersion;
use App\Plugin\Riftbound\Exception\InvalidDeckIndex;
use App\Plugin\Riftbound\Exception\InvalidPlay;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndex;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndexReader;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\RefusalReason;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\CostDimension;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayStatus;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionVariable;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayRole;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **`DeckIndexReader` lit un index de deck, refuse ce qui contredit le schéma, et refuse un index périmé**
 * (task E2/2.9).
 *
 * Les fixtures de `tests/Plugin/Riftbound/Fixtures/DeckIndexes/` portent un index valide complet (`valid/`, chaque clef
 * du schéma présente, sa classification calculée par `ClassificationVersion::fromSection()` sur {@see self::SECTION})
 * et un refus par fichier (`refused/`), chacun nommé par le slug qu'il déclare — sauf `deck-mismatch`.
 */
final class DeckIndexReaderTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../../../../Fixtures/DeckIndexes';
    private const VALID = self::FIXTURES . '/valid/test-deck.index.json';
    private const SCHEMA = __DIR__
        . '/../../../../../../../src/Plugin/Riftbound/Resources/Schema/DeckIndex.schema.json';
    private const PLAYBOOK = 'sha256:abababababababababababababababababababababababababababababababab';

    /** La section de classification de test dont la version est celle de l'index valide. */
    private const SECTION = [
        'ogn-001-298' => ['families' => ['draw'], 'cadence' => 'once'],
        'ogn-002-298' => ['families' => ['damage'], 'cadence' => 'repeatable'],
    ];

    public function testTheValidIndexIsReadAndAnswers(): void
    {
        $index = (new DeckIndexReader())->read(self::VALID);

        self::assertSame('test-deck', $index->deck);
        self::assertSame(self::PLAYBOOK, $index->version->playbook);
        self::assertTrue($index->version->classification->equals(self::classification()));
        self::assertSame(['ogn-001-298', 'ogn-002-298', 'ogn-003-298'], array_keys($index->cards));

        $usages = $index->usagesOf('ogn-001-298');
        self::assertCount(2, $usages);
        self::assertSame('early-pressure', $usages[0]->play->id);
        self::assertSame(1, $usages[0]->play->version);
        self::assertSame(PlayRole::Unspecified, $usages[0]->play->role);
        self::assertSame('develop', $usages[0]->step);
        self::assertSame(PreconditionVariable::TurnNumber, $usages[0]->preconditions[0]->variable);
        self::assertSame(InformationBox::PublicInformation, $usages[0]->preconditions[0]->box);
        self::assertSame(2, $usages[0]->reservation->of(CostDimension::Energy));
        self::assertSame(3, $usages[1]->reservation->of(CostDimension::Might));
        self::assertSame([], $index->usagesOf('ogn-002-298'));
        self::assertSame([], $index->usagesOf('ogn-999-298'));

        self::assertSame(['ogn-001-298'], $index->servesStep('early-pressure', 'develop'));
        self::assertSame(['ogn-001-298'], $index->servesStep('score-lead-hold-retake', 'hold'));
        self::assertSame([], $index->servesStep('early-pressure', 'hold'));

        self::assertCount(2, $index->refused);
        self::assertSame(RefusalReason::HiddenAtLevel, $index->refused[0]->reason);
        self::assertSame(PreconditionVariable::OpponentHandSize, $index->refused[0]->variable);
        self::assertSame(InformationBox::OpponentDecklist, $index->refused[0]->box);
        self::assertSame(RefusalReason::CardUnclassified, $index->refused[1]->reason);
        self::assertNull($index->refused[1]->variable);
        self::assertSame(['ogn-003-298'], $index->unclassified);

        self::assertCount(2, $index->unservable);
        self::assertSame('candidate-play', $index->unservable[0]->reference->id);
        self::assertSame(PlayRole::Variant, $index->unservable[0]->reference->role);
        self::assertSame(PlayStatus::Candidate, $index->unservable[0]->status);
        self::assertSame(2, $index->unservable[1]->reference->version);
        self::assertNull($index->unservable[1]->status);
    }

    public function testAFreshIndexIsRead(): void
    {
        $index = (new DeckIndexReader())->readFresh(self::VALID, self::PLAYBOOK, self::classification());

        self::assertSame('test-deck', $index->deck);
        self::assertSame(self::PLAYBOOK, $index->version->playbook);
    }

    public function testAnIndexStaleOnItsPlaybookIsRefusedWithBothVersions(): void
    {
        $expected = 'sha256:' . str_repeat('cd', 32);
        $refused = $this->stale($expected, self::classification());

        self::assertSame(InvalidDeckIndex::STALE_PLAYBOOK, $refused->refusal);
        self::assertSame('versions.playbook', $refused->path);
        self::assertStringContainsString('playbook "' . self::PLAYBOOK . '"', $refused->getMessage());
        self::assertStringContainsString('"' . $expected . '"', $refused->getMessage());
    }

    public function testAnIndexStaleOnItsClassificationIsRefusedWithBothVersions(): void
    {
        $expected = ClassificationVersion::fromSection('1.3', ['ogn-001-298' => ['families' => ['damage']]]);
        $refused = $this->stale(self::PLAYBOOK, $expected);

        self::assertSame(InvalidDeckIndex::STALE_CLASSIFICATION, $refused->refusal);
        self::assertSame('versions.classification', $refused->path);
        self::assertStringContainsString('classification "' . self::classification() . '"', $refused->getMessage());
        self::assertStringContainsString('"' . $expected . '"', $refused->getMessage());
        self::assertStringNotContainsString('playbook', $refused->getMessage());
    }

    /** Les deux ont bougé : la classification est nommée (elle invalide tout), et le Playbook est dit aussi. */
    public function testAnIndexStaleOnBothNamesTheClassificationAndSaysThePlaybookMovedToo(): void
    {
        $playbook = 'sha256:' . str_repeat('cd', 32);
        $classification = new ClassificationVersion('1.4', self::classification()->fingerprint);
        $refused = $this->stale($playbook, $classification);

        self::assertSame(InvalidDeckIndex::STALE_CLASSIFICATION, $refused->refusal);
        self::assertStringContainsString('"' . self::classification() . '"', $refused->getMessage());
        self::assertStringContainsString('"' . $classification . '"', $refused->getMessage());
        self::assertStringContainsString(
            sprintf('The playbook moved too, "%s" to "%s".', self::PLAYBOOK, $playbook),
            $refused->getMessage(),
        );
    }

    /**
     * Les refus du document que seul le lecteur voit, puis ceux que la construction lève et que le lecteur situe au
     * nœud qu'il construisait.
     *
     * @return iterable<string, array{string, string, string}>
     */
    public static function refusedFiles(): iterable
    {
        yield 'JSON cassé' => ['broken-json', '$', InvalidDeckIndex::INVALID_JSON];
        yield 'racine qui n\'est pas un objet' => ['not-an-object', '$', InvalidDeckIndex::TYPE];
        yield 'formatVersion inconnue' => ['format-version-2', 'formatVersion', InvalidDeckIndex::FORMAT_VERSION];
        yield 'clef inconnue à la racine' => ['unknown-root-key', 'comment', InvalidDeckIndex::UNKNOWN_KEY];
        yield 'clef inconnue imbriquée' => [
            'unknown-key',
            'cards.ogn-001-298.usages[1].preconditions[0].colour',
            InvalidDeckIndex::UNKNOWN_KEY,
        ];
        yield 'clef exigée absente' => ['missing-key', 'versions.compiler', InvalidDeckIndex::MISSING_KEY];
        yield 'type faux' => ['wrong-type', 'cards.ogn-001-298.usages[0].version', InvalidDeckIndex::TYPE];
        yield 'deck autre que le fichier' => ['deck-mismatch', 'deck', InvalidDeckIndex::DECK_MISMATCH];
        yield 'compilateur hors de la constante' => ['compiler', 'versions.compiler', InvalidDeckIndex::COMPILER];
        yield 'classification illisible' => [
            'invalid-classification',
            'versions.classification',
            InvalidDeckIndex::INVALID_CLASSIFICATION,
        ];
        yield 'motif hors de RefusalReason' => ['unknown-reason', 'refused[0].reason', InvalidDeckIndex::UNKNOWN_VALUE];
        yield 'variable hors de l\'enum' => [
            'unknown-variable',
            'cards.ogn-001-298.usages[0].preconditions[0].variable',
            InvalidDeckIndex::UNKNOWN_VALUE,
        ];
        yield 'variable dérivée dans un index 1 (ADR 0171)' => [
            'derived-variable',
            'cards.ogn-001-298.usages[0].preconditions[0].variable',
            InvalidDeckIndex::UNKNOWN_VALUE,
        ];
        yield 'opérateur hors de l\'enum' => [
            'unknown-operator',
            'cards.ogn-001-298.usages[0].preconditions[0].operator',
            InvalidDeckIndex::UNKNOWN_VALUE,
        ];
        yield 'case hors de l\'enum' => ['unknown-box', 'refused[0].box', InvalidDeckIndex::UNKNOWN_VALUE];
        yield 'date impossible' => ['invalid-date', 'compiledAt', InvalidDeckIndex::INVALID_DATE];
        yield 'réservation négative' => [
            'negative-reservation',
            'cards.ogn-001-298.usages[1].reservation.might',
            InvalidDeckIndex::OUT_OF_RANGE,
        ];
        yield 'forme d\'un refus (objet)' => ['refusal-shape', 'refused[1]', InvalidDeckIndex::REFUSAL_SHAPE];
        yield 'case full_state (objet)' => [
            'full-state-box',
            'cards.ogn-001-298.usages[0].preconditions[0]',
            InvalidDeckIndex::FULL_STATE_BOX,
        ];
        yield 'opérateur hors du type (objet du Play)' => [
            'operator-type',
            'cards.ogn-001-298.usages[0].preconditions[0]',
            InvalidDeckIndex::PRECONDITION,
        ];
        yield 'empreinte de Playbook (objet)' => [
            'invalid-playbook-version',
            'versions.playbook',
            InvalidDeckIndex::INVALID_VERSION,
        ];
        yield 'usage en double (objet)' => ['duplicate-usage', '$', InvalidDeckIndex::DUPLICATE_USAGE];
        yield 'identifiant de carte (objet)' => ['card-id-pattern', 'cards.OGN-004', InvalidDeckIndex::PATTERN];
        yield 'rôle hors de PlayRole' => ['unknown-role', 'unservable[0].role', InvalidDeckIndex::UNKNOWN_VALUE];
        yield 'Play non servi à un statut qui sert (objet)' => [
            'serving-status',
            'unservable[0]',
            InvalidDeckIndex::SERVING_STATUS,
        ];
        yield 'Play servi et non servi (objet)' => [
            'served-and-unservable',
            '$',
            InvalidDeckIndex::SERVED_AND_UNSERVABLE,
        ];
    }

    #[DataProvider('refusedFiles')]
    public function testARefusedFileNamesItsFileItsPathAndItsRefusal(string $name, string $path, string $refusal): void
    {
        $file = self::FIXTURES . '/refused/' . $name . '.index.json';
        try {
            (new DeckIndexReader())->read($file);
            self::fail('The file should have been refused.');
        } catch (InvalidDeckIndex $refused) {
            self::assertSame($path, $refused->path);
            self::assertSame($refusal, $refused->refusal);
            self::assertSame($file, $refused->indexFile);
            self::assertStringContainsString(sprintf('"%s" at "%s"', $file, $path), $refused->getMessage());
        }
    }

    public function testAPreconditionRefusedByThePlayVocabularyKeepsItsCause(): void
    {
        try {
            (new DeckIndexReader())->read(self::FIXTURES . '/refused/operator-type.index.json');
            self::fail('The file should have been refused.');
        } catch (InvalidDeckIndex $refused) {
            self::assertInstanceOf(InvalidPlay::class, $refused->getPrevious()?->getPrevious());
        }
    }

    public function testAMissingFileIsRefused(): void
    {
        $this->expectException(InvalidDeckIndex::class);
        $this->expectExceptionMessage('cannot be read');

        (new DeckIndexReader())->read(self::FIXTURES . '/absent.index.json');
    }

    /**
     * L'accord : chaque propriété déclarée par le schéma (parcours récursif, `$defs` et `patternProperties` compris)
     * est une clef que le lecteur lit ({@see DeckIndexReader::SHAPE}), et chaque clef qu'il lit est dans le schéma.
     */
    public function testTheSchemaAndTheReaderDeclareTheSameKeys(): void
    {
        $paths = [];
        self::walkSchema(self::schema(), '', self::schema()['$defs'], $paths);
        sort($paths);

        self::assertSame(DeckIndexReader::acceptedPaths(), array_values(array_unique($paths)));
    }

    /** La fixture valide porte CHAQUE clef acceptée : lue sans `LogicException`, aucune n'est acceptée non lue. */
    public function testTheValidFixtureCarriesEveryAcceptedKey(): void
    {
        $data = json_decode((string) file_get_contents(self::VALID), false);
        $paths = [];
        self::walkDocument($data, '', $paths);
        sort($paths);

        self::assertSame(DeckIndexReader::acceptedPaths(), array_values(array_unique($paths)));
    }

    public function testTheCompilerAndTheFormatVersionAreTheSchemaConstants(): void
    {
        $schema = self::schema();

        $versions = $schema['properties']['versions']['properties'];
        self::assertSame($versions['compiler']['const'], DeckIndexReader::COMPILER);
        self::assertSame($schema['properties']['formatVersion']['const'], DeckIndex::FORMAT_VERSION);
    }

    private function stale(string $playbook, ClassificationVersion $classification): InvalidDeckIndex
    {
        try {
            (new DeckIndexReader())->readFresh(self::VALID, $playbook, $classification);
        } catch (InvalidDeckIndex $refused) {
            self::assertSame(self::VALID, $refused->indexFile);

            return $refused;
        }
        self::fail('The stale index should have been refused.');
    }

    private static function classification(): ClassificationVersion
    {
        return ClassificationVersion::fromSection('1.3', self::SECTION);
    }

    /** @return array<string, mixed> */
    private static function schema(): array
    {
        return json_decode((string) file_get_contents(self::SCHEMA), true, 512, JSON_THROW_ON_ERROR);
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
        foreach (get_object_vars($value) as $key => $child) {
            if ($path === 'cards') {
                self::walkDocument($child, 'cards.*', $paths);
                continue;
            }
            $childPath = $path === '' ? (string) $key : $path . '.' . $key;
            $paths[] = $childPath;
            self::walkDocument($child, $childPath, $paths);
        }
    }
}
