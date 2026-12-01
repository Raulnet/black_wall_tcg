<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Fact;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * THE CONTRACT the rule fiches fill: a PURE function `(state, fact) → state`.
 *
 * <a id="contrat"></a>
 * - **Pure**: the result depends on the state and the fact only — no clock, no counter, no randomness but the
 *   game's `Draws` at the rank the state carries (E5-6; a seed, or a declaration — ADR 0495), no field of the applier
 *   that changes. That is what makes a replay byte-identical: a game is
 *   its seed plus its facts (`FactLog::replay()`).
 * - **It applies, it does not choose** (ADR 0065): every choice is in the fact; when the rule leaves a choice the fact
 *   does not carry (WHICH active DON!! rests, 3.9.2), the applier takes a canonical one — the first in identity order.
 * - **It refuses** a fact the state does not allow (`\DomainException`, with the rule), rather than repairing it.
 * - **It says which kinds it applies** (`kinds()`), so that `ComposedFactApplier` can route each fact to the one rule
 *   that writes it, and refuse two rules for one kind.
 *
 * A rule fiche (2.1 the setup, 2.3 playing a card, 2.4 giving DON!!, …) writes one class implementing this interface
 * for the kinds it introduces, and is added to the composition; nothing else changes.
 */
#[Draft]
interface FactApplier
{
    /** @return list<FactKind> the kinds this applier writes */
    public function kinds(): array;

    public function apply(GameState $state, Fact $fact): GameState;
}
