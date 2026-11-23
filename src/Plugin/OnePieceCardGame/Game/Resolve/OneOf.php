<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * <a id="une-des-branches"></a>
 * **One of the branches** (`Selector.oneOf`, schema 1.10, ADR 0353) — « Give up to 1 rested DON!! card to your {Straw
 * Hat Crew} type Leader or 1 of your Characters », « Give this Leader or 1 of your Characters up to 1 rested DON!!
 * card »: groups each with its own quantity and filters, the player designating in ONE of them (8.4.4).
 *
 * When every branch designates ONE card — a Leader or « this » card with no quantity printed (the one there is), or a
 * quantity of exactly 1 —, designating in one branch is designating ONE card among those any branch designates: the
 * selector is read as the several descriptions of `FieldTargets#plusieurs-descriptions` under the quantity « exactly
 * 1 » (`merged()`), the card designated being the same whichever reading. A branch of more than one card would make
 * the branch a choice of its own, and is a gap (`gap()`).
 */
#[Draft]
final class OneOf
{
    public const string FIELD = 'oneOf';
    private const array ONE = ['quantity' => 'exactly_n', 'value' => 1];

    public static function is(?Node $selector): bool
    {
        return count($selector?->nodes(self::FIELD) ?? []) >= 2;
    }

    /** What keeps the branches of `$selector` from being read as one card among them, or null. */
    public static function gap(Node $selector): ?string
    {
        $extra = array_diff($selector->filled(), ['id', 'resolved', 'source', self::FIELD]);
        if ([] !== $extra) {
            return sprintf('`%s` d\'un sélecteur `oneOf`', implode('`, `', $extra));
        }
        foreach ($selector->nodes(self::FIELD) as $branch) {
            if (!self::single($branch)) {
                return 'branche d\'un `oneOf` de plus d\'une carte';
            }
        }

        return null;
    }

    /**
     * The branches as they are read: each without its quantity (`FieldTargets#plusieurs-descriptions` reads each
     * description as a selector of its own).
     *
     * @return list<Node>
     */
    public static function branches(Node $selector): array
    {
        return array_map(static function (Node $branch): Node {
            $data = $branch->data;
            unset($data['quantity']);

            return new Node($data);
        }, $selector->nodes(self::FIELD));
    }

    /** The selector as ONE card among the cards its branches designate, under its own id. */
    public static function merged(Node $selector): Node
    {
        return new Node([
            'id' => $selector->id(),
            'quantity' => self::ONE,
            'any' => array_map(static fn (Node $branch): array => $branch->data, self::branches($selector)),
        ]);
    }

    /** Whether a branch designates one card: exactly 1, or a Leader or « this » card printed with no quantity. */
    private static function single(Node $branch): bool
    {
        $quantity = $branch->node('quantity');
        if (null === $quantity) {
            return 'this' === $branch->string('owner') || ['leader'] === $branch->strings('categories');
        }

        return 'exactly_n' === $quantity->string('quantity') && 1 === $quantity->int('value')
            && [] === array_diff($quantity->filled(), ['quantity', 'value', 'resolved', 'source']);
    }
}
