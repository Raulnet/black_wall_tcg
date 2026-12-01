<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Journal;

/**
 * The closed list of the templates of the light journal (one-piece E5/4.7, ADR 0371) — one key per kind of line, the
 * same in the two files of the `onepiece_journal` pool, each naming its holes. A line whose hole is not filled throws
 * ([`JournalText`](JournalText.php)). Each task of a game action adds its own case and its two templates.
 *
 * | Key | From | Holes |
 * |---|---|---|
 * | `setup.decks_shuffled` | imposed step (5.2.1.2) | — |
 * | `setup.designated` | imposed step (5.2.1.4) | `subject` |
 * | `turn_order.first`, `turn_order.second` | fact `choose_turn_order` (5.2.1.5) | `subject` |
 * | `setup.opening_hand` | imposed step (5.2.1.6), one line per seat | `subject`, `count` |
 * | `mulligan.keep`, `mulligan.redraw` | fact `mulligan` (5.2.1.6.1) | `subject` |
 * | `setup.life` | imposed step (5.2.1.7), one line per seat | `subject`, `count` |
 * | `turn.start` | imposed step, every turn | `subject`, `turn` |
 * | `turn.refresh` | start of a turn (6.2), when a card was set active or a DON!! came back (E5/4.8) | `subject` |
 * | `turn.draw` | start of a turn (6.3.1), the draw — its plural said by the template | `subject`, `count` |
 * | `turn.no_draw` | start of a turn (6.3.1), the first player's first turn | `subject` |
 * | `turn.don` | start of a turn (6.4), when a DON!! is placed | `subject`, `count` |
 * | `turn.end` | fact `end_main_phase` (6.5.2.1, E5/4.9) | `subject` |
 * | `main.give_don` | fact `give_don` (6.5.5, E5/4.10) | `cardname` (`JournalCardNames`), `count`, `subject` |
 * | `main.play_character` | fact `play_card` of a Character (6.5.3.1, E5/4.12) | `cardname`, `cost` (paid), `subject` |
 * | `main.play_stage` | fact `play_card` of a Stage (3.8.5.1, E5/4.17) | `cardname`, `cost` (paid), `subject` |
 * | `main.play_event` | fact `play_card` of an Event (2.7.3, E5/4.25) | `cardname`, `cost` (paid), `subject` |
 * | `main.discard_character` | fact `discard_character` (3.7.6.1, E5/4.18) | `cardname` (the discarded), `subject` |
 * | `main.reset_idle_turns` | fact `reset_idle_turns` (ADR 0469, E5/4.36.1) | `subject` |
 * | `main.activate` | fact `activate_effect` (6.5.4.1, E5/4.24) | `cardname` (the activated), `subject` |
 * | `battle.declare_attack` | fact `declare_attack` (7.1.1.1, E5/4.13) | `cardname` (the attacker), `subject` |
 * | `battle.attack_target` | fact `choose_attack_target` (7.1.1.2, E5/4.13) | `cardname` (the target), `subject` |
 * | `battle.block` | fact `block` with a blocker (7.1.2.2, E5/4.14) | `cardname` (the blocker), `subject` |
 * | `battle.no_block` | fact `block` without one (7.1.2.1, E5/4.14) | `subject` |
 * | `battle.counter_character` | fact `counter` of a Character (7.1.3.1.1, E5/4.15) | `amount`, `cardname`, `subject` |
 * | `battle.counter_event` | fact `counter` of an Event (7.1.3.1.2, E5/4.25) | `cardname`, `cost` (paid), `subject` |
 * | `battle.no_counter` | fact `counter` without a card (7.1.3.1.3, E5/4.15) | `subject` |
 * | `battle.clash` | the Damage step, the powers compared (7.1.4.1, E5/4.33, ADR 0432) | `attack`, `defense` |
 * | `battle.damage` | the Damage step, a Life card to the hand (7.1.4.1.1.2, E5/4.16), the damage to a Leader without
 *   Life before `game.victory` (ADR 0452), or an activated `[Déclenchement]` before its own line (E5/4.33, ADR 0431) |
 *   `subject` (the seat hit) |
 * | `battle.ko` | the Damage step, the Character attacked K.O.'d (7.1.4.1.2, E5/4.16) — or its replacement declined
 *   at the answer (8.1.3.4.1, E5/4.27.1) | `cardname` |
 * | `battle.failed` | the Damage step, the attack lower than the defense (7.1.4.2, E5/4.16) — its powers said again
 *   after `battle.clash` (ADR 0452) | `attack`, `defense` |
 * | `battle.trigger` | fact `respond_to_trigger`, activated (10.1.5.1, E5/4.26) | `cardname`, `subject` |
 * | `battle.banish` | the Damage step, a Life card trashed by [Exil] (10.1.3.1, E5/4.26) | `cardname` |
 * | `game.victory` | the `game_over` of a victory (1.2.1, E5/4.28) | `subject` (the winner) |
 * | `game.concede` | fact `concede` (1.2.3, E5/4.28) | `subject` (the seat that concedes) |
 * | `game.double_defeat` | the `game_over` of a double defeat (9.2.1, ADR 0295, E5/4.28) | — |
 * | `game.draw` | the `game_over` of a draw (11.1.1.1, E5/4.28) | — |
 * | `game.draw_idle_turns` | the `game_over` of a draw by six turns passed in a row (ADR 0462, E5/4.36) | — |
 * | `turn.extra` | a `turn_start` with `extra` (E5/4.28) | `subject` |
 * | `effect.resolve` | an `effect` move `executed` (8.6, E5/4.19, `EffectLines`) | `cardname`, `window` |
 * | `effect.nothing` | an `effect` move `executed` whose rank changed nothing else (4.10.1) | `cardname`, `window` |
 * | `effect.skipped` | an `effect` move `skipped`: not executed by the engine (E5/4.19) | `cardname`, `window` |
 * | `effect.choose` | fact `respond_to_effect` choosing one public card (8.4.4, E5/4.23, `AnswerLines`) | `cardname`,
 *   `subject` |
 * | `effect.choose_count` | the same, several cards or one a seat does not see (E5/4.23) | `count`, `subject` |
 * | `effect.choose_nothing` | the same, « Ne rien choisir » (8.4.4.1, E5/4.23) | `subject` |
 * | `effect.decline` | the same, an effect declined (8.1.2, E5/4.23) | `cardname` (the effect's), `subject` |
 * | `effect.decline_cost` | the same, a « You may … : » cost not paid (8.3.1.4, E5/4.24) | `cardname` (the
 *   effect's), `subject` |
 * | `effect.pay_cost` | the same, a « You may … : » cost paid (8.3.1, ADR 0484 point 3, E5/4.24.1) | `cardname` (the
 *   effect's), `subject` |
 * | `effect.option` | the same, one of several options (8.4.4, E5/4.23) | `count` (from 1), `subject` |
 * | `effect.replace` | the same, a replacement applied (8.1.3.4, E5/4.27, `ReplacementLines`) | `cardname` (the
 *   replacement's), `instead` (the fact replaced, its label `instead.{id}`, E5/4.27.1) |
 * | `effect.prevent` | a K.O. a protection makes fail (1.3.3, E5/4.27, `ReplacementLines`) | `cardname` (the
 *   protected) |
 * | `effect.draw`, `effect.discard`, `effect.mill`, `effect.search`, `effect.to_deck_count` | the cards of one seat an
 *   effect draws, trashes from the hand or the deck, adds from the deck, places in the deck unseen (E5/4.20,
 *   `EffectCardLines`) | `count`, `subject` |
 * | `effect.to_hand`, `effect.to_deck`, `effect.ko`, `effect.trash` | a public card an effect returns to the hand,
 *   places in the deck, K.O.s (10.2.1), trashes (E5/4.20) | `cardname` |
 * | `effect.play`, `effect.reveal` | a card played by an effect (3.7.5), revealed (11.2.1) (E5/4.20) | `cardname`,
 *   `subject` |
 * | `effect.life_add`, `effect.life_take` | a card added to the Life, a Life card taken by an effect (E5/4.20) |
 *   `subject` |
 * | `effect.rest`, `effect.ready` | a public card an effect rests, sets active (E5/4.21, `EffectValueLines`) |
 *   `cardname` |
 * | `effect.negate` | a public card whose effects an effect negates (E5/4.21) | `cardname`, `until` |
 * | `effect.power`, `effect.cost`, `effect.power_set`, `effect.cost_set` | a public card whose power or cost an effect
 *   changes by `amount` (signed) or sets to `amount` (2.6.3, 2.7.6, 4.9.2, E5/4.21) | `amount`, `cardname`, `until` |
 * | `effect.keyword`, `effect.cannot` | a keyword granted (10.1), a verb forbidden (1.3.3) — `keyword`, `verb` filled
 *   by their labels (E5/4.21) | `cardname`, `keyword` or `verb`, `until` |
 * | `effect.negate_player` | a window of a player's effects negated (8.2.1.1, E5/4.21) | `subject`, `until`,
 *   `window` |
 * | `effect.don_add`, `effect.don_return`, `effect.don_ready`, `effect.don_rest` | DON!! an effect adds from the DON!!
 *   deck, returns to it, sets active, rests (E5/4.22, `EffectDonLines`) | `count`, `subject` (the DON!!' owner) |
 * | `effect.don_give` | rested DON!! an effect gives to a card (6.5.5.1, E5/4.22) | `cardname`, `count`, `subject` |
 *
 * `{window}` is filled by the LABEL of the window (`window.{id}` in the same pool, after the templates —
 * [`EffectWindow`](../Step/EffectWindow.php)), the line's `params` keeping the engine's identifier; `{keyword}` and
 * `{verb}` the same way (`keyword.{id}`, `verb.{id}`, [`JournalText`](JournalText.php#libelles), E5/4.21); `{until}`
 * by a space and the label of the duration (`until.{id}`), or by nothing for a line without one — the only hole a
 * line may leave without a value ([`JournalText`](JournalText.php#duree), E5/4.21.1).
 */
