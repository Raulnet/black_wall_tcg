<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\Playbook;

use App\Plugin\Riftbound\Exception\InvalidPlay;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\CostDimension;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\DiscoveryOrigin;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Play;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayScope;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayStatus;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionVariable;
use App\Plugin\Riftbound\Service\Playbook\PlayReader;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **`PlayReader` lit le magasin, refuse ce qui contredit le schéma, et le schéma et lui sont d'accord** (task E2/2.4).
 *
 * Les trois Plays de la 1.10 se lisent en l'objet même que `PlayFilesTest` assemble à la main (comparé par
 * `assertEquals`, l'assembleur de ce test-là appelé par réflexion pour ne pas le recopier ni le modifier) ; les
 * fixtures de `tests/Plugin/Riftbound/Fixtures/Plays/` portent une forme complète (`valid/every-key.json`, chaque
 * clef du schéma présente) et un refus par fichier (`refused/`), chacun avec le chemin du champ fautif.
 */
final class PlayReaderTest extends TestCase
{
    private const STORE = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Plays';
    private const FIXTURES = __DIR__ . '/../../Fixtures/Plays';
    private const SCHEMA = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Schema/Play.schema.json';

    /** @return iterable<string, array{string}> */
    public static function storedPlays(): iterable
    {
        foreach (['early-pressure', 'first-entrant-punish', 'score-lead-hold-retake'] as $id) {
            yield $id => [$id];
        }
    }

    #[DataProvider('storedPlays')]
    public function testAStoredPlayIsReadIntoThePlayItsFileDescribes(string $id): void
    {
        $decode = new \ReflectionMethod(PlayFilesTest::class, 'decode');
        $assemble = new \ReflectionMethod(PlayFilesTest::class, 'assemble');

        self::assertEquals(
            $assemble->invoke(null, $decode->invoke(null, $id)),
            (new PlayReader())->read(self::STORE . "/{$id}.json"),
        );
    }

    public function testTheStoreIsReadSortedById(): void
    {
        $ids = array_map(static fn (Play $play): string => $play->id, (new PlayReader())->readAll(self::STORE));

        self::assertSame(['early-pressure', 'first-entrant-punish', 'score-lead-hold-retake'], $ids);
    }

    public function testAFileCarryingEveryKeyIsReadWhole(): void
    {
        $play = (new PlayReader())->read(self::FIXTURES . '/valid/every-key.json');

        self::assertSame(PlayScope::Dedicated, $play->scope);
        self::assertSame('Lux Proving Grounds', $play->deck);
        self::assertSame(PlayStatus::Discarded, $play->status);
        self::assertSame(1, $play->steps[0]->reservation->of(CostDimension::Power));
        self::assertFalse($play->steps[0]->cards->hasResourceSource);
        self::assertSame('Lux', $play->steps[0]->cards->championTag);
        self::assertNotNull($play->discovery);
        self::assertSame(DiscoveryOrigin::Simulation, $play->discovery->origin);
        self::assertSame([InformationBox::OwnDecklist, InformationBox::PublicInformation], $play->discovery->boxes);
        self::assertSame('c-abc', $play->discovery->classificationVersion);
        self::assertSame('2026-11-10', $play->revisions[1]->iso());
    }

    /** Task E3/1.10 (ADR 0171) : un fichier v2 nomme une dérivée, à une étape comme à l'abandon. */
    public function testAFormatTwoFileNamesDerivedVariables(): void
    {
        $play = (new PlayReader())->read(self::FIXTURES . '/v2/flexibility-gate.json');

        self::assertSame(PreconditionVariable::TurnNumber, $play->steps[0]->preconditions[0]->variable);
        self::assertSame(PreconditionVariable::Flexibility, $play->steps[1]->preconditions[0]->variable);
        self::assertSame(PreconditionVariable::PositionPhase, $play->abandonWhen[0]->variable);
        self::assertSame('late', $play->abandonWhen[0]->value);
    }

    /**
     * Un fichier v1 se relit exactement : la même dérivée nommée sous la v1 est refusée comme un nom inconnu, avec la
     * liste des seules observées — le refus d'avant la v2.
     */
    public function testADerivedVariableInAFormatOneFileIsRefusedAsBefore(): void
    {
        try {
            (new PlayReader())->read(self::FIXTURES . '/refused/derived-in-v1.json');
            self::fail('The file should have been refused.');
        } catch (InvalidPlay $refused) {
            self::assertSame(InvalidPlay::UNKNOWN_VALUE, $refused->refusal);
            self::assertStringContainsString('deck_archetype', $refused->getMessage());
            self::assertStringNotContainsString('turns_to_victory', $refused->getMessage());
        }
    }

    public function testADirectoryIsReadSortedByIdAndAnEmptyOneIsEmpty(): void
    {
        $ids = array_map(
            static fn (Play $play): string => $play->id,
            (new PlayReader())->readAll(self::FIXTURES . '/valid'),
        );
        self::assertSame(['every-key', 'minimal'], $ids);

        $dir = sys_get_temp_dir() . '/play-reader-' . bin2hex(random_bytes(4));
        mkdir($dir);
        file_put_contents($dir . '/notes.txt', 'pas un Play');
        try {
            self::assertSame([], (new PlayReader())->readAll($dir));
        } finally {
            @unlink($dir . '/notes.txt');
            @rmdir($dir);
        }
    }

