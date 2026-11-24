<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Resources;

use PHPUnit\Framework\TestCase;

/**
 * **No readable text written in the One Piece board** (one-piece E6/4.2.1, ADR 0370): every word the game page shows
 * comes from the `onepiece_board` pool, in the language of the request.
 *
 * Held on the files themselves. In the game template, once its Twig is set aside, no text node and no `aria-label`,
 * `title`, `alt` or `placeholder` carries a word. In the board's JS modules, every string literal — the pieces of a
 * template literal between its `${…}` — is read by a small tokenizer (comments and regular expressions skipped):
 * markup carries no word between its tags nor in those attributes, and a literal without markup is never prose (a
 * capital followed by lower case, two words, or a word next to a `${…}`). What stays allowed is what is not a text: `data-*` values, classes,
 * identifiers, keys of the pool, a single character (`R`, `?`, `#`, `×`).
 *
 * The guard is proved to bite on a sample, so that a tokenizer gone blind cannot pass in silence.
 */
final class OnePieceBoardHardcodedTextTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../../../../';
    private const string TEMPLATE = 'templates/session/one_piece/play.html.twig';
    private const string JS = 'public/js/session-onepiece/';
    private const string READABLE = '(aria-label|title|alt|placeholder)="([^"]*)"';
    private const string WORD = '/\p{L}{2,}/u';

    public function test_the_game_template_writes_no_readable_text(): void
    {
        self::assertSame([], self::templateTexts(self::read(self::TEMPLATE)));
    }

    public function test_the_board_modules_write_no_readable_text(): void
    {
        $files = glob(self::ROOT . self::JS . '*.js') ?: [];
        self::assertGreaterThanOrEqual(5, \count($files), 'the five modules of the board');
        $found = [];
        foreach ($files as $file) {
            foreach (self::literals((string) file_get_contents($file)) as $literal) {
                if (self::isText($literal)) {
                    $found[] = basename($file) . ': ' . $literal;
                }
            }
        }

        self::assertSame([], $found);
    }

    public function test_the_guard_bites(): void
    {
        $js = <<<'JS'
            // 'A comment, skipped'
            const re = /[&<>"']/g;
            const ok = `<div class="op-zone ${kind}" data-zone="${kind}">${t.html('zone.deck')}</div>`;
            const a = `<p class="op-side__q">Game over.</p>`;
            const b = '<span aria-label="Waiting"></span>';
            const c = 'You';
            const d = `${n} cards ${`nested ${'Opponent'}`}`;
            const e = ' is-theirs';
            JS;
        $texts = array_values(array_filter(self::literals($js), self::isText(...)));

        self::assertSame(['<p class="op-side__q">Game over.</p>', '<span aria-label="Waiting"></span>', 'You',
            'Opponent', "nested \0", "\0 cards \0"], $texts);
        self::assertSame(['Board', 'Hello'], self::templateTexts(
            '{# a comment #}<p title="{{ x }}">{{ y }}</p><b>Hello</b><a title="Board">R</a>',
        ));
    }

    /** @return list<string> the readable texts of a Twig template, its Twig set aside */
    private static function templateTexts(string $source): array
    {
        $html = (string) preg_replace(['/\{#.*?#\}/s', '/\{%.*?%\}/s', '/\{\{.*?\}\}/s'], "\0", $source);
        preg_match_all('/' . self::READABLE . '/', $html, $attributes);
        preg_match_all('/>([^<]*)</', $html, $nodes);

        return array_values(array_map('trim', array_filter(
            [...$attributes[2], ...$nodes[1]],
            static fn (string $text): bool => 1 === preg_match(self::WORD, $text),
        )));
    }

    /** Whether a string literal (its `${…}` replaced by NUL) carries a readable text. */
    private static function isText(string $literal): bool
    {
        preg_match_all('/' . self::READABLE . '/', $literal, $attributes);
        foreach ($attributes[2] as $value) {
            if (1 === preg_match(self::WORD, $value)) {
                return true;
            }
        }
        $markup = 1 === preg_match('/[<>]|="/', $literal);
        $rest = (string) preg_replace(['/[\w-]+="[^"]*"?/', '/<[^>]*>/', '/^[^<]*>/', '/<[^>]*$/'], ' ', $literal);
        if ($markup) {
            return 1 === preg_match(self::WORD, $rest);
        }
        $rest = (string) preg_replace('/[a-z0-9]+(?:[-_.]+[a-z0-9]+)+|--[\w-]+/', ' ', $rest);

        return 1 === preg_match('/\p{Lu}\p{Ll}|\p{Lu}{2,}|\p{L}{2,}\s+(\p{L}{2,}|\x00)|\x00\s+\p{L}{2,}/u', $rest);
    }

    /**
     * The string literals of a JS source, comments and regular expressions skipped; a template literal gives one piece
     * per literal, each `${…}` replaced by NUL in it, and the literals inside a `${…}` are read too.
     *
     * @return list<string>
     */
    private static function literals(string $source): array
    {
        $out = [];
        /** @var list<array{string, int, string}> $stack a template literal and its text, or code and its braces */
        $stack = [['code', 0, '']];
        $previous = '';
        $length = \strlen($source);
        for ($i = 0; $i < $length; ++$i) {
            $top = \count($stack) - 1;
            if ('tpl' !== $stack[$top][0]) {
                $i = self::code($source, $i, $stack, $out, $previous);
                continue;
            }
            $c = $source[$i];
            if ('`' === $c) {
                $closed = array_pop($stack);
                $out[] = null === $closed ? '' : $closed[2];
                $previous = ')';
            } elseif ('$' === $c && '{' === ($source[$i + 1] ?? '')) {
                $stack[$top][2] .= "\0";
                ++$i;
                $stack[] = ['code', 0, ''];
                $previous = '(';
            } else {
                $stack[$top][2] .= '\\' === $c ? $c . ($source[++$i] ?? '') : $c;
            }
        }

        return array_values(array_filter($out, static fn (string $piece): bool => '' !== $piece));
    }

    /**
     * One step in code: a comment, a quoted string, a regular expression, a template literal or a brace.
     *
     * @param list<array{string, int, string}> $stack
     * @param list<string>                     $out
     *
     * @param-out list<array{string, int, string}> $stack
     * @param-out list<string>                     $out
     */
    private static function code(string $s, int $i, array &$stack, array &$out, string &$previous): int
    {
        $c = $s[$i];
        $next = $s[$i + 1] ?? '';
        $top = \count($stack) - 1;
        if ('/' === $c && ('/' === $next || '*' === $next)) {
            $end = '/' === $next ? strpos($s, "\n", $i) : strpos($s, '*/', $i + 2);

            return false === $end ? \strlen($s) : $end + ('/' === $next ? 0 : 1);
        }
        if ('"' === $c || "'" === $c || ('/' === $c && str_contains('(,=:[!&|?{};+-*%<>~^', $previous ?: '('))) {
            $end = self::closing($s, $i, $c);
            if ('/' !== $c) {
                $out[] = substr($s, $i + 1, $end - $i - 1);
            }
            $previous = ')';

            return $end;
        }
        if ('`' === $c) {
            $stack[] = ['tpl', 0, ''];
        } elseif ('{' === $c) {
            $stack[$top] = [$stack[$top][0], $stack[$top][1] + 1, $stack[$top][2]];
        } elseif ('}' === $c && 0 === $stack[$top][1] && $top > 0) {
            array_pop($stack);
        } elseif ('}' === $c) {
            $stack[$top] = [$stack[$top][0], $stack[$top][1] - 1, $stack[$top][2]];
        }
        if (!ctype_space($c)) {
            $previous = ctype_alnum($c) || '_' === $c || '$' === $c ? 'a' : $c;
        }

        return $i;
    }

    /** Where a quoted string or a regular expression opened at `$i` closes; a `[…]` class may hold its delimiter. */
    private static function closing(string $s, int $i, string $delimiter): int
    {
        $end = $i + 1;
        $class = false;
        while ($end < \strlen($s) && ($s[$end] !== $delimiter || $class)) {
            if ('/' === $delimiter) {
                $class = '[' === $s[$end] || ($class && ']' !== $s[$end]);
            }
            $end += '\\' === $s[$end] ? 2 : 1;
        }

        return $end;
    }

    private static function read(string $path): string
    {
        $source = file_get_contents(self::ROOT . $path);
        self::assertIsString($source, $path);

        return $source;
    }
}
