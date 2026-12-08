<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Declared;

use App\Plugin\CyberpunkTCG\Game\Chance\DeclaredOrder;
use App\Plugin\CyberpunkTCG\Game\Chance\RefusedDraw;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * A declared order that recognises its pile by what is shuffled — cyberpunk E8/2.4,
 * [the point of extension](../Chance/DeclaredOrder.php#point-d-extension) of fiche 2.1.
 *
 * <a id="par-le-contenu"></a>
 * **The seat and the area are read from the cards**, never from the rank: the first card shuffled is a card of the
 * main deck or of the Legends of one seat in the origin, and that names the pile. Which seat shuffles first (siège 0
 * then siège 1, a doubt of 2.3) therefore changes no declaration. Only the PHASE is given — the shuffles of 7.6 and
 * 7.7.1, or the one of a mulligan (7.9.3.2) —, because the same deck is shuffled in both.
 *
 * The new order is the declared top, then every other card in the order of the list; `DeclaredChance` then checks that
 * it is a permutation of what was shuffled.
 */
final readonly class PileOrder implements DeclaredOrder
{
    public function __construct(private DeclaredTops $tops, private bool $mulligan)
    {
    }

    public function positions(array $items, int $rank): array
    {
        $ids = [];
        foreach ($items as $item) {
            if (!$item instanceof CardInstance) {
                throw new RefusedDraw($rank, 'a declared pile orders cards, and this shuffle is not of cards.');
            }
            $ids[] = $item->id;
        }
        [$zone, $seat] = $this->pileOf($ids, $rank);
        $pile = ZoneKind::Legends === $zone
            ? DeclaredPile::Legends
            : ($this->mulligan ? DeclaredPile::Mulligan : DeclaredPile::Deck);
        $list = array_map(static fn (CardInstance $card): string => $card->id, $this->tops->lists[$zone->value][$seat]);
        $top = $this->tops->top($pile, $seat);
        $order = [...$top, ...array_values(array_diff($list, $top))];
        $where = array_flip($ids);

        return array_map(static function (string $id) use ($where, $rank, $pile, $seat): int {
            return $where[$id] ?? throw new RefusedDraw($rank, sprintf(
                '%s declares "%s", which is not in the pile shuffled.',
                ucfirst($pile->label($seat)),
                $id,
            ));
        }, $order);
    }

    /**
     * @param list<string> $ids
     *
     * @return array{ZoneKind, int}
     */
    private function pileOf(array $ids, int $rank): array
    {
        foreach ([ZoneKind::Deck, ZoneKind::Legends] as $zone) {
            foreach ([0, 1] as $seat) {
                foreach ($this->tops->lists[$zone->value][$seat] as $card) {
                    if ([] !== $ids && $card->id === $ids[0]) {
                        return [$zone, $seat];
                    }
                }
            }
        }

        throw new RefusedDraw($rank, 'the cards shuffled are no pile a declaration orders.');
    }
}
