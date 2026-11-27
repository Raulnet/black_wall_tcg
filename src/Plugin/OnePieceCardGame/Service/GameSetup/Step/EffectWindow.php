<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

/**
 * The closed list of the windows an `effect` move serves (one-piece E5/4.19) — every window the engine writes in an
 * effect it queues (`State/QueuedEffect::$window`), each with the rule that opens it and the label the journal fills
 * its `{window}` hole with (`window.{id}` in the `onepiece_journal` pool).
 *
 * | Case | Opened by | Rule |
 * |---|---|---|
 * | `on_play` | `Play/PlayEffects`, the card placed | 10.2.6 |
 * | `when_attacking` | `Battle/BattleEffects`, the attack declared | 10.2.5 |
 * | `on_opponents_attack` | `Battle/BattleEffects`, the opponent's attack | 10.2.16 |
 * | `on_block` | `Battle/BattleEffects`, the block | 10.2.15 |
 * | `on_ko` | `Resolve/KnockOut`, activated on the field, resolved from the trash | 10.2.17 |
 * | `activate_main` | `Cost/ActivationApplier`, the fact `activate_effect` | 10.2.2 |
 * | `main` | `Play/PlayEffects`, an Event played | 10.2.3 |
 * | `counter` | `Battle/CounterApplier`, an Event `[Contre]` | 10.2.4 |
 * | `trigger` | `Battle/TriggerApplier`, `Resolve/EffectActivation`, a `[Déclenchement]` activated | 10.1.5 |
 * | `end_of_your_turn` | `Turn/EndOfYourTurn`, the End phase | 10.2.7, 6.6.1.1 |
 * | `at_end_of_turn` | `Resolve/DeferredInstructions`, « at the end of this turn » | 6.6.1.1 |
 * | `at_end_of_battle` | `Resolve/EndOfBattleEvents`, « at the end of this battle » | 7.1.5.2 |
 * | `when` | `Resolve/WindowEvents` and its readers, « when … » | 8.1.3.1.1 |
 * | `replacement` | `Battle/DamageReplacements`, `Resolve/KoGuards`, « instead » | 8.1.3.4 |
 * | `played_by_effect` | `Play/PlayEffects`, an Event played by an effect | 10.2.3 |
 *
 * `permanent` and `negate` (`Resolve/Interference`) name the SOURCE of an invalidation, never an effect of the queue:
 * they are not here. A window the engine would write and this list does not know is served all the same, its label
 * then the identifier itself (`JournalText`).
 */
enum EffectWindow: string
{
    case OnPlay = 'on_play';
    case WhenAttacking = 'when_attacking';
    case OnOpponentsAttack = 'on_opponents_attack';
    case OnBlock = 'on_block';
    case OnKo = 'on_ko';
    case ActivateMain = 'activate_main';
    case Main = 'main';
    case Counter = 'counter';
    case Trigger = 'trigger';
    case EndOfYourTurn = 'end_of_your_turn';
    case AtEndOfTurn = 'at_end_of_turn';
    case AtEndOfBattle = 'at_end_of_battle';
    case When = 'when';
    case Replacement = 'replacement';
    case PlayedByEffect = 'played_by_effect';

    /** The key of its label in the `onepiece_journal` pool. */
    public function label(): string
    {
        return 'window.' . $this->value;
    }
}
