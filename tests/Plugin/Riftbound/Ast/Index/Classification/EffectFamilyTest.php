<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast\Index\Classification;

use App\Plugin\Riftbound\Ast\Index\Classification\EffectFamily;
use PHPUnit\Framework\TestCase;

/**
 * La couverture du dictionnaire : chaque effet d'`EffectDictionary.json` est dans exactement une famille, ou dans
 * la liste nommée des non classés — et les deux comptes sont écrits ici, pour qu'un effet qui bouge se voie.
 */
final class EffectFamilyTest extends TestCase
{
    private const DICTIONARY = __DIR__
        . '/../../../../../../src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json';

    public function testTheVocabularyHasFourteenCases(): void
    {
        // Par réflexion : `cases()` est connu de PHPStan au cas près, donc un compte dessus serait « toujours vrai ».
        self::assertCount(14, (new \ReflectionEnum(EffectFamily::class))->getCases());
    }

    public function testEveryDictionaryEffectIsRankedExactlyOnce(): void
    {
        $dictionary = self::dictionaryIds();
        self::assertCount(41, $dictionary);

        $ranked = [];
        foreach (EffectFamily::cases() as $family) {
            foreach ($family->effects() as $effectId) {
                $ranked[] = $effectId;
                self::assertSame($family, EffectFamily::ofEffect($effectId), $effectId);
            }
        }

        self::assertSame(array_unique($ranked), $ranked, 'an effect sits in two families');
        sort($ranked);
        self::assertSame($dictionary, $ranked);
    }

    public function testTwentySixAreClassifiedAndFifteenNamedUnclassified(): void
    {
        $classified = 0;
        foreach (EffectFamily::cases() as $family) {
            if ($family !== EffectFamily::Unclassified) {
                self::assertNotEmpty($family->effects(), $family->value . ' cites no effect');
                $classified += \count($family->effects());
            }
        }

        self::assertSame(26, $classified);
        self::assertCount(15, EffectFamily::Unclassified->effects());
    }

    public function testEachCaseDocblockNamesTheEffectsItIsMadeOf(): void
    {
        $enum = new \ReflectionEnum(EffectFamily::class);
        $header = (string) $enum->getDocComment();

        foreach (EffectFamily::cases() as $family) {
            $docblock = $family === EffectFamily::Unclassified
                ? $header
                : (string) $enum->getCase($family->name)->getDocComment();
            foreach ($family->effects() as $effectId) {
                self::assertStringContainsString('`' . $effectId . '`', $docblock, $family->value);
            }
        }
    }

    public function testAnEffectTheTableDoesNotRankIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        EffectFamily::ofEffect('not_an_effect');
    }

    /** @return list<string> */
    private static function dictionaryIds(): array
    {
        /** @var array{effects: list<array{id: string}>} $dictionary */
        $dictionary = json_decode((string) file_get_contents(self::DICTIONARY), true, 512, \JSON_THROW_ON_ERROR);
        $ids = array_column($dictionary['effects'], 'id');
        sort($ids);

        return $ids;
    }
}
