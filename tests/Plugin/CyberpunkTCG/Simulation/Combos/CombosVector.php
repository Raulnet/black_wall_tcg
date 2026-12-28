<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Simulation\Combos;

/** The campaign of the example of `document/engine/combos.md`, as the engine returns it. */
final class CombosVector
{
    private const string FILE = __DIR__ . '/../../../../../native/cyberpunk/tests/campaign-combos-vector.json';

    /** @return array{seed: int, configuration: array<string, mixed>, synthesis: array<string, mixed>} */
    public static function load(): array
    {
        /** @var array{seed: int, configuration: array<string, mixed>, synthesis: array<string, mixed>} $vector */
        $vector = json_decode((string) file_get_contents(self::FILE), true, 512, \JSON_THROW_ON_ERROR);

        return $vector;
    }
}
