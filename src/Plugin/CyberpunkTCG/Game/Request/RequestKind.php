<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request;

/**
 * What the engine asks a seat — the closed list of the requests of this plugin, each with the rule that gives the
 * choice.
 *
 * <a id="genres"></a>
 * **Only the two of the pre-game setup** (7.4) for now, the two decisions of seat of ADR 0663:
 *
 * - `first_or_second` (7.5.2) — the player chosen by the random method (7.5.1) decides whether they go first or
 *   second; the design target's 6.1 « Premier ou second »;
 * - `mulligan` (7.9.2) — each player keeps their opening hand or uses their one mulligan (7.9.3), the player going
 *   first declaring first; the design target's 6.2 « Mulligan ou garder ».
 *
 * The requests of the turn, of the attack and of the effects (paliers B and C) enter this enum with the fiche that
 * produces them; a name of the design target that no rule founds is named, never entered.
 */
enum RequestKind: string
{
    case FirstOrSecond = 'first_or_second';
    case Mulligan = 'mulligan';

    /** The rule that gives the choice — the one a refusal of this request cites. */
    public function rule(): string
    {
        return match ($this) {
            self::FirstOrSecond => '7.5.2',
            self::Mulligan => '7.9.2',
        };
    }

    /** The name the design target gives this request (`cp-board-actions-animations.md`, § 6), word for word. */
    public function label(): string
    {
        return match ($this) {
            self::FirstOrSecond => 'Premier ou second',
            self::Mulligan => 'Mulligan ou garder',
        };
    }

    /**
     * Every answer this request admits, in the order of the enum. For the two requests of the setup the list does
     * not depend on the state: 7.5.2 offers exactly two answers, and 7.9.2 « up to one (1) opportunity » — the
     * mulligan request is asked once per seat, so its answers are always the same two.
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
