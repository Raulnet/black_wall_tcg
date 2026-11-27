<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceHiddenCards;

/**
 * How ONE seat names the card of a move (one-piece E5/4.6) — the masking of the projection (E5/4.5,
 * `OnePieceHiddenCards`), applied to the two states the move goes between. No second masking is written here.
 *
 * <a id="regle"></a>
 * - **Without a seat** (`forSeat: null`), every card by its identity.
 * - **For a seat**, a card is named by its identity when that seat sees it in one of the two states — where it was
 *   (a card of its own hand returned to the deck: the seat had it in hand) or where it lands (a card of the opponent's
 *   hand played on the field). Otherwise it is served `hidden: true`, under its name by PLACE (`s1-hand-03`): its
 *   place where it lands when it lands in a secret zone, else its place where it was. Never its identity nor its
 *   number; the move itself stays served — the other seat sees that a card moves.
 *
 * <a id="revele"></a>
 * **A card revealed by its move** (`StepMove::revealed()`, E5/4.12): to a seat that did not see it where it was, its
 * name by place THERE (`s1-hand-03`) — the hand card it watched leave —, beside its identity where it lands; to its
 * owner and without a seat, nothing more.
 */
final class StepNames
{
    /** @var \SplObjectStorage<GameState, OnePieceHiddenCards> */
    private \SplObjectStorage $hidden;

    public function __construct(private readonly ?int $viewer)
    {
        $this->hidden = new \SplObjectStorage();
    }

    /** @return array{card: string, hidden?: true} */
    public function card(string $id, GameState $from, GameState $to): array
    {
        if (null === $this->viewer) {
            return ['card' => $id];
        }
        [$wasThere, $isThere] = [isset(StepPlaces::of($from)[$id]), isset(StepPlaces::of($to)[$id])];
        if (!$wasThere && !$isThere) {
            throw new \LogicException(sprintf('The card %s of a move is in neither state.', $id));
        }
        [$before, $after] = [$this->hiddenIn($from), $this->hiddenIn($to)];
        if (($wasThere && !$before->hides($id)) || ($isThere && !$after->hides($id))) {
            return ['card' => $id];
        }

        return ['card' => $after->hides($id) ? $after->name($id) : $before->name($id), 'hidden' => true];
    }

    /**
     * The cards of a `choose` (one-piece E5/4.23), each named as `card()` names a card of a move — `{card}`, or its
     * place and `hidden: true`; a DON!! (no place) by its identity.
     *
     * @param list<string> $ids
     *
     * @return list<array{card: string, hidden?: true}>
     */
    public function chosen(array $ids, GameState $from, GameState $to): array
    {
        return array_map(fn (string $id): array => isset(StepPlaces::of($from)[$id]) || isset(StepPlaces::of($to)[$id])
            ? $this->card($id, $from, $to) : ['card' => $id], $ids);
    }

    /** [Above](#revele) — the place name `$id` had in `$from` for this seat, null when the seat saw it there. */
    public function revealed(string $id, GameState $from): ?string
    {
        if (null === $this->viewer || !isset(StepPlaces::of($from)[$id])) {
            return null;
        }
        $hidden = $this->hiddenIn($from);

        return $hidden->hides($id) ? $hidden->name($id) : null;
    }

    /** Whether this seat does NOT see `$id` in `$state` — never without a seat (an `effect` move, E5/4.19). */
    public function hides(string $id, GameState $state): bool
    {
        return null !== $this->viewer && $this->hiddenIn($state)->hides($id);
    }

    private function hiddenIn(GameState $state): OnePieceHiddenCards
    {
        if (!$this->hidden->offsetExists($state)) {
            $this->hidden[$state] = OnePieceHiddenCards::for($state, (int) $this->viewer);
        }

        return $this->hidden[$state];
    }
}
