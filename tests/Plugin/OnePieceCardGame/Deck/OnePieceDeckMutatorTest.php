<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Deck;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\CardSet;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Deck\Build\OnePieceDeckMutationRefusal;
use App\Plugin\OnePieceCardGame\Deck\Build\OnePieceDeckMutationRefused;
use App\Plugin\OnePieceCardGame\Deck\Build\OnePieceDeckMutator;
use App\Plugin\OnePieceCardGame\Deck\OnePieceDeckSection;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckCardResolver;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * `OnePieceDeckMutator` on the test database (one-piece E2/3.4): each write, each refusal, the Leader change that
 * removes no card, the total of a number over its parallel printings, an imported deck left intact.
 *
 * Isolation: each test creates its own `Game`, cards, user and deck inside a transaction that `tearDown()` rolls back.
 */
final class OnePieceDeckMutatorTest extends KernelTestCase
{
    /** printing id => [card number, category]. */
    private const PRINTINGS = [
        'OP16-001' => ['OP16-001', OnePieceCardCategory::Leader],
        'OP16-001_p1' => ['OP16-001', OnePieceCardCategory::Leader],
        'OP16-002' => ['OP16-002', OnePieceCardCategory::Leader],
        'OP16-019' => ['OP16-019', OnePieceCardCategory::Character],
        'OP16-019_p1' => ['OP16-019', OnePieceCardCategory::Character],
        'OP16-019_p2' => ['OP16-019', OnePieceCardCategory::Character],
        'OP16-021' => ['OP16-021', OnePieceCardCategory::Event],
        'OP16-099_p1' => ['OP16-099', OnePieceCardCategory::Character],
    ];

    private EntityManagerInterface $entityManager;

    private OnePieceDeckMutator $mutator;

    private Game $game;

    private User $user;

    /** @var array<string, CardOnePiece> printing id => row */
    private array $printings = [];

    protected function setUp(): void
    {
        self::bootKernel();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->entityManager = $entityManager;
        $this->entityManager->getConnection()->beginTransaction();
        $this->mutator = new OnePieceDeckMutator(new OnePieceDeckCardResolver($entityManager));

        $this->game = (new Game())->setName('One Piece Card Game (test)')->setSlug('one_piece_deck_mutator_test');
        $set = (new CardSet())->setOriginId('622116')->setName('OP-16 (test)')->setGame($this->game);
        $this->entityManager->persist($this->game);
        $this->entityManager->persist($set);
        foreach (self::PRINTINGS as $printing => [$number, $category]) {
            $card = (new CardOnePiece())->setCardNumber($number)->setCategory($category);
            $card->setName($number)->setOriginId($printing)->setGame($this->game)->setCardSet($set);
            $this->entityManager->persist($card);
            $this->printings[$printing] = $card;
        }
        $this->user = $this->user('owner');
        $this->entityManager->flush();
    }

    protected function tearDown(): void
    {
        $connection = $this->entityManager->getConnection();
        if ($connection->isTransactionActive()) {
            $connection->rollBack();
        }

        parent::tearDown();
    }

    public function test_a_quantity_writes_the_base_printing_and_zero_removes_it(): void
    {
        $deck = $this->deck();

        $this->mutator->setQuantity($deck, $this->user, 'OP16-019', 3);
        self::assertSame(['OP16-019|main' => 3], $this->composition($deck));
        self::assertSame(2, $deck->getRevision(), 'A write touches the deck once.');
        self::assertNotNull($deck->getUpdatedAt());

        $this->mutator->setQuantity($deck, $this->user, 'OP16-019', 0);
        self::assertSame([], $this->composition($deck));
        self::assertSame(3, $deck->getRevision());
    }

    public function test_the_quantity_is_not_capped_by_the_copy_limit(): void
    {
        $deck = $this->deck();

        $this->mutator->setQuantity($deck, $this->user, 'OP16-021', 5);

        self::assertSame(['OP16-021|main' => 5], $this->composition($deck), 'The legality says it, not the mutator.');
    }

    public function test_an_unchanged_quantity_touches_nothing(): void
    {
        $deck = $this->deck(['OP16-019' => 2]);

        $this->mutator->setQuantity($deck, $this->user, 'OP16-019', 2);
        $this->mutator->setQuantity($deck, $this->user, 'OP16-021', 0);

        self::assertSame(1, $deck->getRevision());
        self::assertNull($deck->getUpdatedAt());
    }

