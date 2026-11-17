<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Effect;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Modification;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;

/**
 * 4.9.2, 2.6.3, 2.7.6 — a value DERIVED from the printed one, recomputed at each read: what `Battle/CurrentPower` and
 * `Play/CurrentCost` share.
 *
 * <a id="l-ordre"></a>
 * **The order**, read in the rulebook: « de base » is the number as it appears on the card (4.9.2), and an effect
 * raises or reduces « la valeur … inscrite » (2.6.3, 2.7.6). So:
 * 1. the BASE value is the printed one, unless effects set it — several such effects: the highest value applies
 *    (4.9.2.1, 4.9.2.2), even below the printed value;
 * 2. every raise and reduction is then added to that base, in any order (a sum: the order does not change it).
 * No rule of the Règles complètes 1.2.1 writes a layer order beyond this; the reading is named in fiche 3.1.
 *
 * The modifications are those of the effects in progress on the card (`GameState::$effects`) and of the permanent
 * effects valid now (`PermanentEffects`); a Count is counted now (`CountedValues`). The result is NOT clamped: the
 * power may be negative (1.3.6.1) and the cost may be negative « pendant le calcul » (1.3.6.2) — each caller says what
 * its rule does with it.
 */
#[Draft]
final readonly class DerivedValue
{
    public function __construct(
        private PermanentEffects $permanents = new NoPermanentEffects(),
        private CountedValues $counts = new NoCountedValues(),
    ) {
    }

    /** `$card`'s value derived from `$printed`: `$base` is the case that sets it, `$delta` the one that adds to it. */
    public function of(
        GameState $state,
        CardInstance $card,
        int $printed,
        ModifiedValue $base,
        ModifiedValue $delta,
    ): int {
        $bases = [];
        $added = 0;
        foreach ([...$state->effects->on($card->id), ...$this->permanents->on($state, $card)] as $modification) {
            if ($base === $modification->modifies) {
                $bases[] = $this->value($state, $modification);
            } elseif ($delta === $modification->modifies) {
                $added += $this->value($state, $modification);
            }
        }

        return ([] === $bases ? $printed : max($bases)) + $added;
    }

    /**
     * 4.9.2, 4.9.2.1, 4.9.2.2 — the BASE alone: the printed number, or the base that an effect in progress or a valid
     * permanent fixes, the highest of several; no amount added.
     */
    public function base(GameState $state, CardInstance $card, int $printed, ModifiedValue $base): int
    {
        $bases = [];
        foreach ([...$state->effects->on($card->id), ...$this->permanents->on($state, $card)] as $modification) {
            if ($base === $modification->modifies) {
                $bases[] = $this->value($state, $modification);
            }
        }

        return [] === $bases ? $printed : max($bases);
    }

    private function value(GameState $state, Modification $modification): int
    {
        return $modification->amount ?? $this->counts->of($state, $modification);
    }
}
