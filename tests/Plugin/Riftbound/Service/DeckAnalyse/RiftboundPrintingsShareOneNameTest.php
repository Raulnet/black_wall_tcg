<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\DeckAnalyse;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;
use PHPUnit\Framework\TestCase;

/**
 * Three printings of one card are three copies of ONE card, never three cards.
 *
 * Alternative arts and reprints across sets carry the same name and the same rules with
 * different ids — `Kai'Sa, Survivor` is `ogn-039-298`, `ogn-039a-298` and `ven-sp1-006`. The
 * corpus is full of them: **179 names borne by more than one id, 424 cards**, better than a
 * third of it. Rule 103.2.b counts them together ("up to 3 copies of the same **named** card"),
 * and `RiftboundDeckLegality::copyLimit` has always done so.
 *
 * The composition that feeds the hypergeometric KPI keyed by id instead, so a deck holding two
 * printings of one name would have been drawn as two separate populations — `P(2 copies)` and
 * `P(1 copy)` where the player holds three. Not a rounding difference: a different question.
 *
 * **No corpus deck triggers it**, because the importer resolves a deck-list name to a single
 * printing (measured against the database: 0 decks holding two ids of one name). That is an
 * assumption held by one component and written down nowhere, which is exactly the kind this
 * project keeps being bitten by — so it is a merge in the builder and an assertion here, rather
 * than a comment hoping the importer never changes.
 */
final class RiftboundPrintingsShareOneNameTest extends TestCase
{
    public function test_two_printings_of_one_name_are_one_population(): void
    {
        $deck = new Deck();
        $this->add($deck, $this->card('ogn-039-298', "Kai'Sa, Survivor"), 2);
        $this->add($deck, $this->card('ven-sp1-006', "Kai'Sa, Survivor"), 1);

        $composition = (new RiftboundDeckCompositionBuilder())->build($deck);

        $mainCards = $composition->mainCards;

        self::assertCount(1, $mainCards, 'Two ids, one name, one entry.');
        self::assertSame(3, reset($mainCards)['quantity']);
        self::assertSame(
            'ogn-039-298',
            array_key_first($mainCards),
            'The surviving key is the first printing seen, so payload keys keep the shape callers read.',
        );
    }

    /** The merge is on the name, so two genuinely different cards stay two populations. */
    public function test_two_different_names_stay_two_populations(): void
    {
        $deck = new Deck();
        $this->add($deck, $this->card('ogn-039-298', "Kai'Sa, Survivor"), 2);
        $this->add($deck, $this->card('ogn-195-298', 'Rhasa the Sunderer'), 1);

        $composition = (new RiftboundDeckCompositionBuilder())->build($deck);

        self::assertCount(2, $composition->mainCards);
    }

    /** The deck size counts cards, and merging two entries must not lose any. */
    public function test_merging_printings_changes_no_deck_size(): void
    {
        $deck = new Deck();
        $this->add($deck, $this->card('ogn-039-298', "Kai'Sa, Survivor"), 2);
        $this->add($deck, $this->card('ven-sp1-006', "Kai'Sa, Survivor"), 1);

        self::assertSame(3, (new RiftboundDeckCompositionBuilder())->build($deck)->mainDeckSize);
    }

    private function add(Deck $deck, CardRiftbound $card, int $quantity): void
    {
        $deckCard = new DeckCard();
        $deckCard->setCard($card)->setQuantity($quantity)->setSection('main');
        $deck->addDeckCard($deckCard);
    }

    private function card(string $originId, string $name): CardRiftbound
    {
        $card = new CardRiftbound();
        $card->setName($name)->setOriginId($originId);

        return $card;
    }
}
