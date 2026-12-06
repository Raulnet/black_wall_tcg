<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Card\Entity\Card;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Deck\Service\DeckAnalyseService;
use App\Core\Game\Entity\Game;
use App\Repository\GameRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * `/decks` and the page of a deck read a One Piece deck (one-piece E2/5.1): the Leader, then the deck by category, the
 * checklist of `OnePieceDeckLegality` — and nothing the game cannot do (no analysis link, no browse link its catalogue
 * would ignore, no Riftbound command in an empty state). Its builder is `DeckBuilderDelegationTest`'s.
 *
 * The game, its cards and the deck live in a transaction rolled back after each test ({@see CardListOnePieceFixture}):
 * `make db-test` loads no One Piece game. The deck holds the fixture's red Leader `OP16-001` and fifty black cards of
 * the generated Set — fifty cards, at most four per number, and a colour every one of them breaks (5.1.2.2).
 */
final class DeckOnePiecePagesTest extends WebTestCase
{
    use CardListOnePieceFixture;

    private Game $game;

    protected function setUp(): void
    {
        $this->startOnePiece();
        $this->game = $this->onePieceGame();
    }

    protected function tearDown(): void
    {
        $this->rollBackOnePiece();

        parent::tearDown();
    }

    public function test_the_page_of_a_deck_shows_its_leader_its_fifty_cards_and_its_checklist(): void
    {
        $crawler = $this->page(sprintf('/decks/%d', $this->deck()));

        self::assertSame('Portgas D. Ace', trim($crawler->filter('[data-leader-name]')->text()));
        self::assertStringContainsString('1 / 1', $crawler->filter('[data-deck-section="leader"]')->text());
        self::assertStringContainsString('50 / 50', $crawler->filter('[data-deck-section="main"]')->text());
        self::assertCount(13, $crawler->filter('[data-deck-line]'), 'Thirteen numbers, one line each.');
        self::assertStringContainsString('OP99-001', $crawler->filter('[data-deck-line]')->first()->text());
        self::assertStringContainsString('Personnage', $crawler->filter('[data-deck-section="main"]')->text());
        self::assertStringContainsString('51 cards', $crawler->filter('.rb-deckhead__sub')->text());

        $checklist = $crawler->filter('.rb-legality');
        self::assertCount(1, $checklist);
        self::assertStringContainsString('Deck : 50 cartes', $checklist->text());
        self::assertStringContainsString('5.1.2.2', $checklist->text());
        self::assertGreaterThan(0, $checklist->filter('.rb-legality__row--fail')->count(), 'Black cards, red Leader.');
        self::assertSame('Legality', trim($crawler->filter('.rb-deck-aside .rb-hud-title')->first()->text()));
    }

    public function test_the_page_offers_nothing_the_game_cannot_do(): void
    {
        $crawler = $this->page(sprintf('/decks/%d', $this->deck()));

        self::assertStringNotContainsString('Analyse complète', $crawler->filter('.rb-deckhead__actions')->text());
        // The One Piece catalogue does not read `deck=`: the link would list the whole corpus.
        self::assertStringNotContainsString('Browse', $crawler->filter('.rb-deckhead__actions')->text());
        self::assertStringContainsString('No analysis for this game', $crawler->filter('.rb-deck-aside')->text());
        self::assertStringNotContainsString('Never analysed', $crawler->filter('.rb-deck-aside')->text());
        self::assertCount(0, $crawler->filter('a[href$="/analyse"]'));
        // Its game has a builder: the only `/build` link is « Edit » (ecrans E2/5.1, ADR 0623).
        $build = $crawler->filter('a[href$="/build"]');
        self::assertCount(1, $build);
        self::assertSame('Edit', trim($build->text()));
    }

    /**
     * A One Piece deck WITH a stored analysis reads as before E3/3.1 (one-piece E3/4.1, ADR 0204): its game knows how
     * to analyse a deck, not how to show the analysis — the summary column reads Riftbound's named columns, and would
     * be a frame of dashes.
     */
    public function test_an_analysed_deck_shows_no_summary_and_no_analysis_link(): void
    {
        $deck = $this->deck();
        $this->analyse($deck);

        $crawler = $this->page(sprintf('/decks/%d', $deck));

        self::assertStringNotContainsString('Analyse complète', $crawler->filter('.rb-deckhead__actions')->text());
        self::assertStringContainsString('No analysis for this game', $crawler->filter('.rb-deck-aside')->text());
        self::assertStringNotContainsString('Rune consistency', $crawler->filter('.rb-deck-aside')->text());
        self::assertStringNotContainsString('Analysis ·', $crawler->filter('.rb-deck-aside')->text());
        self::assertCount(0, $crawler->filter('a[href$="/analyse"]'));
    }

    /** The analysis page renders Riftbound's twenty-seven KPI: a One Piece deck, analysed or not, gets a 404. */
    public function test_the_analysis_page_of_a_one_piece_deck_is_a_404(): void
    {
        $deck = $this->deck();
        $this->client->request('GET', sprintf('/decks/%d/analyse', $deck));
        self::assertResponseStatusCodeSame(404);

        $this->analyse($deck);
        $this->client->request('GET', sprintf('/decks/%d/analyse', $deck));
        self::assertResponseStatusCodeSame(404);
    }

