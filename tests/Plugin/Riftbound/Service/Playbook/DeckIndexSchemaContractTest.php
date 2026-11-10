<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\Playbook;

use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationVersion;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndex;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\RefusalReason;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\CostDimension;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayStatus;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionOperator;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionVariable;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayRole;
use App\Plugin\Riftbound\Service\Playbook\PlayStore;
use PHPUnit\Framework\TestCase;

/**
 * **Le schéma de l'index d'un deck est fermé, et ses vocabulaires sont ceux du Play** (task E2/1.13).
 *
 * `DeckIndex.schema.json` décrit `Resources/Decks/{slug}.index.json`, qu'aucun fichier ne porte encore (le
 * compilateur est la task 3.4). Aucun validateur JSON Schema ne tourne dans le code (`NoopJsonSchemaValidator`),
 * et le schéma RECOPIE ses vocabulaires au lieu de les référencer : ce test tient chaque copie d'accord avec
 * Play.schema.json et avec son enum PHP, et il fait passer à des exemples écrits ici un vérificateur réduit aux
 * mots-clefs que ce schéma emploie — assez pour qu'une clef en trop ou un tableau absent rougisse, jamais un
 * validateur de plus pour le reste du dépôt.
 */
final class DeckIndexSchemaContractTest extends TestCase
{
    private const DIR = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Schema';
    private const SCHEMA = self::DIR . '/DeckIndex.schema.json';
    private const PLAY_SCHEMA = self::DIR . '/Play.schema.json';
    private const PLAYBOOK_SCHEMA = self::DIR . '/Playbook.schema.json';

    private const FINGERPRINT = 'sha256:bfc0a9f7bd4b73c81a175c5ff77d60fab9e2d197375bdfaa139449f14ffe40c3';

    public function testTheSchemaDecodesAsAClosedDraft202012Object(): void
    {
        $schema = self::schema(self::SCHEMA);

        self::assertSame('https://json-schema.org/draft/2020-12/schema', $schema['$schema']);
        self::assertSame('object', $schema['type']);
        self::assertFalse($schema['additionalProperties']);
        self::assertSame(1, $schema['properties']['formatVersion']['const']);
        self::assertSame(
            ['formatVersion', 'deck', 'versions', 'compiledAt', 'cards', 'refused', 'unclassified', 'unservable'],
            $schema['required'],
        );
        self::assertSame(array_keys($schema['properties']), $schema['required']);
    }

    public function testEveryObjectIsClosedAndEveryPropertyIsDescribed(): void
    {
        $objects = 0;
        foreach (self::subschemas(self::schema(self::SCHEMA), '#') as $path => $node) {
            if (($node['type'] ?? null) !== 'object' && !isset($node['properties'])) {
                continue;
            }
            ++$objects;
            self::assertFalse($node['additionalProperties'] ?? null, "{$path} n'est pas fermé.");
            foreach ($node['properties'] ?? [] as $name => $property) {
                self::assertIsArray($property);
                self::assertNotEmpty($property['description'] ?? '', "{$path}.{$name} n'a pas de description.");
            }
        }

        self::assertSame(9, $objects, 'Le schéma a changé de forme : racine, versions, cards et six $defs.');
    }

    public function testTheCopiedVocabulariesAreTheirEnumsAndThoseOfThePlaySchema(): void
    {
        $defs = self::schema(self::SCHEMA)['$defs'];
        $play = self::schema(self::PLAY_SCHEMA);
        $precondition = $play['$defs']['Precondition']['properties'];
        $resolved = $defs['ResolvedPrecondition']['properties'];

        // DeckIndex 1 n'énumère que les observées — le vocabulaire de Play 1 (task E3/1.10, ADR 0171).
        self::assertEqualsCanonicalizing(self::values(PreconditionVariable::forFormat(1)), $defs['Variable']['enum']);
        self::assertSame($play['$defs']['ObservedVariable']['enum'], $defs['Variable']['enum']);
        self::assertEqualsCanonicalizing(self::values(PreconditionOperator::cases()), $resolved['operator']['enum']);
        self::assertSame($precondition['operator']['enum'], $resolved['operator']['enum']);
        self::assertSame($precondition['value']['oneOf'], $resolved['value']['oneOf']);
        self::assertEqualsCanonicalizing(self::values(InformationBox::cases()), $defs['InformationBox']['enum']);
        $boxes = $play['properties']['discovery']['properties']['boxes']['items']['enum'];
        self::assertSame($boxes, $defs['InformationBox']['enum']);

        $reservation = $defs['Usage']['properties']['reservation']['properties'];
        self::assertSame(self::values(CostDimension::cases()), array_keys($reservation));
        self::assertSame($play['$defs']['Step']['properties']['reservation']['properties'], $reservation);
        self::assertSame($play['$defs']['Slug']['pattern'], $defs['Slug']['pattern']);
    }

