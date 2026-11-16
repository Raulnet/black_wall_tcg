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
 * **The `[…]` spans of a line** (one-piece E4/0.2): the header ones one by one and as a combination, then those of
 * the body. A header span is filed under its printed form, its integer as `N` (`[DON!! xN]`), and read as its
 * {@see BracketVerdict}; a span that is neither a keyword of the dictionary nor a card name is REJECTED — it is what
 * the dictionary does not know yet. A combination is the header as printed, its separators kept (` `, `/`), each span
 * at the same normalisation and a card name as `[NAME]`.
 *
 * In the body, a keyword span is a RENVOI (`gains [Rush]`, `with a [Trigger]`, `this card's [Main] effect`), a name
 * span is a name selector (⚖️ E4-6): both are filed, a card name under its own form, so that the distinct names the
 * corpus cites can be counted.
 */
final readonly class BracketReader implements CensusReader
{
    public function __construct(private CensusBrackets $brackets)
    {
    }

    public function read(CensusLine $line, CensusTallies $tallies, CensusCoverage $coverage): void
    {
        foreach ($line->headers as [$span, $offset]) {
            $verdict = $this->brackets->classify($span);
            $this->tally($tallies, CensusFamily::Headers, CensusForm::normalize($span), $line->card, $verdict);
            $coverage->mark($offset, \strlen($span));
        }
        if ($line->headers !== []) {
            $tallies->file(
                CensusFamily::HeaderCombinations,
                CensusForm::normalize($line->headerForm(), $this->brackets),
                $line->card,
                (string) \count($line->headers) . ' crochet(s)',
            );
        }
        preg_match_all(CensusForm::BRACKET, $line->prose, $spans, \PREG_OFFSET_CAPTURE, $line->bodyStart);
        foreach ($spans[0] as [$span, $offset]) {
            $verdict = $this->brackets->classify($span);
            $form = $verdict->class === BracketVerdict::KEYWORD ? CensusForm::normalize($span) : $span;
            $this->tally($tallies, CensusFamily::InlineBrackets, $form, $line->card, $verdict);
            $coverage->mark($offset, \strlen($span));
        }
    }

    private function tally(
        CensusTallies $tallies,
        CensusFamily $family,
        string $form,
        string $card,
        BracketVerdict $verdict,
    ): void {
        if ($verdict->class === BracketVerdict::UNKNOWN) {
            $tallies->reject($family, $form, $card, $verdict->label());
        } else {
            $tallies->file($family, $form, $card, $verdict->label());
        }
    }
}
