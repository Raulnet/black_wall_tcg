<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Policy;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Request\Arrangement;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;

/**
 * `random_legal:kind` — a KIND of action drawn uniformly among those the offer holds, then one action of that kind
 * drawn uniformly (E5-9).
 *
 * No preference either: the kinds are the closed vocabulary of the answers (`ActionKind`), each citing its rule, and
 * they are taken in the offer's own order (the byte order of the identifiers, never a ranking), the kinds of its
 * verified answers after. Two picks per answer when a kind holds several actions, one otherwise; a kind drawn whose
 * answer is verified (`Arrangement`, ADR 0310) is composed by `ArrangedAnswer`, from the same chance.
 */
#[Draft]
final readonly class RandomLegalKind implements SeatPolicy
{
    public function name(): PolicyName
    {
        return PolicyName::RandomLegalKind;
    }

    public function choose(Offer $offer, PolicyChance $chance): PolicyAnswer
    {
        $byKind = [];
        foreach ($offer->actions as $action) {
            $byKind[$action->kind->value][] = $action;
        }
        foreach ($offer->arrangements as $arrangement) {
            $byKind[$arrangement->kind->value] = $arrangement;
        }
        $kinds = array_values($byKind);
        [$chance, $kind] = $chance->pick(count($kinds));
        $actions = $kinds[$kind] ?? throw new \LogicException('A kind was drawn outside the offer.');
        if ($actions instanceof Arrangement) {
            return ArrangedAnswer::drawn($actions, $chance);
        }
        if (1 === count($actions)) {
            return new PolicyAnswer($actions[0]->id, $chance);
        }
        [$chance, $index] = $chance->pick(count($actions));

        return new PolicyAnswer($actions[$index]->id, $chance);
    }
}
