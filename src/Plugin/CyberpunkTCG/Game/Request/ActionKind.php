<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request;

/**
 * What an answer does — the closed list of the answers of this plugin, each with its rule and the one request it
 * answers. The cases are grouped by request, in the order of `RequestKind`.
 *
 * **An answer names the gesture made, never « pass »**: declining the mulligan is `keep_hand`, the answer 7.9.2 calls
 * declaring « not » to mulligan; ending the React Step is `end_react_step` (9.12). The one exception is the rule's own
 * word: 8.9 lets the turn player « pass your turn », and `pass_turn` is that gesture. `go_first` and `keep_hand` are
 * also the names of the two policies of the default CPU behaviour `baseline` (ADR 0663).
 *
 * <a id="designations"></a>
 * **What each action of the turn designates** (`LegalAction::$designates`), in that order:
 *
 * - `roll_gig` — the die rolled in (`Designation::die()`, `s0-d6`);
 * - `sell_for_turn`, `call_legend`, `react_call_legend`, `play_unit`, `play_program`, `play_legend`, `go_solo`,
 *   `react_play_program`, `block` — the card;
 * - `play_gear` — the Gear, then the Unit or face-up Legend it is equipped to (4.10);
 * - `attack` — the attacking Unit, then its target: a rival Unit, or the rival Gig area (`Designation::gigArea()`,
 *   `s1-gig`) — 9.3 knows these two targets only;
 * - `steal_gig` — the die chosen (11.5.1.4.2);
 * - `pass_turn`, `end_react_step` — nothing.
 *
 * Calling a Legend is two answers and not one, because it answers two requests under two rules: an action of the
 * Main Phase (11.14.2.1) and a reaction of the React Step (11.14.2.2, 9.8) — one answer, one request.
 *
 * **The keywords open four actions** (E8/2.22), each under its own rule and request, as calling a Legend does:
 * `go_solo` (11.29.1, Main Phase) plays a face-up Legend as a ready Unit; in the React Step `block` (9.9, 11.28)
 * redirects the attack to a friendly Unit with {Blocker}, `react_play_program` (9.10.1, 11.30.1.1) plays a {Quick}
 * Program, `react_activate` (9.10, 11.30.1.2) activates a {Quick} effect — the card and the line, as `activate`.
 *
 * **The answers of the effects** (fiche 1.8, `Effect\EffectOffer`), each designating:
 *
 * - `apply_effect`, `decline_effect` (2.1.1) — nothing: the instruction asked about is `effects.resolving.next`;
 * - `choose_targets` (10.31.2) — the pieces chosen, in the order served: a card by its identity, a die
 *   `s0-d6`; `choose_no_target` (2.8, 11.17.4.1) — nothing, the « up to » or the search that finds nothing;
 * - `choose_option` (10.31) — the option, `o0` (`Designation::option()`), or a card type, `unit`;
 * - `choose_number` (10.31.3) — the number, `n3`, signed for an adjustment, `n-1` (6.4);
 * - `resolve_effect` (10.12) — the pending effect, `e4` (`Designation::effect()`);
 * - `apply_replacement` (10.28.1, E8/2.23.4) — the replacement met, `r2`, its place in `effects.replaced`
 *   (`Designation::replacement()`);
 * - `activate` (10.18, 8.14), an action of the Main Phase — the card whose CardAst carries the line, then the line,
 *   `activate:s0-m05,l2` (`Designation::line()`).
 */
enum ActionKind: string
{
    case GoFirst = 'go_first';
    case GoSecond = 'go_second';
    case KeepHand = 'keep_hand';
    case UseMulligan = 'use_mulligan';
    case RollGig = 'roll_gig';
    case SellForTurn = 'sell_for_turn';
    case CallLegend = 'call_legend';
    case PlayUnit = 'play_unit';
    case PlayGear = 'play_gear';
    case PlayProgram = 'play_program';
    case PlayLegend = 'play_legend';
    case Attack = 'attack';
    case PassTurn = 'pass_turn';
    case Activate = 'activate';
    case GoSolo = 'go_solo';
    case ReactCallLegend = 'react_call_legend';
    case EndReactStep = 'end_react_step';
    case Block = 'block';
    case ReactPlayProgram = 'react_play_program';
    case ReactActivate = 'react_activate';
    case StealGig = 'steal_gig';
    case ApplyEffect = 'apply_effect';
    case DeclineEffect = 'decline_effect';
    case ChooseTargets = 'choose_targets';
    case ChooseNoTarget = 'choose_no_target';
    case ChooseOption = 'choose_option';
    case ChooseNumber = 'choose_number';
    case ResolveEffect = 'resolve_effect';
    case ApplyReplacement = 'apply_replacement';

