<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast\Index\Classification;

use App\Plugin\Riftbound\Ast\Index\Classification\Speed;
use PHPUnit\Framework\TestCase;

/**
 * Chaque vitesse porte le nom d'un moment du règlement : son {@see Speed::rule()} est une entrée de
 * `RULES_INDEX.md`, et chaque numéro que ses docblocks citent est une ligne de règle du document.
 */
final class SpeedTest extends TestCase
{
    private const SCHEMA = __DIR__
        . '/../../../../../../src/Plugin/Riftbound/Resources/Schema/CardAst.schema.json';

    public function testTheVocabularyHasThreeCases(): void
    {
        self::assertSame(
            ['neutral_open', 'action', 'reaction'],
            CaseValues::of(Speed::class),
        );
    }

    public function testEachSpeedCitesAnIndexedRule(): void
    {
        foreach (Speed::cases() as $speed) {
            self::assertContains($speed->rule(), RulebookNumbers::indexed(), $speed->value);
        }
    }

    public function testEveryNumberOfTheDocblocksIsARuleOfTheRulebook(): void
    {
        $enum = new \ReflectionEnum(Speed::class);
        $docblocks = (string) $enum->getDocComment();
        foreach ($enum->getCases() as $case) {
            $docblocks .= (string) $case->getDocComment();
        }

        $cited = RulebookNumbers::citedIn($docblocks);
        self::assertGreaterThanOrEqual(10, \count($cited));
        foreach ($cited as $number) {
            self::assertTrue(RulebookNumbers::existsInRulebook($number), $number . ' is no rule of the rulebook');
        }
    }

    public function testThePermissionKeywordsAreKeywordIdsOfTheSchema(): void
    {
        /** @var array{'$defs': array{KeywordId: array{enum: list<string>}}} $schema */
        $schema = json_decode((string) file_get_contents(self::SCHEMA), true, 512, \JSON_THROW_ON_ERROR);
        foreach (Speed::cases() as $speed) {
            foreach ($speed->keywordIds() as $keywordId) {
                self::assertContains($keywordId, $schema['$defs']['KeywordId']['enum'], $speed->value);
            }
        }
        self::assertSame([], Speed::NeutralOpen->keywordIds());
    }
}
