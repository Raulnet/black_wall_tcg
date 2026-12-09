<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

/**
 * What kind of effect a step skipped — cyberpunk E8/2.7 and E8/2.8, ADR 0692: the palier B plays every card, and each
 * effect that should have resolved is named in the step that skipped it, then counted by the measure (fiche 5.2).
 *
 * <a id="les-genres"></a>
 * Only what the gesture itself would have RESOLVED is named — the printed trigger of that gesture, or the text the
 * rules resolve as part of it; an effect that waits for another moment ({ATTACK}, {DEFEATED}, a static ability) is
 * the step of that moment's, never the card's entry:
 *
 * - `call` (11.14.1.4, 11.22.1) — the {CALL} effect of a Legend called by « Call a Legend »;
 * - `play` (11.24.1) — the {PLAY} trigger of a card played, « When you play this card » (a Unit, a Legend played to
 *   the field, a Gear);
 * - `program` (4.14) — the effect(s) of a Program, resolved between its payment and its trash;
 * - `equip` (11.9.4) — the bottom text of a Gear equipped, which its holder inherits from then on.
 *
 * The palier C resolves them, and a genre stops being skipped.
 */
enum SkippedGenre: string
{
    case Call = 'call';
    case Play = 'play';
    case Program = 'program';
    case Equip = 'equip';

    public function rule(): string
    {
        return match ($this) {
            self::Call => '11.14.1.4',
            self::Play => '11.24.1',
            self::Program => '4.14',
            self::Equip => '11.9.4',
        };
    }
}
