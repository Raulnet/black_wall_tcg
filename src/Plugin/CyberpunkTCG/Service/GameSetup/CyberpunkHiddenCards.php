<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Visibility;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * The cards ONE seat does not see in a state, and the name each is served by — cyberpunk E8/4.3.
 *
 * <a id="qui-voit"></a>
 * **Who sees a card** is read from its area and its face, never stored (`Visibility`, `ZoneKind::visibility()`):
 *
 * - a card of a **hidden** area (5.3.2.1) is seen by nobody — but its own hand, which its player freely views
 *   (5.4.2, 5.4.3): the deck stays unseen by its own player too (5.5.4);
 * - a card of a **public** area is seen by both seats when it is face up (5.3.1.1) and by **neither** when it is face
 *   down (5.3.1.2): a face-down Legend (5.7.4.1, its own player included — the palier A has no « known » Legend,
 *   5.7.4.2, all three being shuffled, 7.7.1), a face-down Eddie (5.8.3.1).
 *
 * <a id="nom-de-place"></a>
 * **A hidden card is named by its PLACE** — `s{seat}-{area}-{rank}`, the rank counted from index 0 of the area
 * (`ZoneKind#ordre`: the top of the deck, the left-most Legend) on two digits, `s1-hand-03` —, never by its identity:
 * an identity would let a seat follow a card from one hidden area to another (a mulligan's hand back to the deck, a
 * draw), and the identities of the palier A carry the order of the list (`s0-l3`).
 */
final readonly class CyberpunkHiddenCards
{
    /** @param array<string, string> $names the identity of each card the seat does not see, and its name by place */
    private function __construct(private array $names)
    {
    }

    public static function for(GameState $state, int $viewer): self
    {
        $names = [];
        foreach ($state->seats as $seat) {
            foreach (ZoneKind::cardZones() as $zone) {
                foreach ($seat->cards($zone) as $rank => $card) {
                    if (!self::sees($zone, $card, $seat->seat, $viewer)) {
                        $names[$card->id] = sprintf('s%d-%s-%02d', $seat->seat, $zone->value, $rank);
                    }
                }
            }
        }

        return new self($names);
    }

    /** [Who sees a card](#qui-voit): the seat `$viewer`, this card lying in the area `$zone` of the seat `$holder`. */
    public static function sees(ZoneKind $zone, CardInstance $card, int $holder, int $viewer): bool
    {
        if (Visibility::Hidden === $zone->visibility()) {
            return ZoneKind::Hand === $zone && $holder === $viewer;
        }

        return $card->faceUp;
    }

    public function hides(string $id): bool
    {
        return isset($this->names[$id]);
    }

    /** The [name by place](#nom-de-place) of a hidden card, the identity of a card the seat sees. */
    public function name(string $id): string
    {
        return $this->names[$id] ?? $id;
    }

    /**
     * The identity of the hidden card a name by place names, the name itself otherwise — what a seat composes from
     * a designation it was served masked ([`CyberpunkSeatMask::actions()`](CyberpunkSeatMask.php#offre)).
     */
    public function identity(string $name): string
    {
        $identity = array_search($name, $this->names, true);

        return false === $identity ? $name : (string) $identity;
    }
}