    /** The list's analysis criterion is generic and true for One Piece: analysed is neither missing nor outdated. */
    public function test_the_list_criterion_sees_an_analysed_deck_as_current(): void
    {
        $deck = $this->deck();
        $missing = sprintf('/decks?game=%d&analysis=missing', $this->game->getId());
        self::assertStringContainsString('E2 5.1 One Piece deck', $this->page($missing)->filter('main')->text());

        $this->analyse($deck);
        $list = $this->page(sprintf('/decks?game=%d', $this->game->getId()));
        self::assertStringContainsString('E2 5.1 One Piece deck', $list->filter('[data-deck-list]')->text());
        self::assertStringNotContainsString('Rune consistency', $list->filter('main')->text());
        foreach (['missing', 'outdated'] as $criterion) {
            $url = sprintf('/decks?game=%d&analysis=%s', $this->game->getId(), $criterion);
            self::assertStringNotContainsString('E2 5.1 One Piece deck', $this->page($url)->filter('main')->text());
        }
    }

    public function test_the_text_view_is_the_import_format(): void
    {
        $crawler = $this->page(sprintf('/decks/%d?view=text', $this->deck()));

        $text = $crawler->filter('pre.rb-decktext')->text();
        self::assertStringStartsWith('1xOP16-001 Portgas D. Ace', $text);
        self::assertStringContainsString('4xOP99-001 Carte d\'essai 0', $text);
    }

    public function test_the_list_names_the_deck_and_its_empty_state_names_the_game_command(): void
    {
        $empty = $this->page(sprintf('/decks?game=%d', $this->game->getId()));
        self::assertStringContainsString('onepiece:decks:import', $empty->filter('.rb-empty')->text());
        self::assertStringNotContainsString('riftbound:decks:import', $empty->filter('main')->text());

        $this->deck();
        $list = $this->page(sprintf('/decks?game=%d', $this->game->getId()));
        self::assertStringContainsString('E2 5.1 One Piece deck', $list->filter('[data-deck-list]')->text());
    }

    /** « New deck » is offered on the list of a game that has a builder — One Piece's own since E2/1.4 (ADR 0197). */
    public function test_the_list_of_a_game_with_a_builder_offers_a_new_deck(): void
    {
        $users = static::getContainer()->get(UserRepository::class);
        \assert($users instanceof UserRepository);
        $user = $users->findOneBy(['username' => 'player']);
        if ($user === null) {
            self::markTestSkipped('Fixtures absentes — lancer `make db-test`.');
        }
        $this->client->loginUser($user);

        $onePiece = $this->page(sprintf('/decks?game=%d', $this->game->getId()));
        self::assertCount(1, $onePiece->filter('form[action$="/decks/new"]'));

        $riftbound = $this->riftboundGame();
        $list = $this->page(sprintf('/decks?game=%d', $riftbound->getId()));
        self::assertCount(1, $list->filter('form[action$="/decks/new"]'));
    }

    /** The same page for a Riftbound deck keeps what only Riftbound can do. */
    public function test_a_riftbound_deck_keeps_its_analysis_link_and_its_duel_checklist(): void
    {
        $riftbound = $this->riftboundGame();
        $card = $this->entityManager()->getRepository(Card::class)->findOneBy(['game' => $riftbound]);
        self::assertNotNull($card);

        $crawler = $this->page(sprintf('/decks/%d', $this->persistDeck($riftbound, [['main', $card, 1]])));

        self::assertStringContainsString('Analyse complète', $crawler->filter('.rb-deckhead__actions')->text());
        self::assertSame('Legality — Duel', trim($crawler->filter('.rb-deck-aside .rb-hud-title')->first()->text()));
        self::assertStringContainsString('Never analysed', $crawler->filter('.rb-deck-aside')->text());
    }

    /** A real analysis, the one `app:deck:analyse` stores — One Piece's analyser, not a hand-written row. */
    private function analyse(int $deckId): void
    {
        $service = static::getContainer()->get(DeckAnalyseService::class);
        \assert($service instanceof DeckAnalyseService);
        $deck = $this->entityManager()->find(Deck::class, $deckId);
        self::assertNotNull($deck);
        self::assertTrue($service->supports($deck), 'One Piece has an analyser since E3/3.1.');

        $service->analyse($deck);
        $this->entityManager()->clear();
    }

    private function deck(): int
    {
        $lines = [['leader', $this->card('OP16-001'), 1]];
        for ($i = 1; $i <= 13; ++$i) {
            $lines[] = ['main', $this->card(sprintf('OP99-%03d', $i)), $i === 13 ? 2 : 4];
        }

        return $this->persistDeck($this->game, $lines);
    }

    /** @param list<array{string, Card, int}> $lines */
    private function persistDeck(Game $game, array $lines): int
    {
        $entityManager = $this->entityManager();
        $deck = (new Deck())->setName('E2 5.1 One Piece deck')->setImported(true)
            ->setGame($entityManager->find(Game::class, $game->getId()));
        foreach ($lines as [$section, $card, $quantity]) {
            $line = (new DeckCard())->setCard($card)->setSection($section)->setQuantity($quantity);
            $deck->addDeckCard($line);
            $entityManager->persist($line);
        }
        $entityManager->persist($deck);
        $entityManager->flush();

        return (int) $deck->getId();
    }

    private function card(string $number): Card
    {
        $card = $this->entityManager()->find(Card::class, $this->onePieceCardId($this->game, $number));
        self::assertNotNull($card);

        return $card;
    }

    private function riftboundGame(): Game
    {
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);
        $game = $games->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('Corpus absent — lancer `make db-test`.');
        }

        return $game;
    }

    private function page(string $url): Crawler
    {
        $crawler = $this->client->request('GET', $url);
        self::assertResponseIsSuccessful($url);

        return $crawler;
    }
}
