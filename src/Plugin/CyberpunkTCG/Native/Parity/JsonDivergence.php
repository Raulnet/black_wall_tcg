<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Parity;

/**
 * <a id="le-premier-ecart"></a>
 * Where two JSON texts first part — cyberpunk E11/1.6: the bytes are compared first, and only when they differ are both
 * decoded and walked in document order, to name the FIRST place they differ: its JSON path (`$.state.payload.turn`,
 * `$.step.draws[1]`) and the two values there, PHP's then Rust's.
 *
 * Decoded as objects, not arrays, so that `{}` and `[]` stay apart; an object's keys are compared IN ORDER (the order
 * of
 * `toArray()` is part of the bytes), a key out of place named at the object. Two texts with the same values and
 * different bytes (an escape, `1.0` against `1`) are named at the root with the first byte that differs.
 */
final class JsonDivergence
{
    private const int CUT = 200;

    /** @return array{path: string, php: string, rust: string}|null `null` when the two texts are the same bytes */
    public static function first(string $php, string $rust): ?array
    {
        if ($php === $rust) {
            return null;
        }
        try {
            $left = json_decode($php, false, 512, \JSON_THROW_ON_ERROR);
            $right = json_decode($rust, false, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return ['path' => '$', 'php' => self::cut($php), 'rust' => self::cut($rust)];
        }

        return self::walk($left, $right, '$') ?? self::bytes($php, $rust);
    }

    /** @return array{path: string, php: string, rust: string}|null */
    private static function walk(mixed $php, mixed $rust, string $path): ?array
    {
        if ($php instanceof \stdClass && $rust instanceof \stdClass) {
            return self::object(get_object_vars($php), get_object_vars($rust), $path);
        }
        if (\is_array($php) && \is_array($rust)) {
            foreach (array_keys(\count($php) >= \count($rust) ? $php : $rust) as $i) {
                if (!\array_key_exists($i, $php) || !\array_key_exists($i, $rust)) {
                    return [
                        'path' => sprintf('%s[%d]', $path, $i),
                        'php' => \array_key_exists($i, $php) ? self::show($php[$i]) : 'absent',
                        'rust' => \array_key_exists($i, $rust) ? self::show($rust[$i]) : 'absent',
                    ];
                }
                $found = self::walk($php[$i], $rust[$i], sprintf('%s[%d]', $path, $i));
                if (null !== $found) {
                    return $found;
                }
            }

            return null;
        }

        return $php === $rust ? null : ['path' => $path, 'php' => self::show($php), 'rust' => self::show($rust)];
    }

    /**
     * @param array<string, mixed> $php
     * @param array<string, mixed> $rust
     *
     * @return array{path: string, php: string, rust: string}|null
     */
    private static function object(array $php, array $rust, string $path): ?array
    {
        if (array_keys($php) !== array_keys($rust)) {
            return [
                'path' => $path,
                'php' => 'clefs ' . self::show(array_keys($php)),
                'rust' => 'clefs ' . self::show(array_keys($rust)),
            ];
        }
        foreach ($php as $key => $value) {
            $found = self::walk($value, $rust[$key], $path . '.' . $key);
            if (null !== $found) {
                return $found;
            }
        }

        return null;
    }

    /** @return array{path: string, php: string, rust: string} */
    private static function bytes(string $php, string $rust): array
    {
        $at = strspn($php ^ $rust, "\0");

        return [
            'path' => '$',
            'php' => sprintf('mêmes valeurs, octets différents à l\'octet %d : %s', $at, self::cut(substr($php, $at))),
            'rust' => self::cut(substr($rust, $at)),
        ];
    }

    private static function show(mixed $value): string
    {
        return self::cut(json_encode($value, \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR));
    }

    private static function cut(string $text): string
    {
        return mb_strlen($text) > self::CUT ? mb_substr($text, 0, self::CUT) . '…' : $text;
    }
}