enum JournalKey: string
{
    case DecksShuffled = 'setup.decks_shuffled';
    case Designated = 'setup.designated';
    case TurnOrderFirst = 'turn_order.first';
    case TurnOrderSecond = 'turn_order.second';
    case OpeningHand = 'setup.opening_hand';
    case MulliganKeep = 'mulligan.keep';
    case MulliganRedraw = 'mulligan.redraw';
    case Life = 'setup.life';
    case TurnStart = 'turn.start';
    case TurnRefresh = 'turn.refresh';
    case TurnDraw = 'turn.draw';
    case TurnNoDraw = 'turn.no_draw';
    case TurnDon = 'turn.don';
    case TurnEnd = 'turn.end';
    case MainGiveDon = 'main.give_don';
    case MainPlayCharacter = 'main.play_character';
    case MainPlayStage = 'main.play_stage';
    case MainPlayEvent = 'main.play_event';
    case MainDiscardCharacter = 'main.discard_character';
    case MainResetIdleTurns = 'main.reset_idle_turns';
    case MainActivate = 'main.activate';
    case BattleDeclareAttack = 'battle.declare_attack';
    case BattleAttackTarget = 'battle.attack_target';
    case BattleBlock = 'battle.block';
    case BattleNoBlock = 'battle.no_block';
    case BattleCounterCharacter = 'battle.counter_character';
    case BattleCounterEvent = 'battle.counter_event';
    case BattleNoCounter = 'battle.no_counter';
    case BattleClash = 'battle.clash';
    case BattleDamage = 'battle.damage';
    case BattleKo = 'battle.ko';
    case BattleFailed = 'battle.failed';
    case BattleTrigger = 'battle.trigger';
    case BattleBanish = 'battle.banish';
    case GameVictory = 'game.victory';
    case GameConcede = 'game.concede';
    case GameDoubleDefeat = 'game.double_defeat';
    case GameDraw = 'game.draw';
    case GameDrawIdleTurns = 'game.draw_idle_turns';
    case TurnExtra = 'turn.extra';
    case EffectResolve = 'effect.resolve';
    case EffectNothing = 'effect.nothing';
    case EffectSkipped = 'effect.skipped';
    case EffectChoose = 'effect.choose';
    case EffectChooseCount = 'effect.choose_count';
    case EffectChooseNothing = 'effect.choose_nothing';
    case EffectDecline = 'effect.decline';
    case EffectDeclineCost = 'effect.decline_cost';
    case EffectPayCost = 'effect.pay_cost';
    case EffectOption = 'effect.option';
    case EffectReplace = 'effect.replace';
    case EffectPrevent = 'effect.prevent';
    case EffectDraw = 'effect.draw';
    case EffectDiscard = 'effect.discard';
    case EffectMill = 'effect.mill';
    case EffectSearch = 'effect.search';
    case EffectToHand = 'effect.to_hand';
    case EffectToDeck = 'effect.to_deck';
    case EffectToDeckCount = 'effect.to_deck_count';
    case EffectPlay = 'effect.play';
    case EffectKo = 'effect.ko';
    case EffectTrash = 'effect.trash';
    case EffectReveal = 'effect.reveal';
    case EffectLifeAdd = 'effect.life_add';
    case EffectLifeTake = 'effect.life_take';
    case EffectRest = 'effect.rest';
    case EffectReady = 'effect.ready';
    case EffectPower = 'effect.power';
    case EffectPowerSet = 'effect.power_set';
    case EffectCost = 'effect.cost';
    case EffectCostSet = 'effect.cost_set';
    case EffectKeyword = 'effect.keyword';
    case EffectCannot = 'effect.cannot';
    case EffectNegate = 'effect.negate';
    case EffectNegatePlayer = 'effect.negate_player';
    case EffectDonAdd = 'effect.don_add';
    case EffectDonReturn = 'effect.don_return';
    case EffectDonGive = 'effect.don_give';
    case EffectDonReady = 'effect.don_ready';
    case EffectDonRest = 'effect.don_rest';

