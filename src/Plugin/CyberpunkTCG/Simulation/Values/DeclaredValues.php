<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Values;

/**
 * The reader of `Resources/Values/values.json` (cyberpunk E16/1.2, 3.2). Every baseline and every reference comes from
 * that file: no number of a rule is written in this directory.
 */
final class DeclaredValues
{
    public const string FILE = __DIR__.'/../../Resources/Values/values.json';

    /** @var list<DeclaredValue>|null */
    private ?array $values = null;

    /** @return list<DeclaredValue> in the order of the file */
    public function all(): array
    {
        if (null === $this->values) {
            $file = json_decode((string) file_get_contents(self::FILE), true, 512, \JSON_THROW_ON_ERROR);
            $this->values = array_map(DeclaredValue::of(...), array_values($file['values']));
        }

        return $this->values;
    }
}
