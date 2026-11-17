<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Coverage;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * The state of a card in the engine's ledger (fiche 4.2) — a closed vocabulary of the plugin, read on its effects
 * alone (`EffectReading`): none, all, some or none of them executable in full.
 *
 * What a card PRINTS is said beside the state, never folded into it: a cost « - » (the card is not offered) or a power
 * « - » (kept out of every battle by a provisional restriction) is `CardCoverage::$costUnknown` / `$powerUnknown`.
 */
#[Draft]
enum CardState: string
{
    /** The artefact writes no effect: nothing for the engine to execute. */
    case NoEffect = 'sans_effet';
    /** Every effect executable in full. */
    case Whole = 'jouable_en_entier';
    /** At least one effect executable in full, at least one not. */
    case Partial = 'partielle';
    /** At least one effect, none executable in full. */
    case NotExecuted = 'non_executee';

    public static function of(int $effects, int $executable): self
    {
        return match (true) {
            0 === $effects => self::NoEffect,
            $executable === $effects => self::Whole,
            $executable > 0 => self::Partial,
            default => self::NotExecuted,
        };
    }
}
