<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Chance;

/**
 * What a declaration says a shuffle gives ([the declared source](DeclaredChance.php)): given the list the game
 * shuffles at that rank, the position in it of each item of the new order, top first.
 *
 * <a id="point-d-extension"></a>
 * **The point of extension of fiche 2.4**: this fiche writes `PositionOrder`, an order of positions known in advance.
 * The declaration of a game names CARDS — the order of a deck by its cards, or only its top, the rest following the
 * list — and can only resolve them against the items actually shuffled: it implements this interface. Whatever it
 * returns is checked by `DeclaredChance`, which refuses anything that is not a permutation of the input.
 */
interface DeclaredOrder
{
    /**
     * @param list<mixed> $items the list shuffled at this rank, in its order before the shuffle
     *
     * @return list<int> for each place of the new order, top first, the index in `$items` of the item put there
     *
     * @throws RefusedDraw when this order cannot be read against these items
     */
    public function positions(array $items, int $rank): array;
}
