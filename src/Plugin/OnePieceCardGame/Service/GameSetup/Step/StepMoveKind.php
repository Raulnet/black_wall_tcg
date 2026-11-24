<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

/**
 * The closed vocabulary of the moves a step serves (one-piece E5/4.6, ADR 0365 point 2) — opened by what the setup and
 * the mulligan need; each task of a game action adds its own cases.
 *
 * | Case | Fields | What it says |
 * |---|---|---|
 * | `move` | `card`, `from: {seat, zone}`, `to: {seat, zone}`, `faceDown` | a card changes zone |
 * | `shuffle` | `seat`, `zone` | a pile is shuffled |
 * | `designate` | `seat` | the draw names who chooses the turn order (5.2.1.4) |
 * | `turn_order` | `first` | the seat that plays first is announced (5.2.1.5) |
 * | `turn_start` | `turn`, `seat` | a turn begins |
 * | `phase` | `phase` | the phase changes |
 */
enum StepMoveKind: string
{
    case Move = 'move';
    case Shuffle = 'shuffle';
    case Designate = 'designate';
    case TurnOrder = 'turn_order';
    case TurnStart = 'turn_start';
    case Phase = 'phase';
}
