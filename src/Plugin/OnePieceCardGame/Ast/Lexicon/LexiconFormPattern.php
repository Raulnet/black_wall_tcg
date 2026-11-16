<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Lexicon;

/**
 * **The reference reading of the notation: a form compiled to the PCRE that matches what the cards print**
 * (one-piece E4/1.4, `document/ast/lexicon.md#notation`). Pure, and it reads no card: it is how the lexicon test holds
 * the `read` folds and verifies that each form's cards print it, and how the measurement tiles a text. The lexer
 * (E4/2.1) may compile the same notation its own way; what it may not do is read it differently.
 *
 * - a literal is quoted, each character that opens a group of an `equivalents` fold standing for its whole group;
 * - a space is any run of white space (and the no-break space the `equivalents` fold names);
 * - a variable is its kind's pattern ({@see LexiconVariable}); a `gap` is the ONLY capturing group, so that what it
 *   spans can be read by the grammar it names;
 * - `sentence_case`: a form whose first character is a lowercase letter also matches it capitalised;
 * - `marker`: for an entry of the fold's dictionaries, one of its markers and a space may precede the form;
 * - a form that starts (ends) with a letter or a digit does not start (end) inside a word.
 *
 * Every word of a language comes from its file: no word is written here.
 */
final class LexiconFormPattern
{
    private const WORD = '[\p{L}\p{N}]';

    public static function compile(LexiconForm $form, LexiconTable $table, LexiconEntry $entry): string
    {
        $equivalents = self::equivalents($table);
        $body = '';
        foreach ($form->segments($table->variableNames()) as $index => $segment) {
            $body .= match (true) {
                $segment->space => self::space($equivalents),
                $segment->variable !== null => self::variable($table->variables[$segment->variable]),
                default => self::literal($segment->text, $equivalents, $index === 0 && self::sentenceCase($table)),
            };
        }
        $first = mb_substr($form->text, 0, 1);
        $last = mb_substr($form->text, -1);
        $starts = preg_match('/^' . self::WORD . '$/u', $first) === 1 || str_starts_with($form->text, '{');
        $ends = preg_match('/^' . self::WORD . '$/u', $last) === 1 || str_ends_with($form->text, '}');

        return '/' . ($starts ? '(?<!' . self::WORD . ')' : '') . self::affix($table, $entry, $equivalents, 'markers')
            . $body . self::affix($table, $entry, $equivalents, 'suffixes') . ($ends ? '(?!' . self::WORD . ')' : '')
            . '/u';
    }

    /** Whether the table declares the `read` fold `sentence_case`. */
    private static function sentenceCase(LexiconTable $table): bool
    {
        foreach ($table->folds as $fold) {
            if ($fold->kind === 'read' && $fold->id === 'sentence_case') {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, list<string>> canonical character => the characters that read as it */
    private static function equivalents(LexiconTable $table): array
    {
        $map = [];
        foreach ($table->folds as $fold) {
            foreach ($fold->everywhere() ? $fold->equivalents : [] as $group) {
                $map[$group[0]] = $group;
            }
        }

        return $map;
    }

    /** @param array<string, list<string>> $equivalents */
    private static function literal(string $text, array $equivalents, bool $sentenceCase): string
    {
        $pattern = '';
        foreach (mb_str_split($text) as $position => $character) {
            $lower = $position === 0 && $sentenceCase && mb_strtolower($character) === $character
                && mb_strtoupper($character) !== $character;
            $pattern .= match (true) {
                $lower => '[' . $character . mb_strtoupper($character) . ']',
                isset($equivalents[$character]) => self::group($equivalents[$character]),
                default => preg_quote($character, '/'),
            };
        }

        return $pattern;
    }

    /** @param list<string> $group */
    private static function group(array $group): string
    {
        return '(?:' . implode('|', array_map(static fn (string $c): string => preg_quote($c, '/'), $group)) . ')';
    }

    /** @param array<string, list<string>> $equivalents */
    private static function space(array $equivalents): string
    {
        return isset($equivalents[' ']) ? '(?:\s|' . self::group($equivalents[' ']) . ')+' : '\s+';
    }

    private static function variable(LexiconVariable $variable): string
    {
        $quote = static fn (string $text): string => preg_quote($text, '/');

        return match ($variable->kind) {
            'integer' => '\d+',
            'words' => '(?:' . implode('|', array_map($quote, $variable->words)) . ')',
            'gap' => '([^.,:;\n]+?)',
            default => '(?:' . implode('|', array_map(
                static fn (string $open, string $close): string => $quote($open) . '[^' . $quote($close) . '\n]*'
                    . $quote($close),
                $variable->open,
                $variable->close,
            )) . ')',
        };
    }

    /**
     * The optional words a `read` fold lets precede (`markers`: `may` and a space) or follow (`suffixes`: `'s`) a form
     * of the fold's dictionaries.
     *
     * @param array<string, list<string>> $equivalents
     * @param 'markers'|'suffixes'        $side
     */
    private static function affix(LexiconTable $table, LexiconEntry $entry, array $equivalents, string $side): string
    {
        $words = [];
        foreach ($table->folds as $fold) {
            if ($fold->kind === 'read' && \in_array($entry->dictionary, $fold->dictionaries, true)) {
                array_push($words, ...$fold->{$side});
            }
        }
        if ($words === []) {
            return '';
        }
        $alternatives = implode('|', array_map(
            static fn (string $word): string => self::literal($word, $equivalents, $side === 'markers'),
            $words,
        ));

        return $side === 'markers'
            ? '(?:(?:' . $alternatives . ')' . self::space($equivalents) . ')?'
            : '(?:' . $alternatives . ')?';
    }
}
