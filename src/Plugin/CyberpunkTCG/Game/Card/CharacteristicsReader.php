<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Card;

/**
 * The port the offer of a turn reads a card by — cyberpunk E8/1.5: its type, its cost and its Sell Tag, without a
 * database nor the network.
 *
 * Fiche 2.5 implements it on the tracked corpus (`Cards/cards.json`); a test serves a handful of cards by a class of
 * its own. `$card` is the `$card` of a `State\CardInstance`, the key of the card in the corpus (fiche 2.2).
 */
interface CharacteristicsReader
{
    /** The characteristics of this card; throws, naming it, when the corpus cannot describe it. */
    public function characteristics(string $card): Characteristics;
}
