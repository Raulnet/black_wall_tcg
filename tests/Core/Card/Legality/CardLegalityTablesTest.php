<?php

declare(strict_types=1);

namespace App\Tests\Core\Card\Legality;

use App\Core\Card\Entity\Card;
use App\Core\Card\Entity\CardLegality;
use App\Core\Card\Entity\CardLegalityPair;
use App\Core\Card\Legality\BannedCards;
use App\Core\Card\Legality\CardLegalityResolver;
use App\Core\Card\Legality\CardLegalityStatus;
use App\Core\Game\Entity\Game;
use App\Repository\CardLegalityRepository;
use Doctrine\DBAL\Exception\DriverException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Les trois états de l'ADR 0185 contre la VRAIE base : ce que le stub de `CardLegalityResolverTest`
 * ne peut pas éprouver — les requêtes, les `CHECK`, la clef unique de la paire.
 *
 * Les lignes sont écrites dans un format inventé pour ce passage et retirées au `tearDown()` :
 * `make db-test` ne saisit aucune liste (⚖️ E1-6 : personne n'en saisit dans cette étape), et ce
 * test n'en laisse aucune. Les cartes sont celles du corpus Riftbound de la base de test, parce que
 * c'est le seul chargé ; le test **saute** quand il ne l'est pas, une base vide n'étant pas un défaut
 * du code.
 */
final class CardLegalityTablesTest extends KernelTestCase
{
    private string $format;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->format = 'test-1-4-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        // Par la connexion et non par l'EntityManager : un test qui éprouve une contrainte le ferme.
        $connection = $this->entityManager()->getConnection();
        foreach (['card_legality', 'card_legality_pair'] as $table) {
            $connection->executeStatement(
                sprintf('DELETE FROM %s WHERE format LIKE ?', $table),
                [$this->format . '%'],
            );
        }

        parent::tearDown();
    }

    /** Un format saisi rend ses trois réponses, lues par les requêtes réelles. */
    public function test_a_filled_format_answers_its_three_states(): void
    {
        [$game, $cards] = $this->corpus(4);
        $this->legality($game, $cards[0], CardLegalityStatus::Banned, banned: true);
        $this->legality($game, $cards[1], CardLegalityStatus::Restricted, copies: 1);
        $this->pair($game, $cards[3], $cards[2]);
        $this->entityManager()->flush();

        $legality = $this->resolver()->forFormat($game, $this->format);

        self::assertSame(BannedCards::SOURCE_TABLE, $legality->banned->source);
        self::assertSame($this->format, $legality->banned->format);
        self::assertTrue($legality->banned->isBanned($cards[0]));
        self::assertFalse($legality->banned->isBanned($cards[1]), 'Une restreinte n\'est pas une bannie.');
        self::assertSame(1, $legality->copiesAllowed($cards[1]));
        self::assertTrue($legality->isForbiddenPair($cards[2], $cards[3]));
        self::assertTrue($legality->isForbiddenPair($cards[3], $cards[2]));
        self::assertContains($this->format, $this->resolver()->formatsOf($game));
    }

    /**
     * **Riftbound ne voit rien.** Ce qu'il lit — `forGame()`, un `BannedCards` — est identique avec
     * ou sans les deux nouvelles notions dans le même format : les restreintes et les paires ne
     * s'ajoutent pas aux bannies, et la banlist garde son format et sa source.
     */
    public function test_restrictions_and_pairs_leave_the_banlist_untouched(): void
    {
        [$game, $cards] = $this->corpus(4);
        $this->legality($game, $cards[0], CardLegalityStatus::Banned, banned: true);
        $this->entityManager()->flush();
        $before = $this->resolver()->forGame($game, $this->format);

        $this->legality($game, $cards[1], CardLegalityStatus::Restricted, copies: 2);
        $this->pair($game, $cards[2], $cards[3]);
        $this->entityManager()->flush();
        $after = $this->resolver()->forGame($game, $this->format);

        self::assertEquals($before, $after);
        self::assertEquals($after, $this->resolver()->forFormat($game, $this->format)->banned);
        self::assertSame([(int) $cards[0]->getId() => true], $this->repository()->bannedCardIds($game, $this->format));
    }

    /**
     * La subtilité du repli, étendue : « la moindre ligne » compte une restreinte seule et une
     * paire seule. Un format qui ne restreint qu'une carte a été saisi, et le drapeau ne répond plus.
     */
    public function test_a_format_with_only_a_restriction_or_only_a_pair_counts_as_entered(): void
    {
        [$game, $cards] = $this->corpus(3);
        self::assertFalse($this->repository()->hasFormat($game, $this->format));
        self::assertSame(BannedCards::SOURCE_FLAG, $this->resolver()->forGame($game, $this->format)->source);

        $this->pair($game, $cards[0], $cards[1]);
        $this->entityManager()->flush();
        self::assertTrue($this->repository()->hasFormat($game, $this->format), 'Une paire seule saisit le format.');
        self::assertSame([], $this->repository()->bannedCardIds($game, $this->format));
        self::assertSame(BannedCards::SOURCE_TABLE, $this->resolver()->forGame($game, $this->format)->source);

        $restrictedOnly = $this->format . '-r';
        $row = $this->legality($game, $cards[2], CardLegalityStatus::Restricted, copies: 1)->setFormat($restrictedOnly);
        $this->entityManager()->flush();
        try {
            self::assertTrue(
                $this->repository()->hasFormat($game, $restrictedOnly),
                'Une restreinte seule saisit le format.',
            );
            self::assertSame($restrictedOnly, $this->resolver()->forGame($game, $restrictedOnly)->format);
        } finally {
            $this->entityManager()->remove($row);
            $this->entityManager()->flush();
        }
    }

    /** Une paire écrite (B, A) est la ligne (A, B) : la seconde écriture heurte la clef unique. */
    public function test_a_pair_is_the_same_in_both_directions(): void
    {
        [$game, $cards] = $this->corpus(2);
        $pair = $this->pair($game, $cards[1], $cards[0]);
        $this->entityManager()->flush();

        $smaller = min((int) $cards[0]->getId(), (int) $cards[1]->getId());
        self::assertSame($smaller, $pair->getCardA()?->getId(), 'La plus petite id est toujours card_a.');
        self::assertSame([[$smaller, max((int) $cards[0]->getId(), (int) $cards[1]->getId())]], $this->repository()
            ->forbiddenPairs($game, $this->format));

        $this->expectException(UniqueConstraintViolationException::class);
        $this->pair($game, $cards[0], $cards[1]);
        $this->entityManager()->flush();
    }

    /** Le `CHECK` refuse une paire écrite en contournant la normalisation de `setCards()`. */
    public function test_the_database_refuses_an_unnormalized_pair(): void
    {
        [$game, $cards] = $this->corpus(2);
        $ids = [(int) $cards[0]->getId(), (int) $cards[1]->getId()];

        $this->expectException(DriverException::class);
        $this->entityManager()->getConnection()->insert('card_legality_pair', [
            'game_id' => $game->getId(),
            'format' => $this->format,
            'card_a_id' => max($ids),
            'card_b_id' => min($ids),
        ]);
    }

    /** Un nombre restreint inférieur à un est refusé, par l'entité comme par la base. */
    public function test_a_restricted_count_below_one_is_refused(): void
    {
        [$game, $cards] = $this->corpus(1);

        try {
            (new CardLegality())->setCopies(0);
            self::fail('L\'entité devait refuser zéro exemplaire.');
        } catch (\InvalidArgumentException) {
            self::addToAssertionCount(1);
        }

        $this->expectException(DriverException::class);
        $this->entityManager()->getConnection()->insert('card_legality', [
            'card_id' => $cards[0]->getId(),
            'game_id' => $game->getId(),
            'format' => $this->format,
            'banned' => 'false',
            'status' => CardLegalityStatus::Restricted->value,
            'copies' => 0,
        ]);
    }

    /** Les lignes d'avant l'ADR 0185 valent `banned` : c'est le défaut de la colonne, sans `copies`. */
    public function test_a_row_written_without_a_state_is_banned(): void
    {
        [$game, $cards] = $this->corpus(1);
        $this->entityManager()->getConnection()->insert('card_legality', [
            'card_id' => $cards[0]->getId(),
            'game_id' => $game->getId(),
            'format' => $this->format,
            'banned' => 'true',
        ]);

        /** @var array{status: string, copies: int|null} $row */
        $row = $this->entityManager()->getConnection()->fetchAssociative(
            'SELECT status, copies FROM card_legality WHERE format = ?',
            [$this->format],
        );

        self::assertSame(['status' => 'banned', 'copies' => null], $row);
        self::assertSame([(int) $cards[0]->getId() => true], $this->repository()->bannedCardIds($game, $this->format));
    }

    /**
     * @return array{0: Game, 1: list<Card>}
     */
    private function corpus(int $count): array
    {
        $game = $this->entityManager()->getRepository(Game::class)->findOneBy(['slug' => 'riftbound']);
        $cards = $game === null ? [] : $this->entityManager()->getRepository(Card::class)
            ->findBy(['game' => $game], ['id' => 'ASC'], $count);
        if ($game === null || \count($cards) < $count) {
            self::markTestSkipped('Corpus absent de la base de test — `make db-test`.');
        }

        return [$game, $cards];
    }

    private function legality(
        Game $game,
        Card $card,
        CardLegalityStatus $status,
        bool $banned = false,
        ?int $copies = null,
    ): CardLegality {
        $row = (new CardLegality())
            ->setGame($game)
            ->setCard($card)
            ->setFormat($this->format)
            ->setStatus($status)
            ->setBanned($banned)
            ->setCopies($copies)
        ;
        $this->entityManager()->persist($row);

        return $row;
    }

    private function pair(Game $game, Card $one, Card $two): CardLegalityPair
    {
        $pair = (new CardLegalityPair())->setGame($game)->setFormat($this->format)->setCards($one, $two);
        $this->entityManager()->persist($pair);

        return $pair;
    }

    private function resolver(): CardLegalityResolver
    {
        return new CardLegalityResolver($this->repository());
    }

    private function repository(): CardLegalityRepository
    {
        $repository = static::getContainer()->get(CardLegalityRepository::class);
        \assert($repository instanceof CardLegalityRepository);

        return $repository;
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
