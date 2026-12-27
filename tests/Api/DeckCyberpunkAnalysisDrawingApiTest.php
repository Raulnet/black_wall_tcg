<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckAnalyse;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing\CyberpunkInteractionMatrix;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing\CyberpunkInteractionSankey;
use App\Plugin\CyberpunkTCG\Deck\Build\Analysis\CyberpunkBuildAnalysis;
use App\Plugin\CyberpunkTCG\Deck\Build\Interaction\CyberpunkBuildInteractions;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Repository\UserRepository;
use App\User\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Environment;

/**
 * The drawing of a Cyberpunk deck's analysis for the builder's drawer (cyberpunk E6/4.1, ADR 0633):
 * `GET /api/cyberpunk/decks/{id}/analysis/drawing` answers ONE HTML fragment — the tabs, the « Summary » panel, the
 * families, the legality summary — its state on its root (`none`, `stale`, `current`), and the refusals of the
 * analysis route in its JSON envelope.
 *
 * cyberpunk E7/4.1 (ADR 0655): « Interactions » also carries, hidden, the matrix drawn (`[data-cp-view="matrix"]`) and
 * the Sankey's nodes and links (`script[data-cp-sankey]`, beside `[data-cp-view="sankey"]`), from the same read.
 *
 * Everything is written inside one transaction on the corpus `make db-test` loads, rolled back after each test —
 * `db-test` stores no analysis (ADR 0162), so the ten lists are analysed here and the analyses rolled back.
 */
final class DeckCyberpunkAnalysisDrawingApiTest extends WebTestCase
{
    private const string REFERENCE_DECK = 'gig control GGY';

    /** The seven families of the design, in its order, then the anchor of the legality summary. */
    private const array FAMILIES = ['draw', 'cost', 'legends', 'gigs', 'effects', 'attack', 'inter'];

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
        $this->player = $this->account();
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

