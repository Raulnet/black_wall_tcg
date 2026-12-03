<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast\Census;

/**
 * The few text operations the census shares: how a printed form becomes a label, how a line splits into words and
 * into clauses. Pure functions — the same line always gives the same answer.
 */
final class CensusText
{
    /** A word of the text: letters, digits and the marks that live inside one (`bottom-deck`, `Rival's`, `5+`). */
    public const WORD = '/[\p{L}\p{N}][\p{L}\p{N}\'’+\-]*|€\$|☆|\/\//u';

    /**
     * A printed form → its label: the typographic apostrophe read as `'`, spaces collapsed, every number written `N`
     * (a die keeps its `d20`), the closing punctuation dropped, and the words lower-cased — except the upper-case tags
     * (`ARASAKA`, `AI`), written `TAG`: they are the card's classifications, and a form per tag would hide the shape.
     */
    public static function normalize(string $text): string
    {
        $text = str_replace('’', "'", trim((string) preg_replace('/\s+/u', ' ', $text)));
        $text = (string) preg_replace('/(?<!\p{L})\d+/u', 'N', $text);
        $text = (string) preg_replace_callback(
            '/[\p{L}][\p{L}\'\-]*/u',
            static fn (array $word): string => match (true) {
                $word[0] === 'N' => 'N',
                preg_match('/^\p{Lu}{2,}$/u', $word[0]) === 1 => 'TAG',
                default => mb_strtolower($word[0]),
            },
            $text,
        );

        return rtrim($text, ' ,.:;');
    }

    /**
     * The clauses of a line: its sentences, cut after a full stop, and the options a `//` separates. The text is the
     * MASKED line, so a parenthesis never cuts (nor counts as) a clause; a line made only of flavour or of a reminder
     * has none.
     *
     * @return list<string>
     */
    public static function clauses(string $masked): array
    {
        $parts = preg_split('/(?<=\.)\s+|\/\//u', $masked) ?: [];

        return array_values(array_filter(
            array_map('trim', $parts),
            static fn (string $part): bool => preg_match('/\p{L}/u', $part) === 1,
        ));
    }

    /** @return list<array{string, int}> each word of the line with its byte offset */
    public static function words(string $line): array
    {
        preg_match_all(self::WORD, $line, $matches, \PREG_OFFSET_CAPTURE);

        return array_map(static fn (array $word): array => [$word[0], $word[1]], $matches[0]);
    }
}