    /** The rule that founds this answer — the one its refusal cites when no narrower condition does. */
    public function rule(): string
    {
        return match ($this) {
            self::GoFirst, self::GoSecond => '7.5.2',
            self::KeepHand => '7.9.2',
            self::UseMulligan => '7.9.3',
            self::RollGig => '8.6.5.1',
            self::SellForTurn => '8.11.1',
            self::CallLegend => '11.14.2.1',
            self::PlayUnit => '4.6',
            self::PlayGear => '4.10',
            self::PlayProgram => '4.14',
            self::PlayLegend => '4.5',
            self::Attack => '9.3',
            self::PassTurn => '8.9',
            self::ReactCallLegend => '11.14.2.2',
            self::EndReactStep => '9.12',
            self::GoSolo => '11.29.1',
            self::Block => '9.9',
            self::ReactPlayProgram => '9.10.1',
            self::ReactActivate => '9.10',
            self::StealGig => '11.5.1.4.2',
            self::Activate => '10.18',
            self::ApplyEffect, self::DeclineEffect => '2.1.1',
            self::ChooseTargets => '10.31.2',
            self::ChooseNoTarget => '2.8',
            self::ChooseOption => '10.31',
            self::ChooseNumber => '10.31.3',
            self::ResolveEffect => '10.12',
            self::ApplyReplacement => '10.28.1',
        };
    }

    /** The only request this answer answers. */
    public function request(): RequestKind
    {
        return match ($this) {
            self::GoFirst, self::GoSecond => RequestKind::FirstOrSecond,
            self::KeepHand, self::UseMulligan => RequestKind::Mulligan,
            self::RollGig => RequestKind::RollIn,
            self::SellForTurn, self::CallLegend, self::PlayUnit, self::PlayGear, self::PlayProgram,
            self::PlayLegend, self::Attack, self::PassTurn, self::Activate, self::GoSolo => RequestKind::MainPhase,
            self::ReactCallLegend, self::EndReactStep, self::Block, self::ReactPlayProgram,
            self::ReactActivate => RequestKind::React,
            self::StealGig => RequestKind::Steal,
            self::ApplyEffect, self::DeclineEffect => RequestKind::OptionalEffect,
            self::ChooseTargets, self::ChooseNoTarget => RequestKind::ChooseTargets,
            self::ChooseOption => RequestKind::ChooseOption,
            self::ChooseNumber => RequestKind::ChooseNumber,
            self::ResolveEffect => RequestKind::OrderEffects,
            self::ApplyReplacement => RequestKind::OrderReplacements,
        };
    }

    /**
     * The words a button says: the design target's § 1 for the setup (lines 1.3, 1.12, 1.13), `cp-anim-kit.html` for
     * the turn (B2, B4, B7, B8 and the card menu `offerFor()`); `play_legend` has no button in the kit, its words are
     * this fiche's.
     */
    public function label(): string
    {
        return match ($this) {
            self::GoFirst => 'Jouer premier',
            self::GoSecond => 'Jouer second',
            self::KeepHand => 'Garder sa main',
            self::UseMulligan => 'Mulligan',
            self::RollGig => 'Lancer ce dé',
            self::SellForTurn => 'Sell for Turn',
            self::CallLegend, self::ReactCallLegend => 'Call a Legend',
            self::PlayUnit => 'Jouer sur le field',
            self::PlayGear => 'Équiper',
            self::PlayProgram => 'Jouer',
            self::PlayLegend => 'Jouer la Legend au field',
            self::Attack => 'Attaquer',
            self::PassTurn => 'Passer le tour',
            self::EndReactStep => 'Clore le React Step',
            self::GoSolo => 'Go Solo',
            self::Block => 'Bloquer',
            self::ReactPlayProgram => 'Jouer en réaction',
            self::ReactActivate => 'Activer en réaction',
            self::StealGig => 'Voler',
            self::Activate => 'Activer',
            self::ApplyEffect => 'Appliquer',
            self::DeclineEffect => 'Ne pas appliquer',
            self::ChooseTargets => 'Choisir',
            self::ChooseNoTarget => 'Ne choisir aucune cible',
            self::ChooseOption => 'Choisir cet effet',
            self::ChooseNumber => 'Choisir ce nombre',
            self::ResolveEffect => 'Résoudre cet effet',
            self::ApplyReplacement => 'Appliquer ce remplacement',
        };
    }
}
