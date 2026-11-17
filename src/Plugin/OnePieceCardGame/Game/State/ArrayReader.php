<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * Reads one key of a decoded state array, and THROWS on a missing key or a wrong type.
 *
 * A re-read never guesses: a payload the state cannot carry is a defect to name, not a default to fill in.
 */
#[Draft]
final class ArrayReader
{
    /** @param array<mixed> $data */
    public static function int(array $data, string $key): int
    {
        $value = self::value($data, $key);
        if (!is_int($value)) {
            throw new \InvalidArgumentException(sprintf('State key "%s" must be an integer.', $key));
        }

        return $value;
    }

    /** @param array<mixed> $data */
    public static function nullableInt(array $data, string $key): ?int
    {
        return null === self::value($data, $key) ? null : self::int($data, $key);
    }

    /** @param array<mixed> $data */
    public static function string(array $data, string $key): string
    {
        $value = self::value($data, $key);
        if (!is_string($value)) {
            throw new \InvalidArgumentException(sprintf('State key "%s" must be a string.', $key));
        }

        return $value;
    }

    /** @param array<mixed> $data */
    public static function nullableString(array $data, string $key): ?string
    {
        return null === self::value($data, $key) ? null : self::string($data, $key);
    }

    /**
     * @param array<mixed> $data
     *
     * @return array<mixed>
     */
    public static function array(array $data, string $key): array
    {
        $value = self::value($data, $key);
        if (!is_array($value)) {
            throw new \InvalidArgumentException(sprintf('State key "%s" must be an array.', $key));
        }

        return $value;
    }

    /**
     * @param array<mixed> $data
     *
     * @return array<mixed>|null
     */
    public static function nullableArray(array $data, string $key): ?array
    {
        return null === self::value($data, $key) ? null : self::array($data, $key);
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

    /** @param array<mixed> $data */
    private static function value(array $data, string $key): mixed
    {
        if (!array_key_exists($key, $data)) {
            throw new \InvalidArgumentException(sprintf('State key "%s" is missing.', $key));
        }

        return $data[$key];
    }
}
