<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Kpi;

use App\Core\Card\Entity\Card;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceDeckPopulation;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulationRefusal;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulationRefused;
use PHPUnit\Framework\TestCase;

/**
 * `OnePieceDeckPopulation` on decks built in memory (one-piece E3/2.1): the demonstration list « Portgas D. Ace,
 * rouge » whole, two printings of one number merged, the three refusals, and a deck of 49 cards measured.
 */
final class OnePieceDeckPopulationTest extends TestCase
{
    /**
     * `Resources/Decks/demonstration-ace-rouge.txt`, its 15 numbers and their copies (50 in all).
     */
    private const ACE_DECK = [
        'OP16-002' => 4, 'OP16-010' => 4, 'OP17-012' => 4, 'OP17-016' => 4, 'OP18-014' => 4, 'OP16-009' => 4,
        'OP17-009' => 4, 'OP16-118' => 4, 'OP17-015' => 3, 'OP17-013' => 3, 'OP16-004' => 2, 'OP16-003' => 2,
        'OP17-017' => 4, 'OP17-019' => 2, 'OP16-021' => 2,
    ];

    private int $nextId = 1;

    public function test_the_demonstration_deck_is_measured_whole(): void
    {
        $population = (new OnePieceDeckPopulation())->of($this->aceDeck());

        self::assertSame('OP16-001', $population->leader->getCardNumber());
        self::assertSame(5, $population->life);
        self::assertSame(50, $population->size());
        self::assertSame(array_keys(self::ACE_DECK), array_map(static fn ($card) => $card->number, $population->cards));
        self::assertSame(array_values(self::ACE_DECK), array_map(static fn ($card) => $card->copies, $population->cards));
        self::assertSame(['OP16-001#1' => 1], $population->snapshot['leader']);
        self::assertCount(15, $population->snapshot['main']);
        self::assertSame(50, array_sum($population->snapshot['main']));
        self::assertSame(4, $population->snapshot['main']['OP16-002#2']);
    }

    public function test_each_characteristic_a_kpi_reads_is_carried(): void
    {
        $population = (new OnePieceDeckPopulation())->of($this->aceDeck());
        $izo = $population->card('OP16-002');
        $event = $population->card('OP17-017');

        self::assertNotNull($izo);
        self::assertSame(OnePieceCardCategory::Character, $izo->category);
        self::assertSame([OnePieceColor::Red], $izo->colors);
        self::assertSame(['Pirates de Barbe Blanche'], $izo->types);
        self::assertSame([OnePieceAttribute::Slash], $izo->attributes);
        self::assertSame(2, $izo->cost);
        self::assertSame(3000, $izo->power);
        self::assertSame(1000, $izo->counter);
        self::assertFalse($izo->hasTrigger);
        self::assertSame(['blocker'], $izo->keywords);

        self::assertNotNull($event);
        self::assertSame(OnePieceCardCategory::Event, $event->category);
        self::assertNull($event->power);
        self::assertNull($event->counter);
        self::assertTrue($event->hasTrigger);
        self::assertNull($population->card('OP99-999'));
    }

    /**
     * ADR 0328: the `[Déclenchement]` is read on the English face — OP07-076's French printing carries it inside its
     * text and no trigger text, OP09-062's French trigger text is the end of a truncated text —, on the card's own
     * trigger text when it has no English face.
     */
    public function test_the_trigger_is_read_on_the_english_face(): void
    {
        $kaido = $this->card('OP07-076', OnePieceCardCategory::Event)->setTriggerText(null)
            ->setEnglishName('Slow-Slow Beam Sword')->setEnglishTriggerText('[Trigger] Add up to 1 DON!! card.');
        $truncated = $this->card('OP09-062', OnePieceCardCategory::Event)
            ->setTriggerText('[Déclenchement] : Ajoutez jusqu\'à 1 carte DON!!.')
            ->setEnglishName('Nico Robin')->setEnglishTriggerText(null);
        $frenchOnly = $this->card('OP99-001', OnePieceCardCategory::Event);
        $deck = $this->deck();
        $this->add($deck, 'leader', $this->leader('OP16-001', 5));
        foreach ([$kaido, $truncated, $frenchOnly] as $card) {
            $this->add($deck, 'main', $card, 4);
        }
        $population = (new OnePieceDeckPopulation())->of($deck);

        self::assertTrue($population->card('OP07-076')?->hasTrigger);
        self::assertFalse($population->card('OP09-062')?->hasTrigger);
        self::assertTrue($population->card('OP99-001')?->hasTrigger, 'no English face: its own trigger text');
    }

