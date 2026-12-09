<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\OnePieceCardGame\OnePieceGame;
use App\Repository\UserRepository;
use App\User\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Cyberpunk E8/4.1.1 (ADR 0686) — « New game » is hidden for a game whose sessions have no screen yet
 * (`GameSessionScreenlessInterface`), on the game's page and on `/sessions`, and its creation screen answers `404`
 * saying so; Riftbound and One Piece keep both buttons and their screen. `POST /api/sessions` creating a Cyberpunk
 * game is `GameSessionCyberpunkTest`'s first test, untouched.
 *
 * The One Piece game is not in `make db-test`: it is written here, inside a transaction rolled back after each test,
 * the technique of `SessionOnePiecePagesTest`.
 */
final class SessionNewGameScreenlessTest extends WebTestCase
{
    private KernelBrowser $client;

    private Connection $connection;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $users = static::getContainer()->get(UserRepository::class);
        \assert($users instanceof UserRepository);
        $player = $users->findOneBy(['username' => 'player']);
        if (!$player instanceof User) {
            self::markTestSkipped('Fixtures absentes — `make db-test`.');
        }
        $this->connection = $this->entityManager()->getConnection();
        $this->connection->beginTransaction();
        $this->client->loginUser($player);
    }

    protected function tearDown(): void
    {
        if (isset($this->connection) && $this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }

        parent::tearDown();
    }

    public function test_the_game_page_hides_new_game_for_cyberpunk_only(): void
    {
        foreach ($this->games() as $slug => [$game, $offered]) {
            $crawler = $this->client->request('GET', sprintf('/games/%d', (int) $game->getId()));

            self::assertResponseIsSuccessful();
            $links = $crawler->filter(sprintf('a[href$="/games/%d/sessions/new"]', (int) $game->getId()));
            self::assertCount($offered ? 1 : 0, $links, $slug);
            self::assertStringContainsString('Browse games', $crawler->filter('.rb-pagehead__actions')->text());
        }
    }

    public function test_the_session_list_hides_new_game_for_cyberpunk_only(): void
    {
        foreach ($this->games() as $slug => [$game, $offered]) {
            $crawler = $this->client->request('GET', '/sessions?game=' . (int) $game->getId());

            self::assertResponseIsSuccessful();
            $button = $crawler->filter('.rb-pagehead__actions a.btn-primary');
            self::assertCount($offered ? 1 : 0, $button, $slug);
        }
        $crawler = $this->client->request('GET', '/sessions?game=0');
        self::assertCount(1, $crawler->filter('.rb-pagehead__actions a.btn-primary'), 'all games: the list of games');
    }

    public function test_the_creation_screen_answers_404_for_cyberpunk_and_says_why(): void
    {
        [$cyberpunk] = $this->games()[CyberpunkGame::SLUG];

        $this->client->request('GET', sprintf('/games/%d/sessions/new', (int) $cyberpunk->getId()));

        self::assertResponseStatusCodeSame(404);
        self::assertStringContainsString(
            'games have no game screen yet',
            (string) $this->client->getResponse()->getContent(),
        );
    }

    public function test_the_creation_screen_stays_open_for_riftbound_and_one_piece(): void
    {
        foreach ([OnePieceGame::SLUG, 'riftbound'] as $slug) {
            [$game] = $this->games()[$slug];

            $this->client->request('GET', sprintf('/games/%d/sessions/new', (int) $game->getId()));

            self::assertResponseIsSuccessful($slug);
        }
    }

    /** @return array<string, array{Game, bool}> each game, and whether « New game » is offered for it */
    private function games(): array
    {
        $repository = $this->entityManager()->getRepository(Game::class);
        $games = [];
        foreach (['riftbound' => true, CyberpunkGame::SLUG => false] as $slug => $offered) {
            $game = $repository->findOneBy(['slug' => $slug]);
            if (!$game instanceof Game) {
                self::markTestSkipped(sprintf('No %s game in the test database (make db-test).', $slug));
            }
            $games[$slug] = [$game, $offered];
        }
        $onePiece = $repository->findOneBy(['slug' => OnePieceGame::SLUG]);
        if (!$onePiece instanceof Game) {
            $onePiece = (new Game())->setName(OnePieceGame::NAME)->setSlug(OnePieceGame::SLUG);
            $this->entityManager()->persist($onePiece);
            $this->entityManager()->flush();
        }
        $games[OnePieceGame::SLUG] = [$onePiece, true];

        return $games;
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
