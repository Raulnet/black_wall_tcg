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
        $runeDeckSize = 0;
        $legend = null;
        $champion = null;

        foreach ($deck->getDeckCards() as $deckCard) {
            $card = $deckCard->getCard();
            if (!$card instanceof CardRiftbound) {
                continue;
            }

            $quantity = max(0, $deckCard->getQuantity());

            switch ($deckCard->getSection()) {
                case RiftboundDeckListParser::SECTIONS['maindeck']:
                    $this->addMainCard($mainCards, $card, $quantity);
                    $mainDeckSize += $quantity;
                    break;
                case RiftboundDeckListParser::SECTIONS['runes']:
                    $colour = $this->runeColour($card);
                    $runeSplit[$colour] = ($runeSplit[$colour] ?? 0) + $quantity;
                    $runeDeckSize += $quantity;
                    break;
                case RiftboundDeckListParser::SECTIONS['legend']:
                    $legend ??= $card;
                    break;
                case RiftboundDeckListParser::SECTIONS['champion']:
                    $champion ??= $card;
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
        );
    }

    /**
     * Copies of the same card can be spread over several `DeckCard` lines (the unique
     * index only guards deck + card + section), so quantities are summed rather than
     * overwritten.
     *
     * @param array<string, array{card: CardRiftbound, quantity: int}> $mainCards
     */
    private function addMainCard(array &$mainCards, CardRiftbound $card, int $quantity): void
    {
        $originId = $card->getOriginId() ?? '';
        if ($originId === '') {
            return;
        }

        if (isset($mainCards[$originId])) {
            $mainCards[$originId]['quantity'] += $quantity;

            return;
        }

        $mainCards[$originId] = ['card' => $card, 'quantity' => $quantity];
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
