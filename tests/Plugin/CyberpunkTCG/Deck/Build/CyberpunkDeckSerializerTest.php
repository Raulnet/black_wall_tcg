<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Build;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\Build\CyberpunkDeckMutator;
use App\Plugin\CyberpunkTCG\Deck\Build\CyberpunkDeckSerializer;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckLegality;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkRamLimits;
use App\Plugin\CyberpunkTCG\Deck\Legality\CyberpunkRamCheck;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * `CyberpunkDeckSerializer` on the test database (cyberpunk E4/3.5): the reference deck `gig control GGY` that
 * `make db-test` imports, serialized as the builder's screen receives it; its version moved by a mutation and by
 * nothing else. The deck is made writable inside a transaction that `tearDown()` rolls back.
 */
final class CyberpunkDeckSerializerTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    private CyberpunkDeckSerializer $serializer;

    private Deck $deck;

    protected function setUp(): void
    {
        self::bootKernel();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->entityManager = $entityManager;
        $game = $entityManager->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        $deck = $entityManager->getRepository(Deck::class)->findOneBy(['game' => $game, 'name' => 'gig control GGY']);
        if (!$deck instanceof Deck) {
            self::markTestSkipped('The Cyberpunk reference deck is not in the test database (make db-test).');
        }
        $this->deck = $deck;
        $legality = static::getContainer()->get(CyberpunkDeckLegality::class);
        \assert($legality instanceof CyberpunkDeckLegality);
        $this->serializer = new CyberpunkDeckSerializer(
            $entityManager->getRepository(DeckCard::class),
            $legality,
            new CyberpunkRamCheck(new CyberpunkRamLimits()),
        );
        $entityManager->getConnection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (isset($this->entityManager)) {
            if ($this->entityManager->getConnection()->isTransactionActive()) {
                $this->entityManager->getConnection()->rollBack();
            }
            $this->entityManager->clear();
        }
        parent::tearDown();
    }

    public function testTheReferenceDeckIsSerializedSectionBySection(): void
    {
        $state = $this->serializer->serialize($this->deck)->toArray();

        self::assertSame('1.0', $state['version']);
        self::assertSame('gig control GGY', $state['deck']['name']);
        self::assertSame(3, $state['sections']['legends']['count']);
        self::assertSame(40, $state['sections']['main']['count']);
        self::assertSame(
            ['Units' => 15, 'Gears' => 12, 'Programs' => 13],
            array_column($state['sections']['main']['groups'], 'count', 'heading'),
        );
        self::assertSame(0, $state['sections']['sideboard']['count']);
        self::assertSame([], $state['sections']['sideboard']['lines']);
        // ADR 0570: the sideboard holds 0 to 7 cards, said by the state the screen shows as `n / 0–7`.
        self::assertSame([0, 7], [$state['sections']['sideboard']['min'], $state['sections']['sideboard']['max']]);
        self::assertSame(['Red' => 0, 'Green' => 4, 'Blue' => 0, 'Yellow' => 2], $state['ramLimits']['limits']);
        self::assertSame('3.20.5.1', $state['ramLimits']['rule']);
    }

    public function testTheChecklistIsSevenGreenLinesEachWithItsRule(): void
    {
        $state = $this->serializer->serialize($this->deck)->toArray();

        self::assertSame(
            [
                'legends' => '7.3',
                'legendNames' => '7.3.1',
                'mainSize' => '7.3.2',
                'mainLegends' => '7.3',
                'copies' => '7.3.3',
                'ramLimits' => '7.3.4',
                'formatLegality' => '7.3.6',
            ],
            array_column($state['checklist'], 'rule', 'subject'),
        );
        self::assertSame(['pass'], array_values(array_unique(array_column($state['checklist'], 'status'))));
        self::assertSame('pass', $state['status']);
    }

    public function testALineCarriesItsCardAndIsNotFailing(): void
    {
        $state = $this->serializer->serialize($this->deck)->toArray();
        $padre = array_values(array_filter(
            $state['sections']['legends']['lines'],
            static fn (array $line): bool => 'Padre' === $line['name'],
        ))[0];

        self::assertSame('Man of the Cross', $padre['subtitle']);
        self::assertSame('Legend', $padre['type']);
        self::assertSame(1, $padre['quantity']);
        self::assertFalse($padre['failing']);
    }

    public function testTheVersionDoesNotMoveWithoutAMutation(): void
    {
        $first = $this->serializer->serialize($this->deck);
        $second = $this->serializer->serialize($this->deck);

        self::assertSame($first->etag, $second->etag);
        self::assertMatchesRegularExpression('/^"[0-9a-f]{32}"$/', $first->etag);

        $this->writable();
        // A card the deck does not hold: the gesture changes nothing.
        $guts = $this->id('Guts: Rebecca\'s Carnage');
        $this->mutator()->remove($this->deck, new User(), $guts, CyberpunkDeckSection::Main);
        $this->entityManager->flush();
        self::assertSame($first->etag, $this->serializer->serialize($this->deck)->etag);
    }

    public function testTheVersionMovesAfterAMutationAndTheFailingLineIsMarked(): void
    {
        $before = $this->serializer->serialize($this->deck);
        $this->writable();
        $id = $this->id('Corpo Security');

        $this->mutator()->add($this->deck, new User(), $id, CyberpunkDeckSection::Main);
        $this->entityManager->flush();
        $after = $this->serializer->serialize($this->deck);

        self::assertNotSame($before->etag, $after->etag);
        self::assertSame($before->revision + 1, $after->revision);
        $state = $after->toArray();
        self::assertSame('fail', $state['status']);
        $units = array_column($state['sections']['main']['groups'], 'lines', 'heading')['Units'];
        foreach ($units as $line) {
            self::assertSame($line['cardId'] === $id, $line['failing'], $line['displayName']);
        }
    }

    private function writable(): void
    {
        $this->deck->setImported(false);
        $this->entityManager->flush();
    }

    private function mutator(): CyberpunkDeckMutator
    {
        return new CyberpunkDeckMutator($this->entityManager);
    }

    private function id(string $name): int
    {
        $card = $this->entityManager->getRepository(CardCyberpunk::class)->findOneBy([
            'game' => $this->deck->getGame(),
            'name' => $name,
            'defaultPrinting' => true,
        ]);
        self::assertInstanceOf(CardCyberpunk::class, $card, $name);

        return (int) $card->getId();
    }
}
