<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

/**
 * The closed vocabulary of the moves a step serves (one-piece E5/4.6, ADR 0365 point 2) — opened by what the setup and
 * the mulligan need, then the start of a turn (E5/4.8), its end (E5/4.9) and the attack (E5/4.13), which the block
 * reuses (E5/4.14), the Counter (E5/4.15), the Damage step (E5/4.16), the end of the game (E5/4.28) and the effect
 * that opens and resolves (E5/4.19), the answer to an effect that asks (E5/4.23), the cards an effect moves (E5/4.20), the values and the
 * states an effect poses (E5/4.21); each task of a game action adds its
 * own cases.
 *
 * | Case | Fields | What it says |
 * |---|---|---|
 * | `move` | `card`, `from: {seat, zone}`, `to: {seat, zone}`, `faceDown` | a card changes zone (`revealed`: E5/4.12) |
 * | | | — `position` (`top`, `bottom`) for an arrival in a deck or a Life, `rested: true` for a card placed |
 * | | | rested, each written only then (E5/4.20, [`EffectCards`](EffectCards.php)) |
 * | `shuffle` | `seat`, `zone` | a pile is shuffled |
 * | `designate` | `seat` | the draw names who chooses the turn order (5.2.1.4) |
 * | `turn_order` | `first` | the seat that plays first is announced (5.2.1.5) |
 * | `turn_start` | `turn`, `seat`, `extra` | a turn begins — `extra: true`, written only when true, a turn taken |
 * | | | after the seat's own (E5/4.28) |
 * | `phase` | `phase` | the phase changes |
 * | `don` | `seat`, `count`, `from`, `to`, `card` | `count` DON!! change place or state (E5/4.8) |
 * | `ready` | `seat`, `cards` | these cards of the field are set active, in one batch (6.2.4) |
 * | `no_draw` | `seat` | the Draw phase is skipped — the first turn of the first player (6.3.1) |
 * | `expire` | `seat`, `cards`, `modifies` | `seat`'s effects that modify `modifies` end on these cards of the field, |
 * | | | in one batch — every duration (`EffectDuration`), `player` and `cards: []` for an effect on a player, |
 * | | | `once_per_turn` for the `[Once Per Turn]` used this turn (E5/4.21) |
 * | `rest` | `seat`, `cards` | these cards of the field are rested, in one batch — the attacker (7.1.1.1, E5/4.13), |
 * | | | the blocker (7.1.2.2, E5/4.14) |
 * | `attack` | `attacker`, `target` | the attack aims at this card, both public (7.1.1.2, E5/4.13) — or the blocker |
 * | | | that takes its place (7.1.2.2, E5/4.14) |
 * | `power` | `seat`, `card`, `amount`, `until` | `card` gains `amount` power until `until` — a Counter (7.1.3.1.1, |
 * | | | E5/4.15), an effect in progress posed (E5/4.21), `set` instead of `amount` for a base power set (4.9.2.1) |
 * | `clash` | `attacker`, `target`, `attack`, `defense`, `won` | the two powers compared at the Damage step, read on |
 * | | | the state before it, and whether the attack passes (7.1.4, E5/4.16) |
 * | `game_over` | `result`, `winner`, `causes` | the game ends, `outcome` copied: `victory`, `double_defeat`, `draw`; |
 * | | | one cause per seat, null for the winner (1.2, 9.2.1, E5/4.28) — the last move of its rank |
 * | `effect` | `seat`, `card`, `effect`, `window`, `outcome` | the card sees its effect opened by `window` |
 * | | | (`EffectWindow`); `outcome` `executed`, `skipped` (with `cause`, `missing`) or `not_activated`, read in |
 * | | | `resolution.outcomes`, null while it waits for its cost (8.6, E5/4.19, [`EffectSteps`](EffectSteps.php)) |
 * | `choose` | `seat`, `cards`, `top` | `seat` chose these cards for the effect that asked, in its order (8.4.4, |
 * | | | 3.1.7) — each `{card}`, or its place and `hidden: true` for a reader that does not see it; `top`, written |
 * | | | only then, how many go to the top of a deck (E5/4.23, [`AnswerSteps`](AnswerSteps.php)) |
 *
 * | `ko` | `card` | the Character is K.O.'d (10.2.1) — before its DON!! and its `move` to the trash, by an effect |
 * | | | or by a battle (E5/4.20) |
 * | `reveal` | `seat`, `cards: [{card, number}]` | these cards of `seat` are revealed from a secret zone, to both |
 * | | | players, their number served (11.2.1, `resolution.revealed`, E5/4.20) |
 * | `flip` | `card`, `faceUp` | the Life card is turned face up or face down where it lies (3.10.2.1, E5/4.20) |
 * | `cost` | `seat`, `card`, `amount` or `set`, `until` | `card`'s cost changes by `amount`, or its base is set to |
 * | | | `set` (2.7.6, 4.9.2.2), until `until` — an effect in progress posed ([`EffectValues`](EffectValues.php)) |
 * | `mark` | `seat`, `cards`, `modifies`, `name`, `until` | something is posed on these cards: a keyword granted, a |
 * | | | verb forbidden, a window negated, an instruction deferred — `player` and `cards: []` for an effect on a |
 * | | | player —, or an `[Once Per Turn]` used (`once_per_turn`, [`OncePerTurnMarks`](OncePerTurnMarks.php), E5/4.21) |
 * | `replace` | `seat`, `card`, `effect`, `instead` | `card`'s effect replaces what was to happen: `instead` `ko`, |
 * | | | `leave` or `damage` (8.1.3.4, E5/4.27, [`ReplacementSteps`](ReplacementSteps.php)) — its action's moves |
 * | | | follow |
 * | `prevent` | `seat`, `card`, `by` | the K.O. aimed at `seat`'s `card` fails, the effect in progress `cannot` named |
 * | | | `by` protecting it (1.3.3, E5/4.27, [`ProtectionSteps`](ProtectionSteps.php)) |
 * | `battle_step` | `step`, `from` | the battle reaches `step` (`block` 7.1.2, `counter` 7.1.3) from `from` (`attack`, |
 * | | | `block`) — the last move of its rank (E5/5.2.2, [`BattleStepSteps`](BattleStepSteps.php)) |
 *
 * `from` and `to` of a `don` are `don_deck`, `active`, `rested` or `given`; its `card` names the card that held them
 * or receives them, else null. A DON!! has no identity served: they are interchangeable (3.9.2), the move carries a
 * count.
 */
enum StepMoveKind: string
{
    case Move = 'move';
    case Shuffle = 'shuffle';
    case Designate = 'designate';
    case TurnOrder = 'turn_order';
    case TurnStart = 'turn_start';
    case Phase = 'phase';
    case Don = 'don';
    case Ready = 'ready';
    case NoDraw = 'no_draw';
    case Expire = 'expire';
    case Rest = 'rest';
    case Attack = 'attack';
    case Power = 'power';
    case Clash = 'clash';
    case GameOver = 'game_over';
    case Effect = 'effect';
    case Choose = 'choose';
    case Ko = 'ko';
    case Reveal = 'reveal';
    case Flip = 'flip';
    case Cost = 'cost';
    case Mark = 'mark';
    case Replace = 'replace';
    case Prevent = 'prevent';
    case BattleStep = 'battle_step';
}