    public function testAMissingDirectoryIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new PlayReader())->readAll(self::FIXTURES . '/absent');
    }

    /**
     * Les six refus de la fiche (les six premiers), puis ceux du document que seul le lecteur voit, puis trois que
     * la construction lève et que le lecteur enveloppe du fichier, au chemin EXACT qu'il lui a passé.
     *
     * @return iterable<string, array{string, string, string}>
     */
    public static function refusedFiles(): iterable
    {
        yield 'formatVersion inconnue' => ['format-version-3', 'formatVersion', InvalidPlay::FORMAT_VERSION];
        yield 'dérivée dans un fichier v1' => [
            'derived-in-v1',
            'steps[1].preconditions[0].variable',
            InvalidPlay::UNKNOWN_VALUE,
        ];
        yield 'clef inconnue imbriquée' => ['unknown-key', 'steps[1].cards.colour', InvalidPlay::UNKNOWN_KEY];
        yield 'type faux' => ['wrong-type', 'steps[0].reservation.energy', InvalidPlay::TYPE];
        yield 'id autre que le fichier' => ['id-mismatch', 'id', InvalidPlay::ID_MISMATCH];
        yield 'variable hors de 1.6' => [
            'unknown-variable',
            'steps[1].preconditions[0].variable',
            InvalidPlay::UNKNOWN_VALUE,
        ];
        yield 'opérateur hors de l\'enum' => ['unknown-operator', 'abandonWhen[0].operator', InvalidPlay::UNKNOWN_VALUE];
        yield 'JSON cassé' => ['broken-json', '$', InvalidPlay::INVALID_JSON];
        yield 'racine qui n\'est pas un objet' => ['not-an-object', '$', InvalidPlay::TYPE];
        yield 'clef inconnue à la racine' => ['unknown-root-key', 'comment', InvalidPlay::UNKNOWN_KEY];
        yield 'clef exigée absente' => ['missing-key', 'responses.hindered', InvalidPlay::MISSING_KEY];
        yield 'réservation négative' => ['negative-reservation', 'steps[1].reservation.might', InvalidPlay::OUT_OF_RANGE];
        yield 'lien vers soi (objet)' => ['self-link', 'links[1].to', InvalidPlay::SELF_LINK];
        yield 'opérateur hors du type (objet)' => [
            'operator-type',
            'steps[1].preconditions[0].operator',
            InvalidPlay::OPERATOR_TYPE,
        ];
        yield 'date impossible (objet)' => ['invalid-date', 'revisions[0].date', InvalidPlay::INVALID_DATE];
    }

    #[DataProvider('refusedFiles')]
    public function testARefusedFileNamesItsFileItsPathAndItsRefusal(string $name, string $path, string $refusal): void
    {
        $file = self::FIXTURES . '/refused/' . $name . '.json';
        try {
            (new PlayReader())->read($file);
            self::fail('The file should have been refused.');
        } catch (InvalidPlay $refused) {
            self::assertSame($path, $refused->path);
            self::assertSame($refusal, $refused->refusal);
            self::assertSame($file, $refused->playFile);
            self::assertStringContainsString(sprintf('"%s" at "%s"', $file, $path), $refused->getMessage());
        }
    }

    /**
     * L'accord de la fiche : chaque propriété déclarée par le schéma (parcours récursif, `$defs` compris) est une
     * clef que le lecteur lit ({@see PlayReader::SHAPE}), et chaque clef qu'il lit est déclarée par le schéma.
     */
    public function testTheSchemaAndTheReaderDeclareTheSameKeys(): void
    {
        $schema = json_decode((string) file_get_contents(self::SCHEMA), true, 512, JSON_THROW_ON_ERROR);
        $paths = [];
        self::walkSchema($schema, '', $schema['$defs'], $paths);
        sort($paths);

        self::assertSame(PlayReader::acceptedPaths(), array_values(array_unique($paths)));
    }

    /**
     * La fixture complète porte CHAQUE clef acceptée : lue sans `LogicException`, elle prouve qu'aucune clef déclarée
     * n'est acceptée sans être lue (`PlayJsonNode#lu-ou-refuse`).
     */
    public function testTheCompleteFixtureCarriesEveryAcceptedKey(): void
    {
        $data = json_decode((string) file_get_contents(self::FIXTURES . '/valid/every-key.json'), false);
        $paths = [];
        self::walkDocument($data, '', $paths);
        sort($paths);

        self::assertSame(PlayReader::acceptedPaths(), array_values(array_unique($paths)));
    }

    /**
     * Les `allOf` de la racine ne sont pas parcourus : leurs `properties` répètent des clefs déjà déclarées pour
     * poser une condition (`scope`/`deck`, `status`/`discardReason`), elles n'en déclarent aucune.
     *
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
            $childPath = $path === '' ? (string) $key : $path . '.' . $key;
            $paths[] = $childPath;
            self::walkDocument($child, $childPath, $paths);
        }
    }
}
