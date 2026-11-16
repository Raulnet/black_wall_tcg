<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Census\Reader;

use App\Plugin\OnePieceCardGame\Ast\Census\CensusBrackets;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusCoverage;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusFamily;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusForm;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusLine;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusTallies;

/**
 * **The activation cost: what precedes the colon of an effect** (one-piece E4/0.2, rules 8.3.1, 8.3.1.5, 8.3.1.6).
 *
 * The colon is the first `:` of the line's body that lies outside every `[…]` (the mask hides `[Activate: Main]`) and
 * every parenthesis, followed by some text on the same line, and not the colon of `choose one:` (a choice, whose
 * options are the next lines). The cost is the body up to it, its parentheses removed, filed whole and normalised —
 * the form is the cost entire, so a dictionary of costs knows how many shapes it must read.
 *
 * Read as: `optionnel` (it says `you may`, 8.3.1.4), `DON!! −N`, `symbole DON!!` (a circled digit), `conditionné` (it
 * opens with `If`/`When`), several of these joined by `+`. A cost that is none of these is REJECTED: the census found
 * a colon and could not say what precedes it is a cost.
 */
final readonly class CostReader implements CensusReader
{
    private const KINDS = [
        'conditionné' => '/^(?:If|When)\b/u',
        'optionnel' => '/\b[Yy]ou may\b/u',
        'DON!! −N' => '/DON!!\s*[\x{2212}\x{FF0D}\x{2013}-]\s*\d+/u',
        'symbole DON!!' => '/[\x{2460}-\x{2473}\x{2780}-\x{2789}]/u',
    ];

    public function __construct(private CensusBrackets $brackets)
    {
    }

    public function read(CensusLine $line, CensusTallies $tallies, CensusCoverage $coverage): void
    {
        $colon = self::colon($line);
        if ($colon === null) {
            return;
        }
        $cost = trim((string) preg_replace('/\([^()]*\)/u', ' ', substr(
            $line->prose,
            $line->bodyStart,
            $colon - $line->bodyStart,
        )));
        if ($cost === '') {
            return;
        }
        $kinds = array_keys(array_filter(self::KINDS, static fn (string $p): bool => preg_match($p, $cost) === 1));
        $form = CensusForm::normalize($cost, $this->brackets);
        $kinds === []
            ? $tallies->reject(CensusFamily::Costs, $form, $line->card)
            : $tallies->file(CensusFamily::Costs, $form, $line->card, implode('+', $kinds));
        $tallies->file(CensusFamily::Connectors, ': (coût)', $line->card, 'coût');
        $coverage->mark($colon, 1);
    }

    /** The byte of the cost colon of a line, or `null` when its body has none. */
    public static function colon(CensusLine $line): ?int
    {
        $depth = 0;
        for ($byte = $line->bodyStart; $byte < \strlen($line->masked); ++$byte) {
            $char = $line->masked[$byte];
            $depth += $char === '(' ? 1 : ($char === ')' ? -1 : 0);
            if ($char !== ':' || $depth > 0) {
                continue;
            }
            $before = rtrim(substr($line->prose, 0, $byte));
            if (trim(substr($line->prose, $byte + 1)) === '' || preg_match('/choose one$/i', $before) === 1) {
                return null;
            }

            return $byte;
        }

        return null;
    }
}
