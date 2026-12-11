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
 * - `equip` (11.9.4) — the bottom text of a Gear equipped, which its holder inherits from then on;
 * - `attack` (11.25.2) — the {ATTACK} trigger of the attacker, pending when it is spent to declare the attack (E8/2.9);
 * - `fight` (11.4.2.2.1) — « when this Unit wins / loses a fight », of a Unit that fought and won or lost;
 * - `defeated` (11.23.2) — the {DEFEATED} trigger of a Unit or Legend defeated in a fight;
 * - `steal` (11.5.1.7) — « this Unit steals », once per steal, or once per Gig for « steals a Gig » (A162).
 *
 * The triggers written in words (E8/2.18, 10.17) name the moment of their event: `steal`, `fight`, `defeated`,
 * `attack`, `play` as above when another piece's line hears it (« when a friendly Unit steals »), and five more:
 *
 * - `spend` (3.6) — « when this Unit or Legend is spent », « a friendly equipped Unit or Legend »;
 * - `adjust` (6.4, 6.7) — « when a Rival adjusts or swaps 1 or more friendly Gigs »;
 * - `use` (11.28) — « when this Unit uses {Blocker} », E8/2.22;
 * - `start_of_turn` (8.6.2.2) — « At the start of your turn »;
 * - `end_of_turn` (8.16.1) — « At the end of your turn ».
 *
 * The four of the attack are read on the piece AND on each Gear equipped to it at that moment: a Gear's bottom text
 * is its holder's (11.9.4), so `{Attack}` printed on a Gear is its holder's {ATTACK}. The skipped effect names the card
 * that prints it.
 *
 * The palier C resolves them, and a genre stops being skipped.
 */
enum SkippedGenre: string
{
    case Call = 'call';
    case Play = 'play';
    case Program = 'program';
    case Equip = 'equip';
    case Attack = 'attack';
    case Fight = 'fight';
    case Defeated = 'defeated';
    case Steal = 'steal';
    case Spend = 'spend';
    case Adjust = 'adjust';
    case Use = 'use';
    case StartOfTurn = 'start_of_turn';
    case EndOfTurn = 'end_of_turn';

    public function rule(): string
    {
        return match ($this) {
            self::Call => '11.14.1.4',
            self::Play => '11.24.1',
            self::Program => '4.14',
            self::Equip => '11.9.4',
            self::Attack => '11.25.2',
            self::Fight => '11.4.2.2.1',
            self::Defeated => '11.23.2',
            self::Steal => '11.5.1.7',
            self::Spend => '3.6',
            self::Adjust => '6.4',
            self::Use => '11.28.3',
            self::StartOfTurn => '8.6.2.2',
            self::EndOfTurn => '8.16.1',
        };
    }
}
