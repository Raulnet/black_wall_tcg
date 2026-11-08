<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast\Index\Classification;

use App\Plugin\Riftbound\Ast\Index\Classification\Cadence;
use PHPUnit\Framework\TestCase;

/**
 * Chaque cadence est produite par un genre de capacité du schéma CardAst, et chaque genre de tête du schéma est
 * rangé : dans une cadence, ou nommé sans cadence.
 */
final class CadenceTest extends TestCase
{
    private const SCHEMA = __DIR__
        . '/../../../../../../src/Plugin/Riftbound/Resources/Schema/CardAst.schema.json';

    public function testTheVocabularyHasFourCases(): void
    {
        self::assertSame(
            ['one_shot', 'repeatable', 'recurring', 'static'],
            CaseValues::of(Cadence::class),
        );
    }

    public function testEveryAbilityKindOfTheSchemaIsRankedExactlyOnce(): void
    {
        $ranked = Cadence::WITHOUT_CADENCE;
        foreach (Cadence::cases() as $cadence) {
            self::assertNotEmpty($cadence->abilityKinds());
            foreach ($cadence->abilityKinds() as $kind) {
                $ranked[] = $kind;
                self::assertSame($cadence, Cadence::ofAbilityKind($kind));
            }
        }
        foreach (Cadence::WITHOUT_CADENCE as $kind) {
            self::assertNull(Cadence::ofAbilityKind($kind));
        }

        self::assertSame(array_unique($ranked), $ranked);
        sort($ranked);
        self::assertSame(self::schemaAbilityKinds(), $ranked);
    }

    public function testEachCadenceCitesAnIndexedRule(): void
    {
        foreach (Cadence::cases() as $cadence) {
            self::assertContains($cadence->rule(), RulebookNumbers::indexed(), $cadence->value);
        }
    }

    public function testAnUnknownKindIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Cadence::ofAbilityKind('not_a_kind');
    }

    /** @return list<string> */
    private static function schemaAbilityKinds(): array
    {
        /** @var array{'$defs': array<string, array<string, mixed>>} $schema */
        $schema = json_decode((string) file_get_contents(self::SCHEMA), true, 512, \JSON_THROW_ON_ERROR);
        $kinds = [];
        /** @var list<array{'$ref': string}> $refs */
        $refs = $schema['$defs']['AbilityNode']['oneOf'];
        foreach ($refs as $ref) {
            /** @var array{properties: array{kind: array{const: string}}} $node */
            $node = $schema['$defs'][substr($ref['$ref'], \strlen('#/$defs/'))];
            $kinds[] = $node['properties']['kind']['const'];
        }
        sort($kinds);

        return $kinds;
    }
}
