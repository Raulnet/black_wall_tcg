<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * <a id="zone-alternative"></a>
 * **An alternative of zones** (`ZoneRef.any`, schema 1.10, ADR 0353) — « from your hand or trash », « to the owner's
 * hand or the bottom of their deck »: a `from` or a `to` whose branches are zones, the parent carrying none.
 *
 * - **An origin** (`from`): ONE selection over the cards of every branch (8.4.4) — the official FAQ
 *   (`qa_st-13`: « Can I use this [Activate: Main] effect to add 1 card from my hand and 1 card from my trash (a total
 *   of 2 cards) … ? Yes, you can. ») —, the quantity printed once for the whole; each card designated leaves the zone
 *   it is in (`holding()`). Each branch is read like the same instruction with that one zone (`branches()`): the
 *   instruction is executed only when every branch is.
 * - **A destination** (`to`): the branch is chosen by the player of the effect once the card is designated — FAQ
 *   (`qa_op04`: « The choice is made by the player who activated this [When Attacking] effect »); the
 *   choice is asked once the card is designated (`Destinations#destination-alternative`).
 *
 * <a id="leur-proprietaire"></a>
 * **« … to the owner's hand or the bottom of THEIR deck »** — a branch whose owner is `their` after a branch of the
 * card's owner (`owners`) is that owner's zone too: `their` takes up the owner the clause named before it
 * (`document/ast/instruction.md`, « `their` reprend le propriétaire du premier groupe »), and the FAQ
 * reads it so (`qa_op04`: « return the selected Character to their hand or the bottom of their deck », the player's own
 * Character to the player's own deck).
 */
#[Draft]
final class ZoneAlternatives
{
    public const string ANY = 'any';

    /** Whether `$place` (`from`, `to`) of the instruction is an alternative of zones. */
    public static function is(Node $instruction, string $place): bool
    {
        return count($instruction->node($place)?->nodes(self::ANY) ?? []) >= 2;
    }

    /**
     * The instruction once per branch of its `$place`, in printed order — or the instruction alone when `$place` is no
     * alternative.
     *
     * @return list<Node>
     */
    public static function branches(Node $instruction, string $place): array
    {
        if (!self::is($instruction, $place)) {
            return [$instruction];
        }

        $branches = [];
        $previous = null;
        foreach ($instruction->node($place)?->nodes(self::ANY) ?? [] as $zone) {
            $data = $zone->data;
            if ('their' === ($data['owner'] ?? null) && 'owners' === $previous) { // #leur-proprietaire
                $data['owner'] = 'owners';
            }
            $previous = $data['owner'] ?? null;
            $branches[] = new Node([$place => $data] + $instruction->data);
        }

        return $branches;
    }

    /**
     * The zone of `$seat`, among `$zones`, that holds the card now — null when it left them all (1.3.2).
     *
     * @param list<ZoneKind> $zones
     */
    public static function holding(GameState $state, int $seat, string $cardId, array $zones): ?ZoneKind
    {
        foreach ($zones as $zone) {
            if (in_array($cardId, $state->seat($seat)->zone($zone)->ids(), true)) {
                return $zone;
            }
        }

        return null;
    }
}
