<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;

/**
 * A deck of the database written as the list the engine reads — one-piece E5/4.3.
 *
 * <a id="la-liste"></a>
 * The engine checks a deck against 5.1.2 from a LIST (`DeckCheck`, 5.2.1.1), the same list form `Resources/Decks/`
 * keeps: the JSON array of onepiecetopdecks, its name then one card number per copy (`DeckListJsonReader`). A deck of
 * the database is written in that form, so that a game started from a deck and a Draft game started from its list
 * are checked by the same reader and the same check, never by a second one.
 *
 * <a id="l-ordre"></a>
 * **The order is the order of its rows** (`DeckCard` id): `onepiece:decks:import` writes the rows of a list in the
 * order of the list, so an imported deck gives back the order of its `.txt`, and the snapshot 0 of a session is the
 * origin of the Draft game on the same list and the same seed. A deck has no other order to give; the identities of
 * the state follow it (`NewGameState#identite`).
 *
 * A row whose card is not a One Piece card, or has no number, is written as what it is — an element the reader
 * refuses with its position —, never left out.
 */
final readonly class OnePieceDeckText
{
    public function of(Deck $deck): string
    {
        $rows = $deck->getDeckCards()->toArray();
        usort($rows, static fn (DeckCard $a, DeckCard $b): int => ($a->getId() ?? 0) <=> ($b->getId() ?? 0));
        $elements = [(string) $deck->getName()];
        foreach ($rows as $row) {
            $card = $row->getCard();
            $number = $card instanceof CardOnePiece ? $card->getCardNumber() : null;
            for ($copy = 0; $copy < $row->getQuantity(); ++$copy) {
                $elements[] = $number;
            }
        }

        return json_encode($elements, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
