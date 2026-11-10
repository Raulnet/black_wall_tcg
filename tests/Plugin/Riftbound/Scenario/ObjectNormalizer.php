<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Scenario;

/**
 * **Un objet lu, mis à plat propriété par propriété** (task E3/1.18) — publiques ET privées, dans l'ordre de leur
 * déclaration, chaque objet portant sa classe, chaque enum son cas, chaque date son instant. C'est ce que
 * `ScenarioFormatVersionTest` compare à l'empreinte prise AVANT la montée du format : un v1 se relit exactement
 * quand chaque propriété qui existait garde sa valeur et que chaque propriété neuve est à sa valeur neutre.
 */
final class ObjectNormalizer
{
    public static function normalize(mixed $value): mixed
    {
        if ($value instanceof \UnitEnum) {
            return $value::class . '::' . $value->name;
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format(\DateTimeInterface::ATOM);
        }
        if (\is_array($value)) {
            return array_map(self::normalize(...), $value);
        }
        if (!\is_object($value)) {
            return $value;
        }
        $flat = ['@class' => $value::class];
        foreach ((new \ReflectionObject($value))->getProperties() as $property) {
            if ($property->isStatic()) {
                continue;
            }
            $flat[$property->getName()] = $property->isInitialized($value)
                ? self::normalize($property->getValue($value))
                : '@uninitialized';
        }

        return $flat;
    }
}
