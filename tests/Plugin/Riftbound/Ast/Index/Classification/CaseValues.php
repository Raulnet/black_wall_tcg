<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast\Index\Classification;

/**
 * Les valeurs d'un enum, lues par réflexion : `cases()` est connu de PHPStan au cas près, donc une comparaison
 * dessus serait « toujours vraie » — la forme d'`InformationVocabularyTest`.
 */
final class CaseValues
{
    /**
     * @param class-string<\BackedEnum> $enum
     *
     * @return list<int|string>
     */
    public static function of(string $enum): array
    {
        $values = [];
        foreach ((new \ReflectionEnum($enum))->getCases() as $case) {
            /** @var \BackedEnum $value */
            $value = $case->getValue();
            $values[] = $value->value;
        }

        return $values;
    }
}
