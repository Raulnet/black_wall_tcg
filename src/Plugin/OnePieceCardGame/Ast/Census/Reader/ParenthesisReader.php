<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Census\Reader;

use App\Plugin\OnePieceCardGame\Ast\Census\BracketVerdict;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusBrackets;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusCoverage;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusFamily;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusForm;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusLine;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusTallies;

/**
 * **The parentheses of a line, and what they follow** (one-piece E4/0.2, ⚖️ E4-5, rules 2.8.4.1 and 2.8.4.2).
 *
 * A parenthesis is filed under its text, normalised, and read by what PRECEDES it — the text before it on its line,
 * or the previous line when it opens its own line, a final `.` set aside. A DON!! symbol must END that text; a
 * keyword is the LAST `[…]` span of it, read `(à distance)` when words separate them — and then only when the
 * parenthesis opens a sentence of its own (`gains [Rush] during this turn. (This card can attack…)`), never inside one
 * (`Draw card(s)`):
 *
 * - `note du mot-clef <id>` when that is a `[…]` keyword of the dictionary, or `DON!! −N` (`don_minus_x`);
 * - `note d'un symbole de DON!! (hors dictionnaire)` when that is a circled digit — the dictionary has no entry for
 *   the symbol, so ⚖️ E4-5 makes it a gap to read, and the census says so by a reading of its own;
 * - `note d'un crochet hors dictionnaire` when that is a `[…]` span the dictionary does not declare (`[Unblockable]`);
 * - anything else is REJECTED: a parenthesis that is the note of no keyword (`card(s)`).
 *
 * A parenthesis INSIDE a `[…]` span is part of a card name (`[Mr.3(Galdino)]`) and is not read here.
 */
final readonly class ParenthesisReader implements CensusReader
{
    private const PARENTHESIS = '/\(([^()\n]*)\)/u';

    public function __construct(private CensusBrackets $brackets)
    {
    }

    public function read(CensusLine $line, CensusTallies $tallies, CensusCoverage $coverage): void
    {
        preg_match_all(self::PARENTHESIS, $line->raw, $found, \PREG_OFFSET_CAPTURE);
        foreach ($found[0] as $index => [$text, $offset]) {
            if ($line->inSpan($offset)) {
                continue;
            }
            $before = rtrim(substr($line->raw, 0, $offset));
            $opensLine = $before === '';
            if ($opensLine && $line->previous !== null) {
                $before = rtrim($line->previous);
            }
            $reading = $this->reading(rtrim($before, '. '), $opensLine || str_ends_with($before, '.'));
            $form = '(' . CensusForm::normalize($found[1][$index][0], $this->brackets) . ')';
            $reading === null
                ? $tallies->reject(CensusFamily::Parentheses, $form, $line->card, 'ne suit aucun mot-clef')
                : $tallies->file(CensusFamily::Parentheses, $form, $line->card, $reading);
            $coverage->mark($offset, \strlen($text));
        }
    }

    private function reading(string $before, bool $sentenceEnded): ?string
    {
        if (preg_match('/DON!!\s*[\x{2212}\x{FF0D}\x{2013}-]\s*\d+$/u', $before) === 1) {
            return 'note du mot-clef don_minus_x';
        }
        if (preg_match('/[\x{2460}-\x{2473}\x{2780}-\x{2789}]$/u', $before) === 1) {
            return 'note d\'un symbole de DON!! (hors dictionnaire)';
        }
        if (preg_match_all('/\[[^\[\]\n]*\]/u', $before, $spans) === 0) {
            return null;
        }
        $last = $spans[0][\count($spans[0]) - 1];
        $distant = !str_ends_with($before, $last) ? ' (à distance)' : '';
        if ($distant !== '' && !$sentenceEnded) {
            return null;
        }
        $verdict = $this->brackets->classify($last);

        return match ($verdict->class) {
            BracketVerdict::KEYWORD => 'note du mot-clef ' . $verdict->id . $distant,
            BracketVerdict::UNKNOWN => 'note d\'un crochet hors dictionnaire ' . $last . $distant,
            default => null,
        };
    }
}
