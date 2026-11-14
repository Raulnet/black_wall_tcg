<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Entity;

use App\Core\Card\Entity\Card;
use App\Core\Game\Entity\CardSet;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * `card_one_piece` persists and reads back what chapter 2 of the Règles complètes puts on a card, and the CTI root
 * still resolves both of its children (one-piece E1/1.1).
 *
 * Every row is written inside a transaction that `tearDown()` rolls back, so the test database keeps nothing. The
 * values follow the shape the source rendered on the measured Set (E1/0.1 § Mesures: rarities, `Coût`/`Vie`,
 * Counter `1000`/`2000`/`-`, block `5`/`X`, a `Vert/Bleu` bicolour, a separate `[Déclenchement]` box); they are not
 * copied from one named card, since no import exists yet.
 */
final class CardOnePieceTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    private Game $game;

    private CardSet $cardSet;

    protected function setUp(): void
    {
        self::bootKernel();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->entityManager = $entityManager;
        $this->entityManager->getConnection()->beginTransaction();

        $this->game = (new Game())->setName('One Piece Card Game (test)')->setSlug('one_piece_entity_test');
        $this->cardSet = (new CardSet())
            ->setName('-L\'HEURE DE LA BATAILLE DÉCISIVE- [OP-16]')
            ->setOriginId('622116')
            ->setGame($this->game);
        $this->entityManager->persist($this->game);
        $this->entityManager->persist($this->cardSet);
    }

    protected function tearDown(): void
    {
        $connection = $this->entityManager->getConnection();
        if ($connection->isTransactionActive()) {
            $connection->rollBack();
        }

        parent::tearDown();
    }

    /** A Leader has a power and a Life, and neither a cost (2.7.5) nor a Counter (2.10.2). */
    public function test_a_leader_persists_with_its_life_and_without_cost_or_counter(): void
    {
        $leader = $this->card('OP16-001', OnePieceCardCategory::Leader)
            ->setColors([OnePieceColor::Red])
            ->setAttributes([OnePieceAttribute::Strike])
            ->setPower(5000)
            ->setLife(5)
            ->setRarity('L');

        $read = $this->persistAndReload($leader);

        self::assertSame(OnePieceCardCategory::Leader, $read->getCategory());
        self::assertSame(5000, $read->getPower());
        self::assertSame(5, $read->getLife());
        self::assertNull($read->getCost());
        self::assertNull($read->getCounter());
        self::assertSame(0, $read->getConvertedCost(), 'A Leader prints no cost: the converted cost is 0.');
    }

    /** A Character has a power, a cost and a Counter, and no Life (2.9.3). */
    public function test_a_character_persists_with_its_cost_power_and_counter(): void
    {
        $character = $this->card('OP16-010', OnePieceCardCategory::Character)
            ->setColors([OnePieceColor::Green])
            ->setTypes(['Équipage de Barbe Blanche'])
            ->setAttributes([OnePieceAttribute::Slash, OnePieceAttribute::Wisdom])
            ->setPower(6000)
            ->setCost(5)
            ->setCounter(1000)
            ->setText('[Bloqueur] (Lorsque votre adversaire attaque, ...)')
            ->setKeywords(['bloqueur'])
            ->setRarity('SR');

        $read = $this->persistAndReload($character);

        self::assertSame(5, $read->getCost());
        self::assertSame(5, $read->getConvertedCost());
        self::assertSame(1000, $read->getCounter());
        self::assertNull($read->getLife());
        self::assertSame([OnePieceAttribute::Slash, OnePieceAttribute::Wisdom], $read->getAttributes());
        self::assertSame(['Équipage de Barbe Blanche'], $read->getTypes());
        self::assertSame(['bloqueur'], $read->getKeywords());
    }

    /** An Event has a cost and no power (2.6.2), no attribute (2.5.5); this one carries a `[Déclenchement]`. */
    public function test_an_event_persists_with_its_trigger_text_apart(): void
    {
        $event = $this->card('OP16-050', OnePieceCardCategory::Event)
            ->setColors([OnePieceColor::Blue])
            ->setCost(2)
            ->setText('[Contre] Jusqu\'à la fin de la bataille, ...')
            ->setTriggerText('[Déclenchement] Activez l\'effet [Contre] de cette carte.')
            ->setKeywords(['contre', 'declenchement'])
            ->setRarity('C')
            ->setBlock('X');

        $read = $this->persistAndReload($event);

        self::assertSame('[Déclenchement] Activez l\'effet [Contre] de cette carte.', $read->getTriggerText());
        self::assertStringNotContainsString('[Déclenchement]', (string) $read->getText());
        self::assertNull($read->getPower());
        self::assertSame([], $read->getAttributes());
        self::assertSame('X', $read->getBlock(), 'The block is a string: the source prints X.');
        self::assertSame(2, $read->getConvertedCost());
    }

    /** A Stage has a cost, and neither power, Life nor Counter. */
    public function test_a_stage_persists_with_its_cost_only(): void
    {
        $read = $this->persistAndReload(
            $this->card('OP16-080', OnePieceCardCategory::Stage)->setColors([OnePieceColor::Purple])->setCost(1),
        );

        self::assertSame(OnePieceCardCategory::Stage, $read->getCategory());
        self::assertSame(1, $read->getConvertedCost());
        self::assertNull($read->getPower());
        self::assertNull($read->getLife());
        self::assertNull($read->getCounter());
    }

    /** DON!! is the fifth category of 2.2.2; it prints no cost, so its converted cost is 0. */
    public function test_a_don_card_persists_with_no_cost(): void
    {
        $read = $this->persistAndReload(
            $this->card('DON-001', OnePieceCardCategory::Don)->setColors([OnePieceColor::Yellow]),
        );

        self::assertSame(OnePieceCardCategory::Don, $read->getCategory());
        self::assertSame(0, $read->getConvertedCost());
    }

    /** A bicolour card holds each of its colours (2.3.4, 2.3.5), in the order printed (`Vert/Bleu`). */
    public function test_a_bicolour_card_reads_back_both_colours(): void
    {
        $read = $this->persistAndReload(
            $this->card('OP16-020', OnePieceCardCategory::Character)
                ->setColors([OnePieceColor::Green, OnePieceColor::Blue])
                ->setCost(3),
        );

        self::assertSame([OnePieceColor::Green, OnePieceColor::Blue], $read->getColors());
    }

    /** The CTI root resolves the discriminator `one_piece` to the plugin's child entity. */
    public function test_the_card_repository_returns_a_card_one_piece(): void
    {
        $card = $this->card('OP16-030', OnePieceCardCategory::Character)->setColors([OnePieceColor::Black]);
        $this->entityManager->persist($card);
        $this->entityManager->flush();
        $id = $card->getId();
        $this->entityManager->clear();

        $read = $this->entityManager->getRepository(Card::class)->find($id);

        self::assertInstanceOf(CardOnePiece::class, $read);
        self::assertSame('OP16-030', $read->getCardNumber());
    }

    /** Adding a child to the discriminator map leaves Riftbound's child persisting and resolving as before. */
    public function test_a_riftbound_card_still_persists_and_reads_back(): void
    {
        $card = (new CardRiftbound())->setPublicCode('OGN-001/298')->setRarity('common');
        $card->setName('Riftbound (test)')->setOriginId('ogn-001-298-test')->setGame($this->game);
        $card->setCardSet($this->cardSet);
        $this->entityManager->persist($card);
        $this->entityManager->flush();
        $id = $card->getId();
        $this->entityManager->clear();

        $read = $this->entityManager->getRepository(Card::class)->find($id);

        self::assertInstanceOf(CardRiftbound::class, $read);
        self::assertSame('OGN-001/298', $read->getPublicCode());
    }

    private function card(string $number, OnePieceCardCategory $category): CardOnePiece
    {
        $card = (new CardOnePiece())->setCardNumber($number)->setCategory($category);
        $card->setName('Carte ' . $number)->setOriginId($number)->setGame($this->game)->setCardSet($this->cardSet);

        return $card;
    }

    private function persistAndReload(CardOnePiece $card): CardOnePiece
    {
        $this->entityManager->persist($card);
        $this->entityManager->flush();
        $id = $card->getId();
        $this->entityManager->clear();

        $read = $this->entityManager->find(CardOnePiece::class, $id);
        self::assertInstanceOf(CardOnePiece::class, $read);

        return $read;
    }
}
