<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast\Census;

/**
 * A line → the same line with what only ONE family reads blanked out, byte for byte, so that every offset stays the
 * raw line's: the terms between braces (read by `braces`), the parentheses (read by `parentheses`), the flavour text
 * and the quoted names (read by `flavour`). A reminder like `(You may spend this Unit…)` is the definition of a
 * keyword, not an instruction of the card: the verbs, targets and durations it prints are not counted as the card's.
 */
final class CensusLineMasker
{
    /** The shapes blanked, in order; each is read by its own family. */
    public const MASKED = [
        '/^\[Flavou?r[^\]]*\].*$/u',
        '/^\s*["“].*["”]\s*$/u',
        '/["“][^"”]+["”]/u',
        '/\{[^{}]*\}/u',
        '/\([^()]*\)/u',
    ];

    public static function mask(string $line): string
    {
        foreach (self::MASKED as $regex) {
            $line = (string) preg_replace_callback(
                $regex,
                static fn (array $match): string => str_repeat(' ', \strlen($match[0])),
                $line,
            );
        }

        return $line;
    }
}