    /** Task 1.14 : le motif d'un refus est l'enum `RefusalReason`, et le format est celui de `DeckIndex`. */
    public function testTheRefusalReasonIsItsEnumAndTheFormatThatOfTheObject(): void
    {
        $schema = self::schema(self::SCHEMA);
        $reason = $schema['$defs']['Refusal']['properties']['reason'];

        self::assertSame(self::values(RefusalReason::cases()), $reason['enum']);
        self::assertSame(DeckIndex::FORMAT_VERSION, $schema['properties']['formatVersion']['const']);
    }

    /**
     * Task 3.4 : un Play épinglé qui ne sert pas porte le rôle de `PlayRole` (l'enum de Playbook.schema.json) et un
     * statut de `PlayStatus` qui ne sert pas (`PlayStore::SERVING` exclu), ou `null`.
     */
    public function testAnUnservablePlayCarriesTheRoleAndANonServingStatus(): void
    {
        $schema = self::schema(self::SCHEMA);
        $unservable = $schema['$defs']['Unservable']['properties'];
        $playbook = self::schema(self::PLAYBOOK_SCHEMA)['$defs']['PlayReference']['properties'];

        self::assertSame(self::values(PlayRole::cases()), $unservable['role']['enum']);
        self::assertSame($playbook['role']['enum'], $unservable['role']['enum']);
        $notServing = array_values(array_filter(
            PlayStatus::cases(),
            static fn (PlayStatus $status): bool => !\in_array($status, PlayStore::SERVING, true),
        ));
        self::assertSame(self::values($notServing), $unservable['status']['oneOf'][0]['enum']);
        self::assertSame(['type' => 'null'], $unservable['status']['oneOf'][1]);

        $index = self::minimalIndex();
        $index['unservable'][0]['status'] = null;
        self::assertSame([], self::violationsOf($index));
        $index['unservable'][0]['status'] = 'validated';
        self::assertSame(['#.unservable[0].status: aucune branche oneOf, ou plusieurs'], self::violationsOf($index));
    }

    public function testARefusalWithoutVariableNorBoxSaysItByNull(): void
    {
        $index = self::minimalIndex();
        $index['refused'][] = [
            'cardId' => 'ogn-003-298',
            'play' => 'early-pressure',
            'step' => 'develop',
            'variable' => null,
            'box' => null,
            'reason' => 'card_unclassified',
        ];
        self::assertSame([], self::violationsOf($index));

        $index['refused'][1]['reason'] = 'hidden_information';
        self::assertSame(["#.refused[1].reason: hors de l'enum"], self::violationsOf($index));
    }

    public function testTheVersionsAreThoseOfThePlaybookAndOfTheClassification(): void
    {
        $schema = self::schema(self::SCHEMA);
        $playbook = self::schema(self::PLAYBOOK_SCHEMA)['$defs'];
        $versions = $schema['properties']['versions']['properties'];

        self::assertSame($playbook['Fingerprint']['pattern'], $schema['$defs']['Fingerprint']['pattern']);
        self::assertSame('#/$defs/Fingerprint', $versions['playbook']['$ref']);
        self::assertSame(
            $playbook['DerivedFromV2']['properties']['derivedAt']['pattern'],
            $schema['properties']['compiledAt']['pattern'],
        );
        self::assertSame('riftbound:deck-index:build', $versions['compiler']['const']);

        $classification = (string) ClassificationVersion::fromSection('1.3', ['cards' => []]);
        self::assertMatchesRegularExpression('/' . $versions['classification']['pattern'] . '/', $classification);
        $pattern = '/' . $versions['classification']['pattern'] . '/';
        self::assertDoesNotMatchRegularExpression($pattern, self::FINGERPRINT);
    }

    public function testAMinimalIndexIsValid(): void
    {
        self::assertSame([], self::violationsOf(self::minimalIndex()));
    }

