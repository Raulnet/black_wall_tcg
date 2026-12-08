<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State;

/**
 * Reads one key of a decoded state array, and THROWS on a missing key, a wrong type or a key the state does not carry.
 *
 * A re-read never guesses: a payload the state cannot carry is a defect to name, not a default to fill in.
 */
final class StateReader
{
    /**
     * @param array<mixed> $data
     * @param list<string> $keys every key the payload must carry, and the only ones it may
     */
    public static function exactKeys(array $data, array $keys, string $what): void
    {
        $actual = array_map('strval', array_keys($data));
        sort($actual);
        sort($keys);
        if ($actual !== $keys) {
            throw new \InvalidArgumentException(sprintf(
                'A %s carries exactly the keys [%s], not [%s].',
                $what,
                implode(', ', $keys),
                implode(', ', $actual),
            ));
        }
    }

    /** @param array<mixed> $data */
    public static function int(array $data, string $key): int
    {
        $value = $data[$key] ?? null;
        if (!is_int($value)) {
            throw new \InvalidArgumentException(sprintf('State key "%s" must be an integer.', $key));
        }

        return $value;
    }

    /** @param array<mixed> $data */
    public static function nullableInt(array $data, string $key): ?int
    {
        return null === ($data[$key] ?? null) ? null : self::int($data, $key);
    }

    /** @param array<mixed> $data */
    public static function string(array $data, string $key): string
    {
        $value = $data[$key] ?? null;
        if (!is_string($value)) {
            throw new \InvalidArgumentException(sprintf('State key "%s" must be a string.', $key));
        }

        return $value;
    }

    /** @param array<mixed> $data */
    public static function nullableString(array $data, string $key): ?string
    {
        return null === ($data[$key] ?? null) ? null : self::string($data, $key);
    }

    /** @param array<mixed> $data */
    public static function bool(array $data, string $key): bool
    {
        $value = $data[$key] ?? null;
        if (!is_bool($value)) {
            throw new \InvalidArgumentException(sprintf('State key "%s" must be a boolean.', $key));
        }

        return $value;
    }

    /**
     * @param array<mixed> $data
     *
     * @return array<mixed>
     */
    public static function array(array $data, string $key): array
    {
        $value = $data[$key] ?? null;
        if (!is_array($value)) {
            throw new \InvalidArgumentException(sprintf('State key "%s" must be an array.', $key));
        }

        return $value;
    }

    /**
     * Each element of a list, checked to be an array itself.
     *
     * @param array<mixed> $data
     *
     * @return list<array<mixed>>
     */
    public static function listOfArrays(array $data, string $key): array
    {
        $list = self::array($data, $key);
        if (!array_is_list($list)) {
            throw new \InvalidArgumentException(sprintf('State key "%s" must be a list.', $key));
        }

        return array_map(static function (mixed $item) use ($key): array {
            if (!is_array($item)) {
                throw new \InvalidArgumentException(sprintf('State key "%s" must list arrays.', $key));
            }

            return $item;
        }, $list);
    }
}
