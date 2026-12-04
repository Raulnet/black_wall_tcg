<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast\Grammar;

use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstVocabulary;

/**
 * **A grammar template → the slots of a phrase** (cyberpunk E2/2.1). A template is a word order, never a word of the
 * game: `@draw` stands for every printed form of the verb `draw` in the `verbs` vocabulary, and a slot in braces for
 * what the readers fill —
 *
 * | slot | reads |
 * |---|---|
 * | `{A}` `{T}` `{O}` `{X}` `{S}` `{D}` | a noun phrase (actor, target, object, source, subject, description) |
 * | `{L}` | a quantity, on the left of a comparison |
 * | `{Q}` `{R}` | a quantity |
 * | `{N}` `{M}` | a number |
 * | `{P}` | a signed number (`+2`, `-4`) |
 * | `{C}` | a number, signed or not (`-1 €$`, `1 €$`) |
 * | `{K}` | a term between braces |
 * | `{Z}` `{Y}` | a zone of the `zones` vocabulary, or two in alternative |
 * | `{G}` | a form of the `comparisons` vocabulary |
 * | `{H}` | a property of the `filters` vocabulary |
 * | `{W}` | a name between straight quotes |
 *
 * The match is case-insensitive and whole. Where two phrases meet, every split at a word boundary is a candidate:
 * the caller reads each, shortest first phrase first, and keeps the first whose every slot reads.
 */
final class TemplateMatcher
{
    /** The slots that hold a phrase of free length. */
    private const PHRASES = ['A', 'T', 'O', 'X', 'S', 'D', 'L', 'Q', 'R'];

    /** @var array<string, string> template → compiled pattern, phrase slots marked `§X§` */
    private array $compiled = [];

    public function __construct(private readonly CyberpunkAstVocabulary $vocabulary)
    {
    }

    /**
     * @return list<array<string, string>> the slot candidates; none when the template does not match
     */
    public function match(string $template, string $text): array
    {
        $pattern = $this->compile($template);
        $lazy = self::slots(self::fill($pattern, []), $text);
        if ($lazy === null) {
            return [];
        }
        $candidates = [$lazy];
        preg_match_all('/§([A-Z])§/', $pattern, $phrases);
        if (\count($phrases[1]) > 1) {
            $first = $phrases[1][0];
            preg_match(self::fill($pattern, []), $text, $offsets, \PREG_OFFSET_CAPTURE);
            $words = explode(' ', substr($text, (int) ($offsets[$first][1] ?? 0)));
            for ($n = 2; $n <= \count($words); ++$n) {
                $length = mb_strlen(implode(' ', \array_slice($words, 0, $n)));
                $slots = self::slots(self::fill($pattern, [$first => $length]), $text);
                if ($slots !== null && !\in_array($slots, $candidates, true)) {
                    $candidates[] = $slots;
                }
            }
        }
        $greedy = self::slots(str_replace('.+?)', '.+)', self::fill($pattern, [])), $text);
        if ($greedy !== null && !\in_array($greedy, $candidates, true)) {
            $candidates[] = $greedy;
        }

        return $candidates;
    }

    /** @return array<string, string>|null */
    private static function slots(string $pattern, string $text): ?array
    {
        if (preg_match($pattern, $text, $m) !== 1) {
            return null;
        }

        return array_filter($m, static fn (int|string $key): bool => \is_string($key), \ARRAY_FILTER_USE_KEY);
    }

    /** @param array<string, int> $lengths a fixed length for some phrase slots; the others are lazy */
    private static function fill(string $pattern, array $lengths): string
    {
        return (string) preg_replace_callback(
            '/§([A-Z])§/',
            static fn (array $m): string => isset($lengths[$m[1]]) ? '.{'.$lengths[$m[1]].'}' : '.+?',
            $pattern,
        );
    }

    private function compile(string $template): string
    {
        if (isset($this->compiled[$template])) {
            return $this->compiled[$template];
        }
        $zone = $this->vocabulary->alternation('zones');
        $zones = '(?:your |their |its owner\'s )?'.$zone.'(?: or '.$zone.')?';
        $pattern = preg_replace_callback(
            '/@([a-z_]+)|\{([A-Z])\}/',
            fn (array $m): string => !isset($m[2])
                ? $this->vocabulary->alternation('verbs', $m[1])
                : match ($m[2]) {
                    'N', 'M' => '(?<'.$m[2].'>\d+)',
                    'P' => '(?<P>[+-]\d+)',
                    'C' => '(?<C>[+-]?\d+)',
                    'K' => '(?<K>\{[^{}]+\}:?)',
                    'Z', 'Y' => '(?<'.$m[2].'>'.$zones.')',
                    'G' => '(?<G>'.$this->vocabulary->alternation('comparisons').')',
                    'H' => '(?<H>'.$this->vocabulary->alternation('filters:property').')',
                    'W' => '"(?<W>[^"]+)"',
                    default => \in_array($m[2], self::PHRASES, true) ? '(?<'.$m[2].'>§'.$m[2].'§)' : '(?!)',
                },
            $template,
        );

        return $this->compiled[$template] = '/^'.$pattern.'$/iu';
    }
}