    /**
     * @param list<string> $path
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('keysTooMany')]
    public function testAKeyTooManyIsRefused(array $path, string $expected): void
    {
        $index = self::minimalIndex();
        $node = &$index;
        foreach ($path as $segment) {
            $node = &$node[$segment];
        }
        $node['extra'] = true;
        unset($node);

        self::assertSame([$expected], self::violationsOf($index));
    }

    /** @return iterable<string, array{list<string>, string}> */
    public static function keysTooMany(): iterable
    {
        yield 'à la racine' => [[], '#: clef "extra" non déclarée'];
        yield 'dans versions' => [['versions'], '#.versions: clef "extra" non déclarée'];
        yield 'dans une carte' => [['cards', 'ogn-002-298'], '#.cards.ogn-002-298: clef "extra" non déclarée'];
        yield 'dans un usage' => [
            ['cards', 'ogn-001-298', 'usages', '0'],
            '#.cards.ogn-001-298.usages[0]: clef "extra" non déclarée',
        ];
        yield 'dans une précondition' => [
            ['cards', 'ogn-001-298', 'usages', '0', 'preconditions', '0'],
            '#.cards.ogn-001-298.usages[0].preconditions[0]: clef "extra" non déclarée',
        ];
        yield 'dans un refus' => [['refused', '0'], '#.refused[0]: clef "extra" non déclarée'];
        yield 'dans un Play non servi' => [['unservable', '0'], '#.unservable[0]: clef "extra" non déclarée'];
    }

    public function testAnIndexWithoutRefusalSaysItByAnEmptyArray(): void
    {
        $index = self::minimalIndex();
        $index['refused'] = [];
        $index['unclassified'] = [];
        $index['unservable'] = [];
        self::assertSame([], self::violationsOf($index));

        unset($index['refused']);
        $index['cards']['ogn-002-298'] = new \stdClass(); // un tableau PHP vide s'encoderait en liste
        self::assertSame(
            ['#: clef requise "refused" absente', '#.cards.ogn-002-298: clef requise "usages" absente'],
            self::violationsOf($index),
        );
    }

    /**
     * Un index d'une carte avec un usage, d'une sans usage, d'un refus, d'une carte non classée et d'un Play non
     * servi.
     *
     * @return array<string, mixed>
     */
    private static function minimalIndex(): array
    {
        return [
            'formatVersion' => 1,
            'deck' => 'lux_proving_grounds',
            'versions' => [
                'playbook' => self::FINGERPRINT,
                'classification' => '1.3:sha256:' . str_repeat('ab', 32),
                'compiler' => 'riftbound:deck-index:build',
            ],
            'compiledAt' => '2026-11-09',
            'cards' => [
                'ogn-001-298' => ['usages' => [[
                    'play' => 'early-pressure',
                    'version' => 1,
                    'step' => 'develop',
                    'preconditions' => [
                        [
                            'variable' => 'turn_number',
                            'operator' => 'at_most',
                            'value' => 3,
                            'box' => 'public_information',
                        ],
                    ],
                    'reservation' => ['energy' => 1],
                ]]],
                'ogn-002-298' => ['usages' => []],
            ],
            'refused' => [[
                'cardId' => 'ogn-002-298',
                'play' => 'early-pressure',
                'step' => 'develop',
                'variable' => 'opponent_hand_size',
                'box' => 'opponent_decklist',
                'reason' => 'hidden_at_level',
            ]],
            'unclassified' => ['ogn-003-298'],
            'unservable' => [['id' => 'candidate-play', 'version' => 1, 'role' => 'variant', 'status' => 'candidate']],
        ];
    }

    /**
     * @param array<string, mixed> $index
     *
     * @return list<string>
     */
    private static function violationsOf(array $index): array
    {
        $schema = self::schema(self::SCHEMA);
        $document = json_decode(json_encode($index, \JSON_THROW_ON_ERROR), false, 512, \JSON_THROW_ON_ERROR);

        return self::violations($document, $schema, '#', $schema['$defs']);
    }

