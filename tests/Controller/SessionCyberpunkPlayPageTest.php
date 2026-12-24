<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Repository\UserRepository;
use App\User\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Cyberpunk E9/3.1 (ADR 0708) — the game page of a Cyberpunk session is the plugin's own template
 * (`session/cyberpunk_tcg/play.html.twig`, found by `SessionController::playTemplateOf()`, the controller unchanged):
 * the Night City layer copied under `public/cyberpunk/night-city/`, the page's own sheet, its modules under
 * `public/js/session-cyberpunk/`, and nothing of the board Mistral wrote (`public/design/cyberpunk/`).
 *
 * The page carries no state (`.agent/routing.md`): no card instance, no hand. What it carries is what the projection
 * does not name — the printed catalogue of the WHOLE corpus, keyed by the slug the state serves, so that nothing of a
 * seat's list is loaded — and the texts. No `style=""` anywhere in it.
 *
 * The decks are copies of the lists `make db-test` imports, written inside one transaction rolled back after each test.
 */
final class SessionCyberpunkPlayPageTest extends WebTestCase
{
    private const string CORPUS = __DIR__ . '/../../src/Plugin/CyberpunkTCG/Cards/cards.json';

    private KernelBrowser $client;

    private Connection $connection;

    private Game $game;

    private User $player;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $game = $this->entityManager()->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (!$game instanceof Game) {
            self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
        }
        $this->game = $game;
        $users = static::getContainer()->get(UserRepository::class);
        \assert($users instanceof UserRepository);
        $this->player = $users->findOneBy(['username' => 'player'])
            ?? self::markTestSkipped('Fixtures absentes — `make db-test`.');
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

    public function test_the_game_page_is_the_night_city_board_of_the_plugin(): void
    {
        $crawler = $this->client->request('GET', sprintf('/sessions/%d', $this->session()));

        self::assertResponseIsSuccessful();
        $board = $crawler->filter('.cp-night.cp-game[data-cyberpunk-board]');
        self::assertCount(1, $board, 'the Night City board, on its .cp-night container');
        self::assertStringEndsWith('/state', (string) $board->attr('data-state-url'));
        foreach (['p1', 'p2'] as $side) {
            self::assertCount(1, $crawler->filter(sprintf('.cp-bd__play > section.cp-mat[data-mat="%s"]', $side)));
        }
        self::assertCount(1, $crawler->filter('.cp-bd__play > .cp-gigs[data-gigs-band]'));
        self::assertCount(1, $crawler->filter('.cp-bd__play > .cp-hand[data-k="p1-hand"]'));
        self::assertCount(1, $crawler->filter('.cp-bd__play > .cp-hand-top[data-k="p2-hand"]'));
        $links = $crawler->filter('link[rel="stylesheet"]')->each(static fn ($link): string => (string) $link->attr('href'));
        self::assertContains('/cyberpunk/night-city/theme-cp-night.css', $links);
        self::assertContains('/css/cp-board.css', $links);
        self::assertSame(
            ['/js/session-cyberpunk/board.js'],
            $crawler->filter('script[type="module"]')->each(static fn ($script): string => (string) $script->attr('src')),
        );
        $html = (string) $this->client->getResponse()->getContent();
        self::assertStringNotContainsString('/design/cyberpunk/', $html, 'nothing of the board of Mistral');
        self::assertStringNotContainsString('style="', $crawler->filter('.cp-stage')->outerHtml(), 'no inline style');
        self::assertStringNotContainsString(
            'style=',
            (string) file_get_contents(__DIR__ . '/../../templates/session/cyberpunk_tcg/play.html.twig'),
        );
    }

    public function test_the_page_carries_the_whole_printed_corpus_and_no_state(): void
    {
        $crawler = $this->client->request('GET', sprintf('/sessions/%d', $this->session()));

        self::assertResponseIsSuccessful();
        $cards = (array) json_decode((string) $crawler->filter('[data-cyberpunk-board]')->attr('data-cards'), true);
        $corpus = (array) json_decode((string) file_get_contents(self::CORPUS), true, flags: JSON_THROW_ON_ERROR);
        $slugs = array_map(static fn (array $card): string => (string) $card['slug'], (array) $corpus['cards']);
        sort($slugs);
        $keys = array_keys($cards);
        sort($keys);
        self::assertSame($slugs, $keys, 'one entry per card of the corpus, keyed by the slug the state serves');
        self::assertSame(
            ['name' => 'Corpo Security', 'type' => 'Unit', 'color' => 'green'],
            array_intersect_key((array) $cards['corpo-security'], ['name' => 1, 'type' => 1, 'color' => 1]),
        );
        $html = (string) $this->client->getResponse()->getContent();
        self::assertDoesNotMatchRegularExpression('/\bs[01]-(m|l)\d\d?\b/', $html, 'no card instance in the HTML');
        $texts = (array) json_decode((string) $crawler->filter('[data-cyberpunk-board]')->attr('data-texts'), true);
        self::assertSame('TOUR {n}', $texts['turn.number'], 'a hole is left for the JS');
    }

    private function session(): int
    {
        $this->client->loginUser($this->player);
        $this->client->request(
            'POST',
            '/api/sessions',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode(['seats' => [
                ['deck' => $this->copy('gig control GGY')],
                ['deck' => $this->copy('Hanako Control BBG'), 'controller' => 'cpu'],
            ], 'seed' => 7], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(201);
        $body = (array) json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);

        return (int) $body['data']['sessionId'];
    }

    private function copy(string $name): int
    {
        $entityManager = $this->entityManager();
        $reference = $entityManager->getRepository(Deck::class)->findOneBy(['name' => $name, 'game' => $this->game])
            ?? self::markTestSkipped(sprintf('The list « %s » is not imported (make db-test).', $name));
        $rows = $reference->getDeckCards()->toArray();
        usort($rows, static fn (DeckCard $a, DeckCard $b): int => ($a->getId() ?? 0) <=> ($b->getId() ?? 0));
        $copy = (new Deck())->setName('E9 3.1 ' . $name)->setGame($this->game)
            ->setOwner($entityManager->find(User::class, $this->player->getId()));
        foreach ($rows as $row) {
            $copy->addDeckCard((new DeckCard())->setCard($row->getCard())->setQuantity($row->getQuantity())
                ->setSection((string) $row->getSection()));
        }
        $entityManager->persist($copy);
        $entityManager->flush();

        return (int) $copy->getId();
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