    public function test_a_deck_never_analysed_is_drawn_without_a_figure_and_without_an_account(): void
    {
        $deck = $this->copy();

        $html = $this->drawing($deck);

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'text/html; charset=UTF-8');
        self::assertStringStartsWith(
            sprintf('<div data-cp-drawing data-cp-deck="%d" data-cp-revision="1" data-cp-state="none">', $deck),
            $html,
        );
        self::assertSame(['summary', 'inter', 'legal'], $this->tabs($html));
        self::assertStringContainsString('No analysis is stored for this deck: no figure is shown.', $html);
        self::assertStringContainsString('<section class="rb-cp-anfam" id="dw-an-inter" data-cp-family="inter">', $html);
        self::assertStringContainsString('data-cp-supply', $html);
        self::assertStringNotContainsString('data-cp-seat=', $html);
        self::assertStringNotContainsString('rb-stat__value', $html);
        self::assertStringContainsString('<details class="rb-cp-legalsum" id="dw-an-legal">', $html);
        self::assertStringContainsString('<div id="dw-an-inter-matrix" data-cp-view="matrix" hidden>', $html);
        self::assertStringContainsString('<div id="dw-an-inter-sankey" data-cp-view="sankey" hidden></div>', $html);
        self::assertSame(0, $this->stored($deck), 'a read computes nothing');
    }

    public function test_a_stored_analysis_is_drawn_with_its_seats_its_seven_families_and_its_tabs(): void
    {
        $deck = $this->copy();
        $this->analyse($deck);

        $html = $this->drawing($deck);

        self::assertResponseIsSuccessful();
        $root = sprintf(
            '<div data-cp-drawing data-cp-deck="%d" data-cp-revision="1" data-cp-state="current"'
            . ' data-cp-analysed-revision="1" data-cp-seats="first second" data-cp-seat="first">',
            $deck,
        );
        self::assertStringStartsWith($root, $html);
        self::assertSame(['summary', ...self::FAMILIES, 'legal'], $this->tabs($html));
        foreach (self::FAMILIES as $family) {
            self::assertStringContainsString(sprintf('id="dw-an-%s"', $family), $html);
        }
        self::assertStringContainsString('<div data-cp-seat="second" aria-label="Second player" hidden>', $html);
        self::assertStringContainsString('id="dw-an-second-draw"', $html);
        self::assertStringContainsString('<div class="rb-cp-synth" data-cp-synthesis="current">', $html);
        self::assertStringContainsString('<div class="rb-cp-drawersum mb-0">', $html);
        self::assertStringNotContainsString('rb-frame', $html, 'the « Summary » tab has no frame');
        self::assertSame(1, $this->stored($deck), 'a read stores nothing more');
    }

    public function test_a_moved_deck_draws_its_stored_analysis_as_outdated(): void
    {
        $deck = $this->copy();
        $this->analyse($deck);
        $entity = $this->entityManager()->find(Deck::class, $deck);
        \assert($entity instanceof Deck);
        $entity->touch();
        $this->entityManager()->flush();

        $html = $this->drawing($deck);

        self::assertResponseIsSuccessful();
        self::assertStringContainsString(
            'data-cp-revision="2" data-cp-state="stale" data-cp-analysed-revision="1" data-cp-stale-because="deck"',
            $html,
        );
        self::assertStringContainsString('Outdated analysis — the deck changed since it was analysed.', $html);
        self::assertStringContainsString('rb-stat__value', $html, 'the stored figures stay drawn');
        self::assertSame(1, substr_count($html, 'data-cp-view="matrix"'), 'the matrix stays drawn once');
        self::assertSame(1, substr_count($html, 'data-cp-sankey'), 'the Sankey stays served once');
    }

    public function test_an_unreadable_deck_is_a_422_in_the_json_envelope(): void
    {
        $legends = 0;
        $deck = $this->copy(static function (DeckCard $line) use (&$legends): bool {
            return CyberpunkDeckSection::Legends->value !== $line->getSection() || ++$legends <= 2;
        });

        $body = json_decode($this->drawing($deck), true);

        self::assertResponseStatusCodeSame(422);
        self::assertIsArray($body);
        self::assertFalse($body['success']);
        self::assertSame('ANALYSIS_REFUSED', $body['error']['code']);
        self::assertSame('legends', $body['error']['reason']);
        self::assertSame(2, $body['error']['count']);
        self::assertSame('7.3', $body['error']['rule']);
    }

    public function test_a_deck_of_another_game_or_no_deck_answers_404(): void
    {
        $other = (new Game())->setName('Autre jeu')->setSlug('cyberpunk_e6_4_1_other');
        $this->entityManager()->persist($other);
        $foreign = (new Deck())->setName('E6 4.1 other')->setGame($other);
        $this->entityManager()->persist($foreign);
        $this->entityManager()->flush();

        foreach ([(int) $foreign->getId(), 999999999] as $id) {
            $body = json_decode($this->drawing($id), true);
            self::assertResponseStatusCodeSame(404);
            self::assertIsArray($body);
            self::assertSame('UNKNOWN_DECK', $body['error']['code']);
        }
    }

    public function test_the_eight_lists_are_drawn_and_every_link_leads_to_an_anchor_of_the_fragment(): void
    {
        $decks = $this->entityManager()->getRepository(Deck::class)->findBy(['game' => $this->game, 'imported' => true]);
        self::assertCount(10, $decks);
        foreach ($decks as $deck) {
            $name = (string) $deck->getName();
            $this->analyse((int) $deck->getId());
            $html = $this->drawing((int) $deck->getId());

            self::assertResponseIsSuccessful($name);
            self::assertStringContainsString('data-cp-state="current"', $html, $name);
            self::assertSame(['summary', ...self::FAMILIES, 'legal'], $this->tabs($html), $name);
            preg_match_all('/\sid="([^"]+)"/', $html, $ids);
            self::assertSame(array_unique($ids[1]), $ids[1], $name . ': an anchor is drawn once');
            preg_match_all('/href="#([^"]+)"/', $html, $links);
            foreach (array_unique($links[1]) as $anchor) {
                self::assertContains($anchor, $ids[1], $name . ': #' . $anchor);
                self::assertStringStartsWith('dw-', $anchor, $name);
            }
            self::assertMatchesRegularExpression('/The \d+ lines of the checklist hold/', $html, $name);
        }
    }

    public function test_the_eight_lists_carry_the_matrix_and_the_sankey_hidden_beside_the_table(): void
    {
        $decks = $this->entityManager()->getRepository(Deck::class)
            ->findBy(['game' => $this->game, 'imported' => true]);
        self::assertCount(10, $decks);
        $interactions = static::getContainer()->get(CyberpunkBuildInteractions::class);
        $twig = static::getContainer()->get(Environment::class);
        \assert($interactions instanceof CyberpunkBuildInteractions && $twig instanceof Environment);
        foreach ($decks as $deck) {
            $name = (string) $deck->getName();
            $html = $this->drawing((int) $deck->getId());
            self::assertResponseIsSuccessful($name);
            $served = $interactions->of($deck);
            $matrix = $twig->render('deck/cyberpunk_tcg/analysis/_matrix.html.twig', [
                'matrix' => (new CyberpunkInteractionMatrix())->matrix($served),
            ]);
            $family = (new Crawler($html))->filter('#dw-an-inter[data-cp-family="inter"]');
            self::assertCount(1, $family->filter('[data-cp-supply]'), $name);
            $matrixPlace = '#dw-an-inter-matrix[data-cp-view="matrix"][hidden] [data-cp-matrix]';
            self::assertCount(1, $family->filter($matrixPlace), $name);
            self::assertCount(1, $family->filter('#dw-an-inter-sankey[data-cp-view="sankey"][hidden]'), $name);
            $sankeyButton = 'button[data-cp-view-open="sankey"][aria-controls="dw-an-inter-sankey"]';
            self::assertCount(1, $family->filter($sankeyButton), $name . ': the Sankey\'s button (E7/5.2)');
            self::assertStringContainsString($matrix, $html, $name . ': the matrix as its template draws it');
            $script = $family->filter('script[type="application/json"][data-cp-sankey]');
            self::assertCount(1, $script, $name);
            self::assertSame(
                (new CyberpunkInteractionSankey())->sankey($served),
                json_decode($script->text(), true, flags: \JSON_THROW_ON_ERROR),
                $name,
            );
            self::assertSame(1, substr_count($html, '</script>'), $name . ': no served text closes the script');
        }
    }

    private function drawing(int $deck): string
    {
        $this->client->request('GET', sprintf('/api/cyberpunk/decks/%d/analysis/drawing', $deck));

        return (string) $this->client->getResponse()->getContent();
    }

    /** @return list<string> the `data-goto` of the tab bar, in its order */
    private function tabs(string $html): array
    {
        self::assertSame(1, preg_match('/<nav class="rb-cp-annav" data-cp-tabs[^>]*>(.*?)<\/nav>/s', $html, $nav));
        preg_match_all('/data-goto="([a-z]+)"/', $nav[1], $tabs);

        return $tabs[1];
    }

    private function analyse(int $deck): void
    {
        $analysis = static::getContainer()->get(CyberpunkBuildAnalysis::class);
        $entity = $this->entityManager()->find(Deck::class, $deck);
        \assert($analysis instanceof CyberpunkBuildAnalysis && $entity instanceof Deck);
        $analysis->run($entity);
    }

    private function stored(int $deck): int
    {
        return \count($this->entityManager()->getRepository(DeckAnalyse::class)->findBy(['deck' => $deck]));
    }

    /**
     * A persisted copy of the reference deck owned by the player, holding the lines `$keep` accepts (all by default).
     *
     * @param (callable(DeckCard): bool)|null $keep
     */
    private function copy(?callable $keep = null): int
    {
        $entityManager = $this->entityManager();
        $reference = $entityManager->getRepository(Deck::class)->findOneBy(
            ['game' => $this->game, 'name' => self::REFERENCE_DECK, 'imported' => true],
        );
        if (!$reference instanceof Deck) {
            self::markTestSkipped('The reference deck is not in the test database (make db-test).');
        }
        $copy = (new Deck())->setName('E6 4.1 deck')->setGame($this->game)
            ->setOwner($entityManager->find(User::class, $this->player->getId()));
        foreach ($reference->getDeckCards() as $line) {
            if ($keep !== null && !$keep($line)) {
                continue;
            }
            $card = $line->getCard();
            \assert($card !== null);
            $copy->addDeckCard((new DeckCard())->setCard($card)->setQuantity($line->getQuantity())
                ->setSection((string) $line->getSection()));
        }
        $entityManager->persist($copy);
        $entityManager->flush();

        return (int) $copy->getId();
    }

    private function account(): User
    {
        $users = static::getContainer()->get(UserRepository::class);
        \assert($users instanceof UserRepository);
        $user = $users->findOneBy(['username' => 'player']);
        if ($user === null) {
            self::markTestSkipped('Fixtures absentes — lancer `make db-test`.');
        }

        return $user;
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
