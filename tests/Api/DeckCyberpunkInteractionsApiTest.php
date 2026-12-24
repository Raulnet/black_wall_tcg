<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * The interaction graph API of the Cyberpunk deck builder (cyberpunk E5/4.4): `GET` without an account, the graph of
 * the deck's current state, `meta.revision`, `404` for a deck of another game or none, `422` for a deck the population
 * cannot read, an illegal but readable deck drawn, and two calls identical to the byte.
 *
 * It asserts structures and stable cards, never the list of `unread` cards nor the counts the compiler's references
 * (E2/2.8) will move. Everything is written inside one transaction, rolled back after each test.
 */
final class DeckCyberpunkInteractionsApiTest extends WebTestCase
{
    private const string REFERENCE_DECK = 'gig control GGY';

    private KernelBrowser $client;

    private Connection $connection;

    private Game $game;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $game = $this->entityManager()->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (!$game instanceof Game) {
            self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
        }
        $this->game = $game;
        $this->connection = $this->entityManager()->getConnection();
        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (isset($this->connection) && $this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }

        parent::tearDown();
    }

    public function test_the_reference_deck_has_its_keys_its_rule_nodes_and_its_rival_family(): void
    {
        $deck = $this->reference();

        $body = $this->call((int) $deck->getId());

        self::assertResponseIsSuccessful();
        self::assertTrue($body['success']);
        self::assertSame(['revision' => $deck->getRevision()], $body['meta']);
        $data = $body['data'];
        self::assertSame($deck->getRevision(), $data['deck']['revision']);
        $keys = array_column($data['keys'], null, 'key');
        self::assertArrayHasKey('keyword:blocker', $keys);
        self::assertSame('keyword', $keys['keyword:blocker']['family']);
        self::assertSame(['11.28.2'], $keys['keyword:blocker']['rules']);
        self::assertSame(['11.14'], $keys['call:legend']['rules']);
        self::assertSame(['8.6.5'], $keys['gig:value_pair']['rules']);
        $rival = $keys['rival:keyword:go_solo'];
        self::assertTrue($rival['rival']);
        self::assertFalse($rival['unfed']);
        self::assertSame(['cards' => 0, 'copies' => 0], $rival['providers']);
        self::assertSame(['8.6.5', '11.14', '11.28.2'], array_column($data['rules'], 'rule'));
        self::assertSame(
            sprintf('/rules/11.14?game=%d', $this->game->getId()),
            array_column($data['rules'], 'path', 'rule')['11.14'],
        );
        $edges = array_column($data['edges'], 'role');
        self::assertContains('provides', $edges);
        self::assertContains('demands', $edges);
        self::assertContains(
            ['from' => 'rule:11.14', 'to' => 'key:call:legend', 'role' => 'provides', 'origins' => ['rule'],
                'sides' => [], 'forms' => []],
            $data['edges'],
        );
        $cards = array_column($data['cards'], null, 'name');
        self::assertSame('main', $cards['Riot Shield']['section']);
        self::assertContains(['key' => 'rival:keyword:go_solo', 'sides' => ['rival']], $cards['Riot Shield']['demands']);
        self::assertStringStartsWith('/cards/', (string) $cards['Riot Shield']['path']);
        self::assertSame($cards['Riot Shield']['path'].'/preview', $cards['Riot Shield']['preview']);
        self::assertSame(
            \count($data['keys']) + \count($data['cards']) + \count($data['rules']),
            $data['counts']['nodes'],
        );
        self::assertSame(\count($edges), $data['counts']['edges']);
    }

    public function test_two_calls_are_identical_to_the_byte_and_nothing_is_stored(): void
    {
        $deck = (int) $this->reference()->getId();
        $before = $this->connection->fetchOne('SELECT COUNT(*) FROM deck_analyse');

        $this->call($deck);
        $first = (string) $this->client->getResponse()->getContent();
        $this->call($deck);
        $second = (string) $this->client->getResponse()->getContent();

        self::assertSame($first, $second);
        self::assertSame($before, $this->connection->fetchOne('SELECT COUNT(*) FROM deck_analyse'));
    }

    public function test_an_unreadable_deck_is_a_422_with_the_reason_of_the_population(): void
    {
        $legends = 0;
        $deck = $this->copy(static function (DeckCard $line) use (&$legends): bool {
            return CyberpunkDeckSection::Legends->value !== $line->getSection() || ++$legends <= 2;
        });

        $body = $this->call($deck);

        self::assertResponseStatusCodeSame(422);
        self::assertFalse($body['success']);
        self::assertSame('INTERACTIONS_REFUSED', $body['error']['code']);
        self::assertSame('legends', $body['error']['reason']);
        self::assertSame(2, $body['error']['count']);
        self::assertSame('7.3', $body['error']['rule']);
    }

    public function test_an_illegal_but_readable_deck_is_drawn_on_its_current_state(): void
    {
        $main = 0;
        $deck = $this->copy(static function (DeckCard $line) use (&$main): bool {
            return CyberpunkDeckSection::Main->value !== $line->getSection() || ++$main <= 3;
        });

        $body = $this->call($deck);

        self::assertResponseIsSuccessful();
        $mainCards = array_filter($body['data']['cards'], static fn (array $card): bool => 'main' === $card['section']);
        self::assertLessThanOrEqual(3, \count($mainCards));
        self::assertSame(1, $body['meta']['revision']);
    }

    public function test_a_deck_of_another_game_or_no_deck_answers_404(): void
    {
        $other = (new Game())->setName('Autre jeu')->setSlug('cyberpunk_e5_4_4_other');
        $this->entityManager()->persist($other);
        $foreign = (new Deck())->setName('E5 4.4 other')->setGame($other);
        $this->entityManager()->persist($foreign);
        $this->entityManager()->flush();

        foreach ([(int) $foreign->getId(), 999999999] as $id) {
            $body = $this->call($id);
            self::assertResponseStatusCodeSame(404);
            self::assertSame('UNKNOWN_DECK', $body['error']['code']);
        }
    }

    /** @return array<string, mixed> */
    private function call(int $deck): array
    {
        $this->client->request('GET', sprintf('/api/cyberpunk/decks/%d/interactions', $deck));
        self::assertResponseHeaderSame('Content-Type', 'application/json');
        $body = json_decode((string) $this->client->getResponse()->getContent(), true);
        self::assertIsArray($body);

        return $body;
    }

    private function reference(): Deck
    {
        $deck = $this->entityManager()->getRepository(Deck::class)->findOneBy(
            ['game' => $this->game, 'name' => self::REFERENCE_DECK, 'imported' => true],
        );
        if (!$deck instanceof Deck) {
            self::markTestSkipped('The reference deck is not in the test database (make db-test).');
        }

        return $deck;
    }

    /**
     * A persisted copy of the reference deck holding the lines `$keep` accepts.
     *
     * @param callable(DeckCard): bool $keep
     */
    private function copy(callable $keep): int
    {
        $copy = (new Deck())->setName('E5 4.4 deck')->setGame($this->game);
        foreach ($this->reference()->getDeckCards() as $line) {
            if (!$keep($line)) {
                continue;
            }
            $copy->addDeckCard((new DeckCard())->setCard($line->getCard())->setQuantity($line->getQuantity())
                ->setSection((string) $line->getSection()));
        }
        $this->entityManager()->persist($copy);
        $this->entityManager()->flush();

        return (int) $copy->getId();
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
