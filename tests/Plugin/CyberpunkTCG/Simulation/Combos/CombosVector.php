<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Simulation\Combos;

/** The campaign of the example of `document/engine/combos.md`: as the engine returns it, and as it did in format 2.0. */
final class CombosVector
{
    private const string TRACKED = __DIR__ . '/../../../../../native/cyberpunk/tests/';

    /** @return array{seed: int, configuration: array<string, mixed>, synthesis: array<string, mixed>} */
    public static function load(): array
    {
        return self::read('campaign-combos-vector.json');
    }

    /** @return array{seed: int, configuration: array<string, mixed>, synthesis: array<string, mixed>} */
    public static function former(): array
    {
        return self::read('campaign-format-2-0.json');
    }

    /** @return array{seed: int, configuration: array<string, mixed>, synthesis: array<string, mixed>} two plays named, cut at one chain */
    public static function named(): array
    {
        return self::read('campaign-named-plays-vector.json');
    }

    /** @return array{seed: int, configuration: array<string, mixed>, synthesis: array<string, mixed>} */
    private static function read(string $file): array
    {
        /** @var array{seed: int, configuration: array<string, mixed>, synthesis: array<string, mixed>} $vector */
        $vector = json_decode((string) file_get_contents(self::TRACKED . $file), true, 512, \JSON_THROW_ON_ERROR);

        return $vector;
    }
}