    public function test_two_printings_of_one_number_are_one_card(): void
    {
        $deck = $this->aceDeck();
        $parallel = $this->card('OP16-002', OnePieceCardCategory::Character);
        $this->add($deck, 'main', $parallel, 1);

        $population = (new OnePieceDeckPopulation())->of($deck);
        $izo = $population->card('OP16-002');

        self::assertNotNull($izo);
        self::assertSame(5, $izo->copies);
        self::assertCount(15, $population->cards);
        self::assertSame(51, $population->size());
        self::assertSame(4, $population->snapshot['main']['OP16-002#2']);
        self::assertSame(1, $population->snapshot['main'][(string) $parallel->getOriginId()]);
        self::assertSame(2, $izo->cost, 'the characteristics are those of the first printing met');
    }

    public function test_a_deck_of_forty_nine_cards_is_measured(): void
    {
        $deck = $this->aceDeck();
        foreach ($deck->getDeckCards() as $line) {
            if ($line->getCard() instanceof CardOnePiece && $line->getCard()->getCardNumber() === 'OP16-021') {
                $line->setQuantity(1);
            }
        }

        $population = (new OnePieceDeckPopulation())->of($deck);

        self::assertSame(49, $population->size());
        self::assertSame(1, $population->card('OP16-021')?->copies);
    }

    public function test_a_deck_without_a_leader_is_refused(): void
    {
        $deck = $this->deck();
        $this->add($deck, 'main', $this->card('OP16-002', OnePieceCardCategory::Character), 4);

        $this->assertRefused($deck, OnePiecePopulationRefusal::NoLeader);
    }

    public function test_a_character_in_the_leader_section_is_no_leader(): void
    {
        $deck = $this->deck();
        $this->add($deck, 'leader', $this->card('OP16-002', OnePieceCardCategory::Character));

        $this->assertRefused($deck, OnePiecePopulationRefusal::NoLeader);
    }

    public function test_several_leaders_are_refused(): void
    {
        $deck = $this->deck();
        $this->add($deck, 'leader', $this->leader('OP16-001', 5));
        $this->add($deck, 'leader', $this->leader('OP01-001', 5));

        $this->assertRefused($deck, OnePiecePopulationRefusal::SeveralLeaders);
    }

    public function test_a_leader_without_life_is_refused_never_defaulted(): void
    {
        $deck = $this->deck();
        $this->add($deck, 'leader', $this->leader('OP16-001', null));
        $this->add($deck, 'main', $this->card('OP16-002', OnePieceCardCategory::Character), 4);

        $this->assertRefused($deck, OnePiecePopulationRefusal::LeaderWithoutLife);
    }

    private function assertRefused(Deck $deck, OnePiecePopulationRefusal $reason): void
    {
        try {
            (new OnePieceDeckPopulation())->of($deck);
            self::fail('the deck should have been refused');
        } catch (OnePiecePopulationRefused $refused) {
            self::assertSame($reason, $refused->reason);
            self::assertStringContainsString('Essai', $refused->getMessage());
        }
    }

    private function aceDeck(): Deck
    {
        $deck = $this->deck();
        $this->add($deck, 'leader', $this->leader('OP16-001', 5));
        foreach (self::ACE_DECK as $number => $copies) {
            $category = $number === 'OP17-017' || $number === 'OP17-019' ? OnePieceCardCategory::Event
                : ($number === 'OP16-021' ? OnePieceCardCategory::Stage : OnePieceCardCategory::Character);
            $this->add($deck, 'main', $this->card($number, $category), $copies);
        }

        return $deck;
    }

    private function deck(): Deck
    {
        return (new Deck())->setName('Essai')->setGame((new Game())->setName('One Piece')->setSlug('one_piece'));
    }

    private function add(Deck $deck, string $section, CardOnePiece $card, int $quantity = 1): void
    {
        $deck->addDeckCard((new DeckCard())->setCard($card)->setQuantity($quantity)->setSection($section));
    }

    private function leader(string $number, ?int $life): CardOnePiece
    {
        return $this->card($number, OnePieceCardCategory::Leader)->setLife($life)->setPower(5000)->setCost(null);
    }

    /**
     * A card with characteristics of its category: a Character costs 2, has 3000 power and a 1000 Counter, Slash,
     * `[Bloqueur]`; an Event or a Stage costs 1 and prints a `[Déclenchement]`.
     */
    private function card(string $number, OnePieceCardCategory $category): CardOnePiece
    {
        $card = (new CardOnePiece())->setCardNumber($number)->setCategory($category)->setColors([OnePieceColor::Red])
            ->setTypes(['Pirates de Barbe Blanche']);
        if ($category === OnePieceCardCategory::Character) {
            $card->setCost(2)->setPower(3000)->setCounter(1000)->setAttributes([OnePieceAttribute::Slash])
                ->setKeywords(['blocker']);
        } elseif ($category !== OnePieceCardCategory::Leader) {
            $card->setCost(1)->setTriggerText('Activez le [Principal] de cette carte.');
        }
        $card->setName('Carte ' . $number)->setOriginId($number . '#' . $this->nextId);
        (new \ReflectionProperty(Card::class, 'id'))->setValue($card, $this->nextId++);

        return $card;
    }
}