    /**
     * Le vérificateur réduit : `$ref` local, `const`, `enum`, `oneOf`, `type`, et les mots-clefs d'objet, de tableau
     * et de scalaire que ce schéma emploie. Un mot-clef qu'il ne connaît pas n'est pas vérifié.
     *
     * @param array<string, mixed> $node
     * @param array<string, mixed> $defs
     *
     * @return list<string>
     */
    private static function violations(mixed $value, array $node, string $path, array $defs): array
    {
        if (isset($node['$ref'])) {
            $node = $defs[substr($node['$ref'], \strlen('#/$defs/'))] + $node;
        }
        if (\array_key_exists('const', $node) && $value !== $node['const']) {
            return ["{$path}: différent de la constante"];
        }
        if (isset($node['enum']) && !\in_array($value, $node['enum'], true)) {
            return ["{$path}: hors de l'enum"];
        }
        if (isset($node['oneOf'])) {
            $matching = array_filter(
                $node['oneOf'],
                static fn (array $branch): bool => [] === self::violations($value, $branch, $path, $defs),
            );

            return 1 === \count($matching) ? [] : ["{$path}: aucune branche oneOf, ou plusieurs"];
        }
        if (isset($node['type']) && self::typeOf($value) !== $node['type']) {
            return ["{$path}: n'est pas un {$node['type']}"];
        }

        return match (true) {
            $value instanceof \stdClass => self::objectViolations($value, $node, $path, $defs),
            \is_array($value) => self::arrayViolations($value, $node, $path, $defs),
            default => self::scalarViolations($value, $node, $path),
        };
    }

    /**
     * @param array<string, mixed> $node
     * @param array<string, mixed> $defs
     *
     * @return list<string>
     */
    private static function objectViolations(\stdClass $value, array $node, string $path, array $defs): array
    {
        $violations = [];
        $properties = get_object_vars($value);
        foreach ($node['required'] ?? [] as $required) {
            if (!\array_key_exists($required, $properties)) {
                $violations[] = "{$path}: clef requise \"{$required}\" absente";
            }
        }
        foreach ($properties as $key => $child) {
            $schema = $node['properties'][$key] ?? null;
            foreach ($node['patternProperties'] ?? [] as $pattern => $patterned) {
                $schema ??= 1 === preg_match('/' . $pattern . '/', (string) $key) ? $patterned : null;
            }
            if (null === $schema) {
                $violations[] = "{$path}: clef \"{$key}\" non déclarée";
                continue;
            }
            $violations = [...$violations, ...self::violations($child, $schema, "{$path}.{$key}", $defs)];
        }

        return $violations;
    }

    /**
     * @param array<mixed>         $value
     * @param array<string, mixed> $node
     * @param array<string, mixed> $defs
     *
     * @return list<string>
     */
    private static function arrayViolations(array $value, array $node, string $path, array $defs): array
    {
        $violations = [];
        if (($node['uniqueItems'] ?? false) && \count($value) !== \count(array_unique($value, \SORT_REGULAR))) {
            $violations[] = "{$path}: éléments répétés";
        }
        foreach ($value as $index => $item) {
            $itemPath = "{$path}[{$index}]";
            $violations = [...$violations, ...self::violations($item, $node['items'] ?? [], $itemPath, $defs)];
        }

        return $violations;
    }

    /**
     * @param array<string, mixed> $node
     *
     * @return list<string>
     */
    private static function scalarViolations(mixed $value, array $node, string $path): array
    {
        if (\is_string($value) && isset($node['pattern']) && 1 !== preg_match('/' . $node['pattern'] . '/', $value)) {
            return ["{$path}: ne suit pas le motif"];
        }
        if (\is_string($value) && mb_strlen($value) < ($node['minLength'] ?? 0)) {
            return ["{$path}: trop court"];
        }
        if (\is_int($value) && isset($node['minimum']) && $value < $node['minimum']) {
            return ["{$path}: sous le minimum"];
        }

        return [];
    }

    private static function typeOf(mixed $value): string
    {
        return match (true) {
            $value instanceof \stdClass => 'object',
            \is_array($value) => 'array',
            \is_int($value) => 'integer',
            \is_bool($value) => 'boolean',
            \is_string($value) => 'string',
            default => 'null',
        };
    }

    /**
     * Les sous-schémas qui décrivent une valeur (la forme de `PlaybookSchemaContractTest`).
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
                if (\is_array($child)) {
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
     * @param list<\BackedEnum> $cases
     *
     * @return list<int|string>
     */
    private static function values(array $cases): array
    {
        return array_map(static fn (\BackedEnum $case): int|string => $case->value, $cases);
    }

    /** @return array<string, mixed> */
    private static function schema(string $file): array
    {
        $schema = json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($schema);

        return $schema;
    }
}
