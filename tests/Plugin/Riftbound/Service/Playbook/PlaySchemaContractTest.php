<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\Playbook;

use App\Plugin\Riftbound\Ast\Index\Classification\Cadence;
use App\Plugin\Riftbound\Ast\Index\Classification\CardClassification;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassifiedEffect;
use App\Plugin\Riftbound\Ast\Index\Classification\EffectFamily;
use App\Plugin\Riftbound\Ast\Index\Classification\ReplaceablePower;
use App\Plugin\Riftbound\Ast\Index\Classification\Side;
use App\Plugin\Riftbound\Ast\Index\Classification\Speed;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\CostDimension;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionVariable;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\VariableOrigin;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **Le schéma d'un Play et les enums qu'il recopie ne divergent pas en silence** (task E2/1.8).
 *
 * `Play.schema.json` recopie quatre vocabulaires fermés du plugin — les variables de précondition
 * (`PreconditionVariable`, 1.6 et 1.6.2), les dimensions de la réservation (`CostDimension`, 1.7), les champs
 * de classification qu'un filtre de cartes nomme (`EffectFamily`, `Cadence`, `Side`, `Speed`,
 * `ReplaceablePower`, 1.1) et les cases d'information d'une découverte (`InformationBox`, E1 1.4). Aucun
 * validateur JSON Schema ne tourne dans le code (`NoopJsonSchemaValidator`) : sans ce test, un cas ajouté à un
 * enum laisserait le schéma refuser ce que le moteur sait lire, sans qu'aucune ligne ne rougisse. Chaque
 * comparaison est entre DEUX ENSEMBLES : l'ordre du schéma n'est pas un contrat.
 *
 * Ce test ne lit aucun fichier de Play (1.10) et ne valide aucune instance : la validation réelle est le lecteur
 * de la task 2.4.
 */
final class PlaySchemaContractTest extends TestCase
{
    private const SCHEMA = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Schema/Play.schema.json';

    public function testTheSchemaDecodesAsADraft202012Object(): void
    {
        $schema = self::schema();

        self::assertSame('https://json-schema.org/draft/2020-12/schema', $schema['$schema']);
        self::assertSame('object', $schema['type']);
        self::assertSame([1, 2], $schema['properties']['formatVersion']['enum']);
    }

    public function testEveryObjectIsClosedAndEveryPropertyIsDescribed(): void
    {
        $objects = 0;
        foreach (self::subschemas(self::schema(), '#') as $path => $node) {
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

        self::assertGreaterThan(10, $objects, 'Le parcours ne trouve presque aucun objet : le schéma a changé de forme.');
    }

    /**
     * Task E3/1.10 (ADR 0171) : les observées sont le vocabulaire de la v1, les dérivées s'y ajoutent en v2, et une
     * précondition nomme l'un ou l'autre.
     */
    public function testTheVariableEnumsArePreconditionVariableSplitByFormatVersion(): void
    {
        $defs = self::schema()['$defs'];
        $values = static fn (array $cases): array => array_map(
            static fn (PreconditionVariable $case): string => $case->value,
            $cases,
        );
        $derived = array_filter(
            PreconditionVariable::cases(),
            static fn (PreconditionVariable $case): bool => VariableOrigin::Derived === $case->origin(),
        );

        self::assertEqualsCanonicalizing($values(PreconditionVariable::forFormat(1)), $defs['ObservedVariable']['enum']);
        self::assertEqualsCanonicalizing($values(array_values($derived)), $defs['DerivedVariable']['enum']);
        self::assertSame(
            [['$ref' => '#/$defs/ObservedVariable'], ['$ref' => '#/$defs/DerivedVariable']],
            $defs['Precondition']['properties']['variable']['anyOf'],
        );
    }

    /** Une `formatVersion` 1 restreint chaque précondition — d'étape et d'abandon — aux observées. */
    public function testAFormatOneDocumentAdmitsOnlyTheObservedVariables(): void
    {
        $observed = ['$ref' => '#/$defs/ObservedVariable'];
        $conditions = array_values(array_filter(
            self::schema()['allOf'],
            static fn (array $branch): bool => isset($branch['if']['properties']['formatVersion']),
        ));

        self::assertCount(1, $conditions);
        self::assertSame(1, $conditions[0]['if']['properties']['formatVersion']['const']);
        $then = $conditions[0]['then']['properties'];
        self::assertSame(
            $observed,
            $then['steps']['items']['properties']['preconditions']['items']['properties']['variable'],
        );
        self::assertSame($observed, $then['abandonWhen']['items']['properties']['variable']);
    }

    public function testTheReservationKeysAreCostDimension(): void
    {
        $reservation = self::schema()['$defs']['Step']['properties']['reservation'];

        self::assertEqualsCanonicalizing(
            array_map(static fn (CostDimension $case): string => $case->value, CostDimension::cases()),
            array_keys($reservation['properties']),
        );
        self::assertSame([], $reservation['required'] ?? [], 'Une dimension absente vaut 0 : aucune n\'est exigée.');
    }

    /**
     * @param class-string<\BackedEnum> $enum
     * @param class-string              $owner
     */
    #[DataProvider('classificationFilters')]
    public function testACardFilterEnumIsItsClassificationEnum(string $key, string $enum, string $owner, string $field): void
    {
        $filter = self::schema()['$defs']['CardFilter']['properties'];

        self::assertTrue(property_exists($owner, $field), "{$owner}::\${$field} n'existe plus.");
        self::assertEqualsCanonicalizing(
            array_map(static fn (\BackedEnum $case): string|int => $case->value, $enum::cases()),
            $filter[$key]['items']['enum'],
        );
    }

    /** @return iterable<string, array{string, class-string<\BackedEnum>, class-string, string}> */
    public static function classificationFilters(): iterable
    {
        yield 'families' => ['families', EffectFamily::class, ClassifiedEffect::class, 'family'];
        yield 'cadence' => ['cadence', Cadence::class, ClassifiedEffect::class, 'cadence'];
        yield 'side' => ['side', Side::class, ClassifiedEffect::class, 'side'];
        yield 'speed' => ['speed', Speed::class, ClassifiedEffect::class, 'speed'];
        yield 'replaceablePower' => [
            'replaceablePower', ReplaceablePower::class, CardClassification::class, 'replaceablePower',
        ];
    }

    public function testTheDiscoveryBoxesAreInformationBox(): void
    {
        $boxes = self::schema()['properties']['discovery']['properties']['boxes'];

        self::assertEqualsCanonicalizing(
            array_map(static fn (InformationBox $case): string => $case->value, InformationBox::cases()),
            $boxes['items']['enum'],
        );
    }

    /** @return array<string, mixed> */
    private static function schema(): array
    {
        $schema = json_decode((string) file_get_contents(self::SCHEMA), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($schema);

        return $schema;
    }

    /**
     * Les sous-schémas qui décrivent une valeur — propriétés, éléments, définitions, branches d'un `oneOf` —, et
     * non les conditions d'un `allOf` (`if` / `then` / `else`), qui restreignent un objet déjà fermé.
     *
     * @param array<mixed> $node
     *
     * @return iterable<string, array<mixed>>
     */
    private static function subschemas(array $node, string $path): iterable
    {
        yield $path => $node;
        foreach (['properties', '$defs'] as $map) {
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
}