    /** @return list<string> the holes of the template, sorted */
    public function holes(): array
    {
        return match ($this) {
            self::DecksShuffled, self::GameDoubleDefeat, self::GameDraw, self::GameDrawIdleTurns => [],
            self::OpeningHand, self::Life, self::TurnDraw, self::TurnDon => ['count', 'subject'],
            self::TurnStart => ['subject', 'turn'],
            self::MainGiveDon, self::EffectDonGive => ['cardname', 'count', 'subject'],
            self::MainPlayCharacter, self::MainPlayStage, self::MainPlayEvent,
            self::BattleCounterEvent => ['cardname', 'cost', 'subject'],
            self::BattleCounterCharacter => ['amount', 'cardname', 'subject'],
            self::BattleKo, self::BattleBanish, self::EffectToHand, self::EffectToDeck, self::EffectKo,
            self::EffectTrash, self::EffectRest, self::EffectReady, self::EffectPrevent => ['cardname'],
            self::EffectReplace => ['cardname', 'instead'],
            self::EffectPower, self::EffectPowerSet, self::EffectCost,
            self::EffectCostSet => ['amount', 'cardname', 'until'],
            self::EffectKeyword => ['cardname', 'keyword', 'until'],
            self::EffectCannot => ['cardname', 'until', 'verb'],
            self::EffectNegate => ['cardname', 'until'],
            self::EffectNegatePlayer => ['subject', 'until', 'window'],
            self::BattleClash, self::BattleFailed => ['attack', 'defense'],
            self::EffectResolve, self::EffectNothing, self::EffectSkipped => ['cardname', 'window'],
            self::BattleDeclareAttack, self::BattleAttackTarget, self::BattleBlock,
            self::MainDiscardCharacter, self::BattleTrigger, self::EffectChoose,
            self::EffectDecline, self::EffectDeclineCost, self::EffectPayCost, self::EffectPlay, self::EffectReveal,
            self::MainActivate => ['cardname', 'subject'],
            self::EffectChooseCount, self::EffectOption, self::EffectDraw, self::EffectDiscard, self::EffectMill,
            self::EffectSearch, self::EffectToDeckCount, self::EffectDonAdd, self::EffectDonReturn,
            self::EffectDonReady, self::EffectDonRest => ['count', 'subject'],
            default => ['subject'],
        };
    }
}
