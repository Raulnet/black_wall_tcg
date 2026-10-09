<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckAnalyse;

use App\Core\Deck\Entity\Deck;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;

/**
 * Turns the flat `DeckCard` lines of a deck into a `RiftboundDeckComposition`.
 *
 * The section ids it reads are the ones `RiftboundDeckListParser` writes — the plugin owns
 * that closed vocabulary, the Core only stores the string.
 *
 * A line whose card is not a `CardRiftbound` is skipped rather than fatal: the deck could
 * legitimately hold a card imported by another plugin, and a hypergeometric KPI has
 * nothing to say about it.
 */
final class RiftboundDeckCompositionBuilder
{
    /** Runes carry exactly one domain; a rune without one is counted as colourless. */
    private const COLOURLESS = 'colorless';

    public function build(Deck $deck): RiftboundDeckComposition
    {
        $mainCards = [];
        $mainDeckSize = 0;
        $runeSplit = [];
        $runeCards = [];
        $runeDeckSize = 0;
        $legend = null;
        $champion = null;
        $sideboardCards = [];
        $battlefields = [];

        foreach ($deck->getDeckCards() as $deckCard) {
            $card = $deckCard->getCard();
            if (!$card instanceof CardRiftbound) {
                continue;
            }

            $quantity = max(0, $deckCard->getQuantity());

            switch ($deckCard->getSection()) {
                case RiftboundDeckListParser::SECTIONS['maindeck']:
                    $this->addCard($mainCards, $card, $quantity);
                    $mainDeckSize += $quantity;
                    break;
                case RiftboundDeckListParser::SECTIONS['runes']:
                    $colour = $this->runeColour($card);
                    $runeSplit[$colour] = ($runeSplit[$colour] ?? 0) + $quantity;
                    // Kept by card as well as by colour: the KPI only ever ask the colour,
                    // the stored composition snapshot has to name the card.
                    $this->addCard($runeCards, $card, $quantity);
                    $runeDeckSize += $quantity;
                    break;
                case RiftboundDeckListParser::SECTIONS['legend']:
                    $legend ??= $card;
                    break;
                case RiftboundDeckListParser::SECTIONS['champion']:
                    $champion ??= $card;
                    break;
                case RiftboundDeckListParser::SECTIONS['sideboard']:
                    // Read, but never counted: the sideboard is a reserve, not a pile the
                    // game draws from. Only a declared substitution can move a copy of it
                    // into `$mainCards`.
                    $this->addCard($sideboardCards, $card, $quantity);
                    break;
                case RiftboundDeckListParser::SECTIONS['battlefields']:
                    // Never drawn, never channelled — but one of the three is selected at
                    // setup (487.5), which is a draw all the same.
                    $this->addCard($battlefields, $card, $quantity);
                    break;
            }
        }

        ksort($runeSplit);

        return new RiftboundDeckComposition(
            mainCards: $mainCards,
            mainDeckSize: $mainDeckSize,
            runeSplit: $runeSplit,
            runeDeckSize: $runeDeckSize,
            championLegend: $legend,
            chosenChampion: $champion,
            sideboardCards: $sideboardCards,
            battlefields: $battlefields,
            runeCards: $runeCards,
        );
    }

    /**
     * Copies of the same card can be spread over several `DeckCard` lines (the unique
     * index only guards deck + card + section), so quantities are summed rather than
     * overwritten.
     *
     * **And "the same card" means the same NAME, not the same id.** 179 names of the corpus are
     * borne by more than one id — 424 cards — because alternative arts and reprints across sets
     * are the same card with the same rules: `Kai'Sa, Survivor` is `ogn-039-298`, `ogn-039a-298`
     * and `ven-sp1-006`. Rule 103.3.b counts them together ("up to 3 copies of the same **named**
     * card"), `RiftboundDeckLegality` already does, and a hypergeometric population that split
     * them would answer for 2 copies and 1 instead of for 3.
     *
     * No deck of the corpus triggers this today — the importer resolves a deck-list name to a
     * single printing, verified against the database: 0 decks holding two ids of one name. The
     * merge is here so that the day one does, the answer is right rather than quietly halved.
     * The surviving key is the first printing's id, so payload keys keep the shape every caller
     * already reads.
     *
     * @param array<string, array{card: CardRiftbound, quantity: int}> $cards
     */
    private function addCard(array &$cards, CardRiftbound $card, int $quantity): void
    {
        $originId = $card->getOriginId() ?? '';
        if ($originId === '') {
            return;
        }

        if (isset($cards[$originId])) {
            $cards[$originId]['quantity'] += $quantity;

            return;
        }

        $name = (string) $card->getName();
        foreach ($cards as $key => $entry) {
            if ($name !== '' && (string) $entry['card']->getName() === $name) {
                $cards[$key]['quantity'] += $quantity;

                return;
            }
        }

        $cards[$originId] = ['card' => $card, 'quantity' => $quantity];
    }

    private function runeColour(CardRiftbound $card): string
    {
        foreach ($card->getDomains() as $domain) {
            $originId = $domain->getOriginId();
            if ($originId !== null && $originId !== '') {
                return $originId;
            }
        }

        return self::COLOURLESS;
    }
}
