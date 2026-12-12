<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Replacement;

use App\Plugin\CyberpunkTCG\Game\Effect\EffectStep;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\Effect\ReplacedMark;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * <a id="l-ordre"></a>
 * **The order between several replacements of one action** — cyberpunk E8/2.23.4, 10.28.1, 10.28.2: the mandatory
 * ones first (10.28), and among those of the same kind an action meets, **the affected player chooses which one
 * applies** — the seat that controls the piece defeated, the seat whose Gig area holds the die stolen
 * ([`Action::$seat`](Action.php#l-action)). [`Replacements::pass()`](Replacements.php#le-passage) marks all of them
 * at once (`effects.replaced`, none decided); with two or more, [`open()`](Replacements.php#ouvrir) asks
 * `order_replacements` of that seat instead of opening one, the step `ask_replacement_order`. The answer keeps the one
 * chosen and unmarks the others ([`chosen()`](#choisi)): the chosen one opens at the next pass of the gesture, and the
 * others are met again if it is not applied (10.29) — declined (10.26) or impossible (10.27) —, asked again if two
 * still remain.
 *
 * **Among optional replacements, the order is asked before each one's « may »** (10.28.2 names those « chosen to
 * apply »): the affected player chooses which one is offered first, its controller then applies it or not (10.26),
 * and the next is offered only if it does not. Asking every controller first would decide the same thing in more
 * requests — an optional replacement declined is never applied whatever its place.
 *
 * Nothing new is stored but the request: the marks already were (1.9). `baseline` answers by the first one served
 * (`first_met_replacement`, `Policy\FirstServed`), in the order of the areas the engine reads them in.
 */
final class ReplacementOrder
{
    /**
     * The places in `effects.replaced` of the first action's replacements still undecided, when it has two or more —
     * the answers of `order_replacements`, in the order they were met.
     *
     * @return list<int>
     */
    public static function ordered(GameState $state): array
    {
        $marks = $state->effects->replaced;
        foreach ($marks as $one) {
            $same = array_keys(array_filter(
                $marks,
                static fn (ReplacedMark $other): bool => null === $other->applied && $other->about($one),
            ));
            if (null === $one->applied && \count($same) > 1) {
                return $same;
            }
        }

        return [];
    }

    /**
     * Whether `$action` waits for the choice of its affected player: two or more of its replacements undecided.
     */
    public static function asks(GameState $state, Action $action): bool
    {
        $waiting = array_filter(
            $state->effects->replaced,
            static fn (ReplacedMark $mark): bool => null === $mark->applied && $action->names($mark),
        );

        return \count($waiting) > 1;
    }

    /**
     * The request asked of the affected player, and what the step shows.
     *
     * @return array{0: GameState, 1: array<string, mixed>}
     */
    public static function asked(GameState $state, Action $action): array
    {
        $request = new PendingRequest($action->seat, RequestKind::OrderReplacements);
        $marks = array_map(
            static fn (int $index): array => $state->effects->replaced[$index]->toArray(),
            self::ordered($state),
        );

        return [$state->withRequest($request), [
            'controller' => $action->seat,
            'request' => RequestKind::OrderReplacements->value,
            'action' => $action->toArray(),
            'replacements' => $marks,
        ]];
    }

    /**
     * <a id="choisi"></a>
     * The answer `apply_replacement` `r{$index}`: that mark kept, the others undecided of the same action removed.
     */
    public static function chosen(GameState $state, int $index): GameState
    {
        $marks = $state->effects->replaced;
        $kept = $marks[$index] ?? throw new \LogicException(sprintf('r%d names no replacement met (10.28.1).', $index));
        $left = [];
        foreach ($marks as $at => $mark) {
            if ($at === $index || null !== $mark->applied || !$mark->about($kept)) {
                $left[] = $mark;
            }
        }

        return $state->withEffects($state->effects->withReplaced($left));
    }

    /**
     * The step a gesture or an instruction takes when it meets its replacements: asked, or one opened.
     *
     * @param array<string, mixed> $revealed
     */
    public static function step(array $revealed): EffectStep
    {
        return isset($revealed['request']) ? EffectStep::AskReplacementOrder : EffectStep::OpenReplacement;
    }
}
