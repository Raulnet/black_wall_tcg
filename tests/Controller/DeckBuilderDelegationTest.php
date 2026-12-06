<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Classification;
use App\Core\Game\Entity\Game;
use App\Repository\DeckRepository;
use App\Repository\GameRepository;
use App\Repository\UserRepository;
use App\User\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * `/decks/new` and `/decks/{id}/build` resolve the builder of a game (`DeckBuilderInterface`, one-piece E2/1.4,
 * ADR 0197): One Piece reaches its own screen, Riftbound stays on the default path, and a game without a builder has
 * neither button nor route that answers.
 *
 * Everything is written inside the transaction of {@see CardListOnePieceFixture}, rolled back after each test.
 */
final class DeckBuilderDelegationTest extends WebTestCase
{
    use CardListOnePieceFixture;

    private Game $game;

    private User $user;

    protected function setUp(): void
    {
        $this->startOnePiece();
        $this->game = $this->onePieceGame(false);

        $users = static::getContainer()->get(UserRepository::class);
        \assert($users instanceof UserRepository);
        $user = $users->findOneBy(['username' => 'player']);
        if ($user === null) {
            self::markTestSkipped('Fixtures absentes — lancer `make db-test`.');
        }
        $this->user = $user;
        $this->client->loginUser($user);
    }

    protected function tearDown(): void
    {
        $this->rollBackOnePiece();

        parent::tearDown();
    }

    public function test_a_new_deck_under_one_piece_is_a_one_piece_deck_of_its_owner_and_opens_its_screen(): void
    {
        $list = $this->page(sprintf('/decks?game=%d', $this->game->getId()));
        self::assertCount(1, $list->filter('form[action$="/decks/new"]'));

        $deck = $this->createDraft('Mon deck OP');

        self::assertSame($this->game->getId(), $deck->getGame()?->getId());
        self::assertSame($this->user->getId(), $deck->getOwner()?->getId());
        self::assertFalse($deck->isImported());

        $screen = $this->page(sprintf('/decks/%d/build', $deck->getId()));
        self::assertCount(1, $screen->filter('#op-deckbuilder[data-deck-writable="1"]'));
        self::assertCount(0, $screen->filter('#deckbuilder'), 'Not the Riftbound builder.');
        // The screen of one-piece E2/5.2: its own module, its own sheet, its own API — nothing of the default path.
        self::assertCount(1, $screen->filter('script[type="module"][src="/js/deckbuilder-onepiece/index.js"]'));
        self::assertCount(1, $screen->filter('link[href="/css/deck-build-op.css"]'));
        self::assertCount(0, $screen->filter('script[src="/js/deckbuilder/index.js"]'));
        self::assertCount(1, $screen->filter(sprintf(
            '#op-deckbuilder[data-api-url="/api/onepiece/decks/%d"]',
            $deck->getId(),
        )));
        self::assertCount(1, $screen->filter('[data-verdict]'));
        self::assertCount(1, $screen->filter(sprintf('a[data-done][href="/decks/%d"]', $deck->getId())));
        // E2/5.4: the analysis drawer and its handle, filled by the module from `…/analysis` — no number in the HTML.
        self::assertCount(1, $screen->filter('#op-analysis [data-analysis]:empty'));
        self::assertCount(1, $screen->filter('[data-verdict] [data-analysis-handle][data-bs-target="#op-analysis"]'));
        // E8/5.1: its tab bar and its panels, empty — the tabs are the module's, one per family the server serves.
        self::assertCount(1, $screen->filter('#op-analysis ul[role="tablist"][data-analysis-tabs]:empty'));
        self::assertCount(1, $screen->filter('#op-analysis [data-analysis-panels]:empty'));

        $list = $this->page(sprintf('/decks?game=%d', $this->game->getId()));
        self::assertCount(1, $list->filter(sprintf('a[href$="/decks/%d/build"]', $deck->getId())));
    }

    public function test_a_new_deck_under_riftbound_stays_on_the_default_path(): void
    {
        $riftbound = $this->gameBySlug('riftbound');
        if ($riftbound === null) {
            self::markTestSkipped('Corpus absent — lancer `make db-test`.');
        }
        $this->page(sprintf('/decks?game=%d', $riftbound->getId()));

        $deck = $this->createDraft('Mon deck RB');

        self::assertSame('riftbound', $deck->getGame()?->getSlug());
        $screen = $this->page(sprintf('/decks/%d/build', $deck->getId()));
        self::assertCount(1, $screen->filter('#deckbuilder[data-game-slug="riftbound"]'));
        self::assertCount(0, $screen->filter('#op-analysis, [data-analysis-handle]'), 'Nothing of One Piece here.');
    }

    /**
     * A new deck under Cyberpunk TCG goes through the common route without changing it (cyberpunk E4/5.2, ADR 0564):
     * `CyberpunkDeckBuilder` exists, so `POST /decks/new` creates a Cyberpunk deck and opens the plugin's screen.
     */
    public function test_a_new_deck_under_cyberpunk_is_a_cyberpunk_deck_and_opens_its_screen(): void
    {
        $cyberpunk = $this->gameBySlug('cyberpunk_tcg');
        if ($cyberpunk === null) {
            self::markTestSkipped('Corpus Cyberpunk absent — lancer `make db-test`.');
        }
        $list = $this->page(sprintf('/decks?game=%d', $cyberpunk->getId()));
        self::assertCount(1, $list->filter('form[action$="/decks/new"]'));

        $deck = $this->createDraft('Mon deck CP');

        self::assertSame('cyberpunk_tcg', $deck->getGame()?->getSlug());
        self::assertSame($this->user->getId(), $deck->getOwner()?->getId());
        $screen = $this->page(sprintf('/decks/%d/build', $deck->getId()));
        self::assertCount(1, $screen->filter('#cp-deckbuilder[data-deck-writable="1"]'));
        self::assertCount(0, $screen->filter('#deckbuilder, #op-deckbuilder'));
        self::assertCount(1, $screen->filter('script[type="module"][src="/js/deckbuilder-cyberpunk/index.js"]'));
    }

