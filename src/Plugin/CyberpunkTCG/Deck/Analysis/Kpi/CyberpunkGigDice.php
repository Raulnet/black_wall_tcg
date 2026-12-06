<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkTurnModel;

/**
 * The Gig dice a player has rolled in on each of his turns, DICE ONLY — cyberpunk E5/2.8,
 * `document/deck-analyse/game-model.md#gigs`.
 *
 * A player's six dice are a d4, d6, d8, d10, d12 and d20 (7.2, 6.1.1); at each Start Phase one Gig of the fixer area
 * is rolled in (8.6.5), the player CHOOSES which (8.6.5.1), the d20 only when it is the last one (8.6.5.1.1). The
 * order is a policy: two are published side by side, the d20 last in both (ADR 0587) — {@see self::ORDERS}. The rule
 * writes no exception for the first turn of either player, so on his turn T a player controls min(T, 6) Gigs, the
 * same for both seats; nothing enters after the sixth turn. Stolen, swapped or changed Gigs are not modelled.
 */
final readonly class CyberpunkGigDice
{
    public const string ASCENDING = 'ascending';
    public const string DESCENDING = 'descending';

    /** The faces of the dice in the order they are rolled in (7.2, 8.6.5.1.1: the d20 last). */
    public const array ORDERS = [
        self::ASCENDING => [4, 6, 8, 10, 12, 20],
        self::DESCENDING => [12, 10, 8, 6, 4, 20],
    ];

    public const array RULES = ['6.1.1', '6.3', '7.2', '8.6.5', '8.6.5.1', '8.6.5.1.1', '8.6.5.2', '11.2.1'];

    /**
     * The faces of the Gigs entered by the turn T of a seat, in the order they entered.
     *
     * @return list<int>
     */
    public function entered(string $order, int $turn): array
    {
        return \array_slice(self::ORDERS[$order] ?? [], 0, max(0, min($turn, \count(self::ORDERS[$order] ?? []))));
    }

    /** The face of the Gig rolled in on turn T, or null when none is left in the fixer area. */
    public function rolledIn(string $order, int $turn): ?int
    {
        return self::ORDERS[$order][$turn - 1] ?? null;
    }

    /**
     * One value per order and turn 1 to 10 (ADR 0589), the value of a turn given by `$value` from its dice.
     *
     * @param callable(list<int>, ?int): (float|null) $value the entered faces, and the face rolled in that turn
     *
     * @return array<string, array{by_turn: array<int, float|null>}>
     */
    public function byOrder(callable $value): array
    {
        $orders = [];
        foreach (array_keys(self::ORDERS) as $order) {
            $byTurn = [];
            foreach (range(1, CyberpunkTurnModel::HORIZON) as $turn) {
                $byTurn[$turn] = $value($this->entered($order, $turn), $this->rolledIn($order, $turn));
            }
            $orders[$order] = ['by_turn' => $byTurn];
        }

        return $orders;
    }

    /** @return list<string> the names of the dice of an order, `d4`… */
    public static function names(string $order): array
    {
        return array_map(static fn (int $faces): string => 'd'.$faces, self::ORDERS[$order] ?? []);
    }
}
