<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Fact;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\End\IdleTurns;
use App\Plugin\OnePieceCardGame\Game\State\CitesRule;

/**
 * The closed vocabulary of what a seat can DO — every recorded fact is one of these (ADR 0224, E5-3).
 *
 * A fact is an action of a seat with what it cost. A gesture of the payment buffer (engaging a DON!! to pay) is NOT a
 * kind and never will be: it lives in `PaymentBuffer` until the payment is made, and the fact it ends in is the play
 * or the activation, carrying its payment. Giving DON!! IS a kind (6.5.5): an action, not a payment.
 *
 * A refusal is named by what is refused, never « pass »: not blocking is a `block` fact designating no card, not
 * countering a `counter` fact designating none, declining a `[Trigger]` the option `decline`.
 *
 * What each kind designates (`Fact::$cards`, identities, never a card number):
 *
 * - `play_card` — the card played, from the hand (6.5.3.1);
 * - `activate_effect` — the card whose effect is activated (6.5.4.1); which effect is `Fact::$option`, opaque;
 * - `give_don` — the Leader or Character the DON!! go to (6.5.5.1); how many is `Fact::$count` (E5-4);
 * - `declare_attack` — the attacker, rested to declare the attack (7.1.1.1);
 * - `choose_attack_target` — the target of the attack declared (7.1.1.2): a second fact, because the rulebook makes
 *   « d'abord » the declaration and « puis » the choice two acts, and the attacker rested with no target yet is a
 *   state of the game (`Battle::$target` null, the `attack_target` request pending) that a rewind must find again;
 * - `block` — the blocker, or none (7.1.2.1);
 * - `counter` — the card used for one counter action (7.1.3.1.1, 7.1.3.1.2), or none to end the step;
 * - `respond_to_effect` — the cards chosen, in the order chosen, when an effect asks (8.4.4); `option` opaque;
 * - `respond_to_trigger` — the Life card whose `[Trigger]` is activated or declined (10.1.5.1, 10.1.5.2);
 * - `discard_character` — the Character trashed for a sixth one (3.7.6.1);
 * - `order_effects` — the card whose effect resolves first among the effects of its seat opened together (8.6.1.1,
 *   ADR 0296); which effect is `Fact::$option`, `e{n}` — the n-th effect of the card's artefact;
 * - `reset_idle_turns` — nothing: the count of the turns passed in a row reset (ADR 0469, `End/IdleTurns`);
 * - `choose_turn_order`, `mulligan`, `end_main_phase`, `concede` — nothing.
 */
#[Draft]
enum FactKind: string implements CitesRule
{
    case ChooseTurnOrder = 'choose_turn_order';
    case Mulligan = 'mulligan';
    case PlayCard = 'play_card';
    case ActivateEffect = 'activate_effect';
    case GiveDon = 'give_don';
    case DeclareAttack = 'declare_attack';
    case ChooseAttackTarget = 'choose_attack_target';
    case Block = 'block';
    case Counter = 'counter';
    case RespondToEffect = 'respond_to_effect';
    case RespondToTrigger = 'respond_to_trigger';
    case DiscardCharacter = 'discard_character';
    case EndMainPhase = 'end_main_phase';
    case Concede = 'concede';
    case OrderEffects = 'order_effects';
    case ResetIdleTurns = 'reset_idle_turns';

    public function rule(): string
    {
        return match ($this) {
            self::ChooseTurnOrder => '5.2.1.5',
            self::Mulligan => '5.2.1.6',
            self::PlayCard => '6.5.3',
            self::ActivateEffect => '6.5.4',
            self::GiveDon => '6.5.5',
            self::DeclareAttack => '7.1.1.1',
            self::ChooseAttackTarget => '7.1.1.2',
            self::Block => '7.1.2',
            self::Counter => '7.1.3',
            self::RespondToEffect => '8.4.4',
            self::RespondToTrigger => '10.1.5',
            self::DiscardCharacter => '3.7.6.1',
            self::EndMainPhase => '6.5.2.1',
            self::Concede => '1.2.3',
            self::OrderEffects => '8.6.1.1',
            self::ResetIdleTurns => IdleTurns::RESET_RULE, // a rule of the platform (ADR 0469)
        };
    }

    /**
     * The closed options of a kind whose choice the RULE closes, or null when the kind has none or an opaque one.
     *
     * 5.2.1.5: play first or second; 5.2.1.6, 5.2.1.6.1: redraw or keep; 10.1.5.1, 10.1.5.2: activate or decline.
     * `activate_effect` and `respond_to_effect` carry an opaque option (which effect, which choice): its vocabulary is
     * the artefact's, read by the rule tasks of wave 3, not closed here.
     *
     * @return list<string>|null
     */
    public function options(): ?array
    {
        return match ($this) {
            self::ChooseTurnOrder => ['first', 'second'],
            self::Mulligan => ['redraw', 'keep'],
            self::RespondToTrigger => ['activate', 'decline'],
            default => null,
        };
    }

    /** Whether a fact of this kind may carry an option at all — a closed one, or an opaque one. */
    public function hasOption(): bool
    {
        return null !== $this->options()
            || in_array($this, [self::ActivateEffect, self::RespondToEffect, self::OrderEffects], true);
    }

    /**
     * Whether a fact of this kind can carry a PAYMENT: a cost paid to play a card (2.7.2, 2.7.3), to activate an
     * effect (8.3.1), to play a `[Counter]` Event (7.1.3.1.2), or the optional cost of an automatic effect or a
     * `[Trigger]` (8.3.1.4) — and the cost of an optional action, `DON!! −X` (ADR 0251) — answered when it asks. Declaring an attack rests the attacker (7.1.1.1): that is the
     * declaration itself, not a payment.
     */
    public function pays(): bool
    {
        return match ($this) {
            self::PlayCard, self::ActivateEffect, self::Counter, self::RespondToEffect, self::RespondToTrigger => true,
            default => false,
        };
    }
}
