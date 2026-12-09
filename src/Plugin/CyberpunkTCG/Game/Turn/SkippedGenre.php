<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

/**
 * What kind of effect a step skipped — cyberpunk E8/2.7, ADR 0692: the palier B plays every card, and each effect that
 * should have resolved is named in the step that skipped it, then counted by the measure (fiche 5.2).
 *
 * - `call` (11.14.1.4, 11.22.1) — the {CALL} effect of a Legend called by « Call a Legend ».
 *
 * Fiche 2.8 adds the genres of a card played (a Program's text, 4.14; the text of a Unit, a Gear, a Legend played), one
 * case per genre with its rule; the palier C resolves them, and the genre stops being skipped.
 */
enum SkippedGenre: string
{
    case Call = 'call';

    public function rule(): string
    {
        return match ($this) {
            self::Call => '11.14.1.4',
        };
    }
}
