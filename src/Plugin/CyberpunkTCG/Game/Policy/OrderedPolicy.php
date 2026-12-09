<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Policy;

use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;

/**
 * What the policies that follow an order share (ADR 0693): the offer must be of their request, and the order breaks
 * its last ties by the byte order of the identifiers — never by the place an action holds in the list.
 */
final class OrderedPolicy
{
    /** @throws \LogicException when the offer is not of this policy's request */
    public static function check(PolicyName $name, Offer $offer): void
    {
        if ($offer->request->kind !== $name->answers()) {
            throw new \LogicException(sprintf(
                'The policy `%s` answers a `%s` request, not `%s`.',
                $name->value,
                $name->answers()->value,
                $offer->request->kind->value,
            ));
        }
    }

    /**
     * The first of `$actions` by `$rank`, compared key by key, smallest first — integers by value, strings by byte
     * order (`strcmp`) —, the last tie broken by identifier; `null` when there is none.
     *
     * @param list<LegalAction>                      $actions
     * @param \Closure(LegalAction): list<int|string> $rank
     */
    public static function first(array $actions, \Closure $rank): ?LegalAction
    {
        $best = null;
        $bestKey = [];
        foreach ($actions as $action) {
            $key = [...$rank($action), $action->id];
            if (null === $best || self::compare($key, $bestKey) < 0) {
                [$best, $bestKey] = [$action, $key];
            }
        }

        return $best;
    }

    /** @throws \LogicException an offer without the gesture the order ends on is a defect of the caller */
    public static function none(PolicyName $name, Offer $offer): never
    {
        throw new \LogicException(sprintf(
            'The policy `%s` finds no action of its order in the `%s` offer.',
            $name->value,
            $offer->request->kind->value,
        ));
    }

    /**
     * @param list<int|string> $left
     * @param list<int|string> $right
     */
    private static function compare(array $left, array $right): int
    {
        foreach ($left as $i => $value) {
            $other = $right[$i] ?? null;
            if (null === $other) {
                return 1;
            }
            $order = \is_int($value) && \is_int($other) ? $value <=> $other : strcmp((string) $value, (string) $other);
            if (0 !== $order) {
                return $order;
            }
        }

        return count($left) <=> count($right);
    }
}
