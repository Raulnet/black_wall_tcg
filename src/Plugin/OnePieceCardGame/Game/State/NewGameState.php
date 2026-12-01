<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * The state BEFORE the setup: each seat's Leader in its Leader area, its deck in list order, its ten DON!! in the DON!!
 * deck — and every identity of the game assigned.
 *
 * <a id="identite"></a>
 * **Identity is deterministic, by position in the list** — never by shuffle, clock or counter:
 *
 * - a card is `s{seat}-c{nn}`: `c00` the Leader, `c01` → `c50` the deck cards in the order the list gives them;
 * - a DON!! is `s{seat}-d{nn}`, `d01` → `d10`.
 *
 * The same two lists give the same ids, whatever the seed; shuffling (5.2.1.2, fiche 2.1) reorders the deck and keeps
 * the ids. The id is NOT secret-safe: it is assigned before the shuffle from a public list, so the per-seat
 * projection (E6) relabels the hidden cards instead of serving these ids.
 *
 * This is the vocabulary of the state, not a rule: no shuffle, no draw, no Life, and no check of 5.1.2 (fiche 2.1
 * refuses a deck that does not follow it).
 */
#[Draft]
final class NewGameState
{
    /** 5.1.2: a deck of 50 cards and a DON!! deck of 10, besides exactly one Leader. */
    public const int DECK_SIZE = 50;
    public const int DON_DECK_SIZE = 10;

    /**
     * @param string       $artefacts the version of the CardAst artefacts that play the game (ADR 0366,
     *                                 `ArtefactFiles::version()`), carried unchanged by every later state
     * @param list<string> $deck0     the 50 card numbers of seat 0, in list order
     * @param list<string> $deck1     the 50 card numbers of seat 1, in list order
     */
    public static function from(
        ?int $seed,
        string $artefacts,
        string $leader0,
        array $deck0,
        string $leader1,
        array $deck1,
    ): GameState {
        return new GameState($seed, $artefacts, [self::seat(0, $leader0, $deck0), self::seat(1, $leader1, $deck1)]);
    }

    public static function cardId(int $seat, int $position): string
    {
        return sprintf('s%d-c%02d', $seat, $position);
    }

    public static function donId(int $seat, int $position): string
    {
        return sprintf('s%d-d%02d', $seat, $position);
    }

    /** @param list<string> $deck */
    private static function seat(int $seat, string $leader, array $deck): SeatState
    {
        $cards = [];
        foreach ($deck as $position => $number) {
            $cards[] = new CardInstance(self::cardId($seat, $position + 1), $number);
        }
        $dons = [];
        for ($position = 1; $position <= self::DON_DECK_SIZE; ++$position) {
            $dons[] = new DonCard(self::donId($seat, $position));
        }

        return new SeatState($seat, [
            ZoneKind::Deck->value => new CardZone(ZoneKind::Deck, $cards),
            ZoneKind::Leader->value => new CardZone(ZoneKind::Leader, [
                new CardInstance(self::cardId($seat, 0), $leader, Orientation::Active),
            ]),
        ], $dons);
    }
}
