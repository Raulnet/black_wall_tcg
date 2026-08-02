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
                    // setup (485.5), which is a draw all the same.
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
