<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request;

/**
 * What the engine asks a seat — the closed list of the requests of this plugin, each with the rule that gives the
 * choice.
 *
 * <a id="genres"></a>
 * **The two of the pre-game setup** (7.4), the two decisions of seat of ADR 0663:
 *
 * - `first_or_second` (7.5.2) — the player chosen by the random method (7.5.1) decides whether they go first or
 *   second; the design target's 6.1 « Premier ou second »;
 * - `mulligan` (7.9.2) — each player keeps their opening hand or uses their one mulligan (7.9.3), the player going
 *   first declaring first; the design target's 6.2 « Mulligan ou garder ».
 *
 * **The four of the turn** (palier B, fiche 1.5), named as `cp-anim-kit.html` asks them:
 *
 * - `roll_in` (8.6.5.1) — the turn player chooses the Gig it rolls in from its fixer area (B2);
 * - `main_phase` (8.10) — the open Main Phase: the turn player takes a Main Phase action or passes (B2 → B5, B9);
 * - `react` (9.7) — the defending player's React Step, at every attack (B6, B7, B8);
 * - `steal` (11.5.1.4) — the attacker chooses the next Gig it steals, one at a time (11.5.1.4.2, B8).
 *
 * **The six of the effects** (palier C, fiche 1.8, the sixth by E8/2.23.4), asked while an effect resolves or waits
 * (10.2, 10.11) — their offer is `Effect\EffectOffer`, served in a WRITTEN order (ADR 0698), never sorted:
 *
 * - `optional_effect` (2.1.1) — apply or not a « you may » instruction, an optional replacement (10.26), an optional
 *   cost (2.7);
 * - `choose_targets` (10.31.2) — the pieces an instruction acts on, exactly the number asked or as many as possible,
 *   « up to N » from 0 (2.8);
 * - `choose_option` (10.31) — an option of « Choose one effect », « chooses whether », or a card type;
 * - `choose_number` (10.31.3) — the number of « by up to N », « draw up to N »;
 * - `order_effects` (10.12) — which of its pending effects a player resolves next, asked only when it has several;
 * - `order_replacements` (10.28.1, 10.28.2) — which of the replacements of the same kind an action meets applies
 *   first, asked of the affected player only when it meets several (E8/2.23.4).
 */
enum RequestKind: string
{
    case FirstOrSecond = 'first_or_second';
    case Mulligan = 'mulligan';
    case RollIn = 'roll_in';
    case MainPhase = 'main_phase';
    case React = 'react';
    case Steal = 'steal';
    case OptionalEffect = 'optional_effect';
    case ChooseTargets = 'choose_targets';
    case ChooseOption = 'choose_option';
    case ChooseNumber = 'choose_number';
    case OrderEffects = 'order_effects';
    case OrderReplacements = 'order_replacements';

    /** The rule that gives the choice — the one a refusal of this request cites when no action rule says more. */
    public function rule(): string
    {
        return match ($this) {
            self::FirstOrSecond => '7.5.2',
            self::Mulligan => '7.9.2',
            self::RollIn => '8.6.5.1',
            self::MainPhase => '8.10',
            self::React => '9.7',
            self::Steal => '11.5.1.4',
            self::OptionalEffect => '2.1.1',
            self::ChooseTargets => '10.31.2',
            self::ChooseOption => '10.31',
            self::ChooseNumber => '10.31.3',
            self::OrderEffects => '10.12',
            self::OrderReplacements => '10.28.1',
        };
    }

    /**
     * The name the screen gives this request: the design target's § 6 for the setup, the titles `cp-anim-kit.html`
     * asks the turn's under (B2, B6, B8), word for word.
     */
    public function label(): string
    {
        return match ($this) {
            self::FirstOrSecond => 'Premier ou second',
            self::Mulligan => 'Mulligan ou garder',
            self::RollIn => 'Roll in : choisissez un dé',
            self::MainPhase => 'Main Phase · à vous',
            self::React => 'React Step',
            self::Steal => 'Choisissez les Gigs à voler',
            self::OptionalEffect => 'Appliquer l\'effet ?',
            self::ChooseTargets => 'Choisissez les cibles',
            self::ChooseOption => 'Choisissez un effet',
            self::ChooseNumber => 'Choisissez un nombre',
            self::OrderEffects => 'Choisissez l\'effet à résoudre',
            self::OrderReplacements => 'Choisissez le remplacement à appliquer',
        };
    }

    /** 7.4: the two requests asked before the first turn; every other is asked during a turn (8.1). */
    public function isSetup(): bool
    {
        return self::FirstOrSecond === $this || self::Mulligan === $this;
    }

    /** 10.2, 10.11: the five asked while an effect resolves or waits — their options are served in a written order. */
    public function isEffect(): bool
    {
        return in_array($this, [
            self::OptionalEffect,
            self::ChooseTargets,
            self::ChooseOption,
            self::ChooseNumber,
            self::OrderEffects,
            self::OrderReplacements,
        ], true);
    }

    /**
     * Every kind of answer this request admits, in the order of the enum. For the two requests of the setup it is
     * the offer itself: 7.5.2 offers exactly two answers, and 7.9.2 « up to one (1) opportunity » — the mulligan
     * request is asked once per seat. For a request of the turn it is the vocabulary only: which actions are legal,
     * and what each designates, is read from the state (`Turn\TurnOffer`).
     *
     * @return list<ActionKind>
     */
    public function answers(): array
    {
        return array_values(array_filter(
            ActionKind::cases(),
            fn (ActionKind $action): bool => $action->request() === $this,
        ));
    }
}