    /**
     * The Riftbound builder's type buttons are Riftbound's card types and no other game's (cyberpunk E1/1.3, ADR 0512):
     * a `cardType` of another game — written here so the test does not depend on the Cyberpunk import — is not one.
     */
    public function test_the_riftbound_builder_offers_the_card_types_of_riftbound_only(): void
    {
        $riftbound = $this->gameBySlug('riftbound');
        if ($riftbound === null) {
            self::markTestSkipped('Corpus absent — lancer `make db-test`.');
        }
        $onePiece = $this->entityManager()->find(Game::class, $this->game->getId());
        self::assertInstanceOf(Game::class, $onePiece);
        $foreign = (new Classification())->setGame($onePiece)
            ->setCategory(Classification::CATEGORY_CARD_TYPE)->setOriginId('program')->setName('Program (E1 1.3)');
        $this->entityManager()->persist($foreign);
        $this->entityManager()->flush();
        $this->page(sprintf('/decks?game=%d', $riftbound->getId()));

        $deck = $this->createDraft('Mon deck RB types');
        $screen = $this->page(sprintf('/decks/%d/build', $deck->getId()));

        $offered = array_map('intval', $screen->filter('[data-filter="type"]')->extract(['data-value']));
        $expected = array_map('intval', $this->entityManager()->getConnection()->fetchFirstColumn(
            'SELECT id FROM classification WHERE game_id = ? AND category = ? ORDER BY name',
            [$riftbound->getId(), Classification::CATEGORY_CARD_TYPE],
        ));
        self::assertSame($expected, $offered);
        self::assertNotContains((int) $foreign->getId(), $offered);
        self::assertSame(
            ['Battlefield', 'Gear', 'Legend', 'Rune', 'Spell', 'Unit'],
            array_map('trim', $screen->filter('[data-filter="type"]')->extract(['_text'])),
        );
    }

    /** The default path keeps its rule for an imported deck: the screen renders, marked read-only. */
    public function test_an_imported_one_piece_deck_opens_read_only(): void
    {
        $deck = $this->persistDeck($this->game, true);

        $screen = $this->page(sprintf('/decks/%d/build', $deck));
        self::assertCount(1, $screen->filter('#op-deckbuilder[data-deck-writable="0"]'));
        self::assertCount(1, $screen->filter('[data-deck-readonly]'));
    }

    public function test_a_game_without_a_builder_has_neither_button_nor_route(): void
    {
        $magic = $this->gameBySlug('magic') ?? $this->newGame('magic');
        $deck = $this->persistDeck($magic, false);

        $list = $this->client->request('GET', sprintf('/decks?game=%d', $magic->getId()));
        self::assertResponseIsSuccessful();
        self::assertCount(0, $list->filter('form[action$="/decks/new"]'));
        self::assertCount(0, $list->filter('a[href$="/build"]'), 'An owned deck of a game without builder.');

        $this->client->request('POST', '/decks/new', ['name' => 'Refusé']);
        self::assertResponseStatusCodeSame(404);

        $this->client->request('GET', sprintf('/decks/%d/build', $deck));
        self::assertResponseStatusCodeSame(404);
    }

    private function createDraft(string $name): Deck
    {
        $this->client->request('POST', '/decks/new', ['name' => $name]);
        self::assertResponseRedirects();
        $location = (string) $this->client->getResponse()->headers->get('Location');
        self::assertMatchesRegularExpression('#/decks/\d+/build$#', $location);

        $decks = static::getContainer()->get(DeckRepository::class);
        \assert($decks instanceof DeckRepository);
        $this->entityManager()->clear();
        $deck = $decks->findOneBy(['name' => $name]);
        self::assertNotNull($deck);
        self::assertStringEndsWith(sprintf('/decks/%d/build', $deck->getId()), $location);

        return $deck;
    }

    private function persistDeck(Game $game, bool $imported): int
    {
        $entityManager = $this->entityManager();
        $deck = (new Deck())->setName('E2 1.4 deck')->setImported($imported)
            ->setGame($entityManager->find(Game::class, $game->getId()))
            ->setOwner($entityManager->find(User::class, $this->user->getId()));
        $entityManager->persist($deck);
        $entityManager->flush();

        return (int) $deck->getId();
    }

    private function gameBySlug(string $slug): ?Game
    {
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);

        return $games->findOneBy(['slug' => $slug]);
    }

    private function newGame(string $slug): Game
    {
        $game = (new Game())->setName('Magic')->setSlug($slug);
        $this->entityManager()->persist($game);
        $this->entityManager()->flush();

        return $game;
    }

    private function page(string $url): Crawler
    {
        $crawler = $this->client->request('GET', $url);
        self::assertResponseIsSuccessful($url);

        return $crawler;
    }
}
