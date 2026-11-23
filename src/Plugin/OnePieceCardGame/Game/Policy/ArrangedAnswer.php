<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Policy;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Request\Arrangement;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;

/**
 * How a policy that draws answers a VERIFIED answer (`Request/Arrangement`, ADR 0310), without enumerating it: a size
 * drawn among the sizes allowed, then the cards one at a time among those not yet taken — the order of the draws is
 * the order of the answer —, then, when each card goes to the top or the bottom, how many go to the top (0 to the
 * size). Every draw comes from the policy's own chance (`PolicyChance`), so the same seed gives the same answer; no
 * preference, the candidates taken in the state's order.
 */
#[Draft]
final class ArrangedAnswer
{
    public static function drawn(Arrangement $arrangement, PolicyChance $chance): PolicyAnswer
    {
        [$chance, $index] = $chance->pick(count($arrangement->sizes));
        $size = $arrangement->sizes[$index];
        $left = $arrangement->candidates;
        if ([] !== $arrangement->required) { // ADR 0348: the others drawn, then the order of them all
            [$chance, $left] = self::withRequired($arrangement, $size, $chance);
        }
        $chosen = [];
        while (count($chosen) < $size) {
            [$chance, $pick] = $chance->pick(count($left));
            $chosen[] = $left[$pick];
            array_splice($left, $pick, 1);
        }
        $top = null;
        if ($arrangement->sides) {
            [$chance, $top] = $chance->pick($size + 1);
        }

        return new PolicyAnswer((new LegalAction($arrangement->kind, $chosen, $top))->id, $chance);
    }

    /**
     * The cards of a selection that names `required`: the required ones and as many others drawn as the size leaves.
     *
     * @return array{0: PolicyChance, 1: list<string>}
     */
    private static function withRequired(Arrangement $arrangement, int $size, PolicyChance $chance): array
    {
        $others = array_values(array_diff($arrangement->candidates, $arrangement->required));
        $selected = $arrangement->required;
        while (count($selected) < $size) {
            [$chance, $pick] = $chance->pick(count($others));
            $selected[] = $others[$pick];
            array_splice($others, $pick, 1);
        }

        return [$chance, $selected];
    }
}