    public function test_the_quantity_of_a_number_is_the_total_of_its_printings(): void
    {
        $deck = $this->deck(['OP16-019' => 1, 'OP16-019_p1' => 2, 'OP16-019_p2' => 1]);

        $this->mutator->setQuantity($deck, $this->user, 'OP16-019', 4);
        self::assertSame(
            ['OP16-019_p1|main' => 2, 'OP16-019_p2|main' => 1, 'OP16-019|main' => 1],
            $this->composition($deck),
            'Already 4 in total: nothing moves.',
        );
        self::assertSame(1, $deck->getRevision());

        $this->mutator->setQuantity($deck, $this->user, 'OP16-019', 5);
        self::assertSame(
            ['OP16-019_p1|main' => 2, 'OP16-019_p2|main' => 1, 'OP16-019|main' => 2],
            $this->composition($deck),
            'The base takes the total minus the parallels.',
        );

        $this->mutator->setQuantity($deck, $this->user, 'OP16-019', 2);
        self::assertSame(
            ['OP16-019_p1|main' => 2],
            $this->composition($deck),
            'Below the parallels: the base goes, the last parallel by printing id is reduced first.',
        );

        $this->mutator->setQuantity($deck, $this->user, 'OP16-019', 0);
        self::assertSame([], $this->composition($deck), 'Zero removes every printing of the number.');
    }

    public function test_placing_a_leader_and_changing_it_removes_no_card(): void
    {
        $deck = $this->deck(['OP16-019' => 4]);

        $this->mutator->setLeader($deck, $this->user, 'OP16-001');
        self::assertSame(['OP16-001|leader' => 1, 'OP16-019|main' => 4], $this->composition($deck));

        $this->mutator->setLeader($deck, $this->user, 'OP16-002');
        self::assertSame(['OP16-002|leader' => 1, 'OP16-019|main' => 4], $this->composition($deck));
        self::assertSame(3, $deck->getRevision());

        $this->mutator->setLeader($deck, $this->user, 'OP16-002');
        self::assertSame(3, $deck->getRevision(), 'The same Leader again changes nothing.');
    }

    public function test_a_parallel_leader_counts_as_its_number(): void
    {
        $deck = $this->deck(['OP16-001_p1' => 1], OnePieceDeckSection::Leader);

        $this->mutator->setLeader($deck, $this->user, 'OP16-001');

        self::assertSame(['OP16-001_p1|leader' => 1], $this->composition($deck), 'The printing an import chose stays.');
        self::assertSame(1, $deck->getRevision());
    }

    public function test_removing_the_leader_keeps_the_deck(): void
    {
        $deck = $this->deck(['OP16-019' => 4]);
        $this->mutator->setLeader($deck, $this->user, 'OP16-001');

        $this->mutator->removeLeader($deck, $this->user);

        self::assertSame(['OP16-019|main' => 4], $this->composition($deck));
    }

    public function test_clear_empties_a_section_or_the_whole_deck(): void
    {
        $deck = $this->deck(['OP16-019' => 4, 'OP16-021' => 2]);
        $this->mutator->setLeader($deck, $this->user, 'OP16-001');

        $this->mutator->clear($deck, $this->user, OnePieceDeckSection::Main);
        self::assertSame(['OP16-001|leader' => 1], $this->composition($deck));

        $this->mutator->clear($deck, $this->user);
        self::assertSame([], $this->composition($deck));

        $revision = $deck->getRevision();
        $this->mutator->clear($deck, $this->user);
        self::assertSame($revision, $deck->getRevision(), 'Clearing an empty deck touches nothing.');
    }

    public function test_the_writes_flush_against_the_unique_constraint(): void
    {
        $deck = $this->deck(['OP16-019' => 2, 'OP16-019_p1' => 1]);
        $this->entityManager->persist($deck);
        $this->entityManager->flush();
        $kept = $this->lineOf($deck, 'OP16-019')?->getId();

        $this->mutator->setLeader($deck, $this->user, 'OP16-001');
        $this->mutator->setLeader($deck, $this->user, 'OP16-002');
        $this->mutator->setQuantity($deck, $this->user, 'OP16-019', 4);
        $this->entityManager->flush();
        $this->entityManager->clear();

        $reloaded = $this->entityManager->find(Deck::class, $deck->getId());
        self::assertInstanceOf(Deck::class, $reloaded);
        self::assertSame(
            ['OP16-002|leader' => 1, 'OP16-019_p1|main' => 1, 'OP16-019|main' => 3],
            $this->composition($reloaded),
        );
        self::assertSame($kept, $this->lineOf($reloaded, 'OP16-019')?->getId(), 'A row kept keeps its id.');
        self::assertSame(4, $reloaded->getRevision());
    }

