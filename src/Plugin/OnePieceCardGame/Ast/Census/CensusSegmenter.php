<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Census;

/**
 * **A card section → its lines, each with its header** (one-piece E4/0.2). Pure.
 *
 * A line is what the list prints between two `<br>` (2.8.3: the text applies from top to bottom). **One cut more**: a
 * closing parenthesis glued to an opening bracket (`…the attack.)[DON!! x2] [When Attacking]`, `EB01-006`) starts a new
 * line — the source lost a `<br>` there, and every other printing of the number has it. The census counts those cuts.
 *
 * The header of a line is the run of `[…]` spans it opens with, separated by spaces or a `/`, as long as each span is
 * NOT a card name: `[Monkey.D.Luffy] gains…` would open a sentence, not an effect. A span that is neither a keyword nor
 * a name (`[Rush: Character]` when the dictionary has no English form for it) is still read as a header — and filed as
 * unknown by the header family, so it is seen.
 */
final readonly class CensusSegmenter
{
    private const GLUE = '/\)(?=\s*\[)/u';
    private const SPANS = '/\[[^\[\]\n]*\]|\{[^{}\n]*\}|"[^"\n]*"|<[^<>\n]*>|＜[^＜＞\n]*＞/u';
    private const HEADER_SPAN = '/\G\s*(?:\/\s*)?(\[[^\[\]\n]*\])/u';

    public function __construct(private CensusBrackets $brackets)
    {
    }

    /**
     * @return list<CensusLine>
     */
    public function lines(string $card, string $section, string $text): array
    {
        $lines = [];
        $previous = null;
        foreach (explode("\n", $text) as $printed) {
            $parts = preg_split(self::GLUE, $printed, -1);
            $parts = $parts === false ? [$printed] : $parts;
            foreach ($parts as $index => $part) {
                $raw = $index < \count($parts) - 1 ? $part . ')' : $part;
                if (trim($raw) === '') {
                    continue;
                }
                $lines[] = $this->line($card, $section, $raw, $previous, $index > 0);
                $previous = $raw;
            }
        }

        return $lines;
    }

    private function line(string $card, string $section, string $raw, ?string $previous, bool $glued): CensusLine
    {
        $headers = [];
        $offset = 0;
        while (preg_match(self::HEADER_SPAN, $raw, $match, \PREG_OFFSET_CAPTURE, $offset) === 1) {
            if ($this->brackets->classify($match[1][0])->isName()) {
                break;
            }
            $headers[] = [$match[1][0], $match[1][1]];
            $offset = $match[0][1] + \strlen($match[0][0]);
        }

        preg_match_all(self::SPANS, $raw, $found, \PREG_OFFSET_CAPTURE);
        $spans = array_map(static fn (array $m): array => [$m[1], $m[1] + \strlen($m[0]) - 1], $found[0]);

        $prose = (string) preg_replace_callback(
            '/\([^()\n]*\)/u',
            static fn (array $m): string => self::inside($spans, $m[0][1])
                ? $m[0][0]
                : str_repeat(' ', \strlen($m[0][0])),
            $raw,
            -1,
            $count,
            \PREG_OFFSET_CAPTURE,
        );

        return new CensusLine(
            $card,
            $section,
            $raw,
            $prose,
            CensusForm::mask($prose),
            $headers,
            $offset,
            $previous,
            $glued,
            $spans,
        );
    }

    /**
     * @param list<array{0: int, 1: int}> $spans
     */
    private static function inside(array $spans, int $byte): bool
    {
        foreach ($spans as [$start, $end]) {
            if ($byte > $start && $byte < $end) {
                return true;
            }
        }

        return false;
    }
}