    /**
     * @return iterable<string, array{\Closure(OnePieceDeckMutator, Deck, User): void, OnePieceDeckMutationRefusal}>
     */
    public static function refusals(): iterable
    {
        yield 'negative quantity' => [
            static fn (OnePieceDeckMutator $m, Deck $d, User $u) => $m->setQuantity($d, $u, 'OP16-019', -1),
            OnePieceDeckMutationRefusal::NegativeQuantity,
        ];
        yield 'unknown number' => [
            static fn (OnePieceDeckMutator $m, Deck $d, User $u) => $m->setQuantity($d, $u, 'OP99-999', 1),
            OnePieceDeckMutationRefusal::UnknownCard,
        ];
        yield 'a number printed only in parallel' => [
            static fn (OnePieceDeckMutator $m, Deck $d, User $u) => $m->setQuantity($d, $u, 'OP16-099', 1),
            OnePieceDeckMutationRefusal::UnknownCard,
        ];
        yield 'a Leader by quantity' => [
            static fn (OnePieceDeckMutator $m, Deck $d, User $u) => $m->setQuantity($d, $u, 'OP16-001', 1),
            OnePieceDeckMutationRefusal::LeaderByQuantity,
        ];
        yield 'a non-Leader as Leader' => [
            static fn (OnePieceDeckMutator $m, Deck $d, User $u) => $m->setLeader($d, $u, 'OP16-019'),
            OnePieceDeckMutationRefusal::NotALeader,
        ];
        yield 'an unknown Leader' => [
            static fn (OnePieceDeckMutator $m, Deck $d, User $u) => $m->setLeader($d, $u, 'OP99-001'),
            OnePieceDeckMutationRefusal::UnknownCard,
        ];
    }

    /**
     * @param \Closure(OnePieceDeckMutator, Deck, User): void $write
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('refusals')]
    public function test_a_refused_write_writes_nothing(\Closure $write, OnePieceDeckMutationRefusal $reason): void
    {
        $deck = $this->deck(['OP16-019' => 2]);

        $this->assertRefused(fn () => $write($this->mutator, $deck, $this->user), $reason);
        self::assertSame(['OP16-019|main' => 2], $this->composition($deck));
        self::assertSame(1, $deck->getRevision());
    }

    public function test_an_imported_deck_is_refused_and_left_intact(): void
    {
        $deck = $this->deck(['OP16-019' => 4])->setImported(true)->setOwner(null);

        $this->assertRefused(
            fn () => $this->mutator->setQuantity($deck, $this->user, 'OP16-019', 1),
            OnePieceDeckMutationRefusal::ImportedDeck,
        );
        $this->assertRefused(
            fn () => $this->mutator->clear($deck, $this->user),
            OnePieceDeckMutationRefusal::ImportedDeck,
        );
        self::assertSame(['OP16-019|main' => 4], $this->composition($deck));
        self::assertSame(1, $deck->getRevision());
        self::assertSame(403, OnePieceDeckMutationRefusal::ImportedDeck->httpStatus());
    }

    public function test_another_players_deck_is_refused_and_an_ownerless_one_is_shared(): void
    {
        $deck = $this->deck(['OP16-019' => 4]);

        $this->assertRefused(
            fn () => $this->mutator->setLeader($deck, $this->user('intruder'), 'OP16-001'),
            OnePieceDeckMutationRefusal::NotYours,
        );
        self::assertSame(['OP16-019|main' => 4], $this->composition($deck));

        $deck->setOwner(null);
        $this->mutator->setLeader($deck, $this->user('anyone'), 'OP16-001');
        self::assertSame(['OP16-001|leader' => 1, 'OP16-019|main' => 4], $this->composition($deck));
    }

    private function assertRefused(\Closure $write, OnePieceDeckMutationRefusal $reason): void
    {
        try {
            $write();
            self::fail(sprintf('Expected a "%s" refusal.', $reason->value));
        } catch (OnePieceDeckMutationRefused $refused) {
            self::assertSame($reason, $refused->reason);
        }
    }

    /**
     * @param array<string, int> $lines printing id => quantity
     */
    private function deck(array $lines = [], OnePieceDeckSection $section = OnePieceDeckSection::Main): Deck
    {
        $deck = (new Deck())->setName('En construction')->setGame($this->game)->setOwner($this->user);
        foreach ($lines as $printing => $quantity) {
            $deck->addDeckCard((new DeckCard())
                ->setCard($this->printings[$printing])
                ->setSection($section->value)
                ->setQuantity($quantity));
        }

        return $deck;
    }

    private function user(string $name): User
    {
        $user = (new User())
            ->setEmail(sprintf('mutator-%s-%d@example.test', $name, random_int(1, 999999999)))
            ->setUsername(sprintf('mutator-%s-%d', $name, random_int(1, 999999999)))
            ->setPassword('x');
        $this->entityManager->persist($user);

        return $user;
    }

    private function lineOf(Deck $deck, string $printing): ?DeckCard
    {
        foreach ($deck->getDeckCards() as $line) {
            if ($line->getCard()?->getOriginId() === $printing) {
                return $line;
            }
        }

        return null;
    }

    /**
     * @return array<string, int> "printing|section" => quantity, sorted
     */
    private function composition(Deck $deck): array
    {
        $composition = [];
        foreach ($deck->getDeckCards() as $line) {
            $composition[$line->getCard()?->getOriginId() . '|' . $line->getSection()] = $line->getQuantity();
        }
        ksort($composition);

        return $composition;
    }
}
