<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Deck\Entity\Deck;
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
 * THE SHEET OF A CYBERPUNK DECK AFTER THE DESIGN (cyberpunk E6/5.2, ADR 0629, ADR 0630, ADR 0643) — `/decks/{id}`
 * with the pieces of `CyberpunkDeckSheet`: the bar of the families, the head and the seven families under the list,
 * the folded legality and the synthesis in the column, the layer and the module.
 *
 * The four states each have their rendering, with a `200` and no figure invented: never analysed, analysed and up to
 * date (both seats, « Analyse again » for an account, disabled without one), outdated (the stored figures under the
 * outdated sentence), unreadable (the refusal in the server's words, no figure, no gesture). Every analysis is
 * computed inside a rolled-back transaction: `make db-test` analyses no list.
 *
 * cyberpunk E7/4.1 (ADR 0655): « Interactions » carries, hidden, the matrix drawn and the Sankey's data, for the eight
 * lists; the unreadable deck carries neither.
 */
final class DeckCyberpunkSheetTest extends WebTestCase
{
    private const string REFERENCE_DECK = 'Hanako Control BBG';

    private const array FAMILIES = ['draw', 'cost', 'legends', 'gigs', 'effects', 'attack'];

    private KernelBrowser $client;

    private Connection $connection;

    private Game $game;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $game = $this->entityManager()->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (!$game instanceof Game) {
            self::markTestSkipped('Corpus Cyberpunk absent — lancer `make db-test`.');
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

    public function test_a_deck_never_analysed_says_so_without_a_figure(): void
    {
        $crawler = $this->sheet($this->copy());

        $root = $crawler->filter('[data-cp-sheet]');
        self::assertSame('none', $root->attr('data-cp-state'));
        self::assertNull($root->attr('data-cp-seats'));
        self::assertStringContainsString('No analysis is stored for this deck', $root->text());
        self::assertCount(1, $crawler->filter('[data-cp-sheet] [data-cp-family="inter"]'), 'Interactions reads the deck');
        self::assertCount(0, $crawler->filter('[data-cp-sheet] [data-cp-seat]'));
        self::assertCount(0, $crawler->filter('.rb-stat__value'), 'no figure');
        self::assertSame(['Deck list', 'Interactions'], $this->navLinks($crawler));
        self::assertSame('none', $crawler->filter('.rb-deck-aside [data-cp-synthesis]')->attr('data-cp-synthesis'));
        self::assertCount(1, $crawler->filter('[data-cp-run]:not([disabled])'), 'anyone with an account runs it');
    }

    public function test_an_analysed_deck_shows_its_bar_its_two_seats_its_seven_families_and_its_synthesis(): void
    {
        $deck = $this->copy();
        $this->analyse($deck);
        $crawler = $this->sheet($deck);

        $root = $crawler->filter('[data-cp-sheet]');
        self::assertSame('current', $root->attr('data-cp-state'));
        self::assertSame('first second', $root->attr('data-cp-seats'));
        foreach (self::FAMILIES as $family) {
            self::assertCount(1, $crawler->filter(sprintf('#an-%s[data-cp-family="%s"]', $family, $family)), $family);
            self::assertCount(1, $crawler->filter(sprintf('#an-second-%s', $family)), $family);
            self::assertCount(1, $crawler->filter(sprintf('[data-annav] a[href="#an-%s"][data-goto]', $family)));
        }
        self::assertCount(1, $crawler->filter('#an-inter'));
        self::assertCount(1, $crawler->filter('#an-inter [data-cp-view="matrix"][hidden] [data-cp-matrix]'));
        self::assertCount(1, $crawler->filter('#an-inter script[data-cp-sankey] + [data-cp-view="sankey"][hidden]'));
        self::assertSame('Deck list', $this->navLinks($crawler)[0]);
        self::assertCount(8, $this->navLinks($crawler));
        self::assertCount(1, $crawler->filter('#deck-list'));
        self::assertCount(2, $crawler->filter('[data-cp-seat-switch] [data-seat]'));
        self::assertSame('Analyse again', trim($crawler->filter('[data-cp-run]')->text()));
        self::assertNull($crawler->filter('[data-cp-run]')->attr('disabled'));
        $aside = $crawler->filter('.rb-deck-aside');
        self::assertSame('Legality', trim($aside->filter('.rb-hud-title')->first()->text()));
        self::assertCount(1, $aside->filter('details.rb-cp-legalsum#an-legal:not([open])'), 'the legality is folded');
        self::assertCount(4, $aside->filter('[data-cp-synthesis="current"] .rb-stat__value'));
        foreach ($aside->filter('.rb-cp-signal[data-goto]') as $signal) {
            \assert($signal instanceof \DOMElement);
            $anchor = substr($signal->getAttribute('href'), 1);
            self::assertCount(1, $crawler->filter('#' . $anchor), $anchor . ' leads to a part of the sheet');
        }
        self::assertCount(0, $aside->filter('.rb-legality__row--fail'));
    }

    public function test_the_sheet_loads_its_layer_and_its_module_and_marks_the_list_for_the_cited_cards(): void
    {
        $deck = $this->copy();
        $this->analyse($deck);
        $crawler = $this->sheet($deck);

        self::assertCount(1, $crawler->filter('link[href="/css/deck-analysis-cp.css"]'));
        self::assertCount(1, $crawler->filter('script[type="module"][src="/js/deckbuilder-cyberpunk/sheet.js"]'));
        // cyberpunk E7/5.2 (ADR 0646): `d3-sankey` and its three dependencies, local, in their order, before the module.
        $sources = $crawler->filter('script[src]')->each(static fn (Crawler $s): string => (string) $s->attr('src'));
        $lib = array_values(array_filter($sources, static fn (string $src): bool => str_starts_with($src, '/lib/')));
        self::assertSame([
            '/lib/d3-sankey/d3-array.min.js',
            '/lib/d3-sankey/d3-path.min.js',
            '/lib/d3-sankey/d3-shape.min.js',
            '/lib/d3-sankey/d3-sankey.min.js',
        ], $lib);
        self::assertLessThan(
            array_search('/js/deckbuilder-cyberpunk/sheet.js', $sources, true),
            array_search('/lib/d3-sankey/d3-sankey.min.js', $sources, true),
        );
        foreach ($lib as $src) {
            self::assertFileExists(\dirname(__DIR__, 2) . '/public' . $src);
        }
        $lines = $crawler->filter('[data-deck-line][data-cp-card]');
        self::assertGreaterThan(0, $lines->count());
        $chips = $crawler->filter('.rb-cp-cardchip[data-card-id]');
        self::assertGreaterThan(0, $chips->count());
        $listed = $lines->each(static fn (Crawler $line): string => (string) $line->attr('data-cp-card'));
        foreach ($chips->each(static fn (Crawler $chip): string => (string) $chip->attr('data-card-id')) as $id) {
            self::assertContains($id, $listed, 'a chip names a card of the list by the same id');
        }
    }

    /** `d3-sankey` is loaded by the Cyberpunk sheet and builder only (cyberpunk E7/5.2, ADR 0646). */
    public function test_only_the_cyberpunk_sheet_and_builder_load_d3_sankey(): void
    {
        $root = \dirname(__DIR__, 2) . '/templates';
        $loading = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            \assert($file instanceof \SplFileInfo);
            if (str_contains((string) file_get_contents($file->getPathname()), '/lib/d3-sankey/')) {
                $loading[] = substr($file->getPathname(), \strlen($root) + 1);
            }
        }
        sort($loading);

        self::assertSame([
            'deck/cyberpunk_tcg/build.html.twig',
            'deck/cyberpunk_tcg/sheet/_javascripts.html.twig',
        ], $loading);
    }

    public function test_without_an_account_the_run_is_disabled_and_the_analysis_stays_readable(): void
    {
        $deck = $this->copy();
        $this->analyse($deck);
        $crawler = $this->sheet($deck, false);

        self::assertSame('current', $crawler->filter('[data-cp-sheet]')->attr('data-cp-state'));
        self::assertNotNull($crawler->filter('[data-cp-run]')->attr('disabled'));
        self::assertSame('Run again — with an account', $crawler->filter('[data-cp-run]')->attr('title'));
        $this->client->request('POST', sprintf('/api/cyberpunk/decks/%d/analysis', $deck), server: [
            'CONTENT_TYPE' => 'application/json',
        ], content: '{"revision": 1}');
        self::assertResponseStatusCodeSame(401, 'the server still refuses the run');
    }

    public function test_an_outdated_analysis_keeps_its_figures_under_the_outdated_sentence(): void
    {
        $deck = $this->copy();
        $this->analyse($deck);
        $entity = $this->entityManager()->find(Deck::class, $deck);
        \assert($entity instanceof Deck);
        $entity->touch();
        $this->entityManager()->flush();
        $crawler = $this->sheet($deck);

        self::assertSame('stale', $crawler->filter('[data-cp-sheet]')->attr('data-cp-state'));
        self::assertStringContainsString('Outdated analysis', $crawler->filter('[data-cp-sheet] [data-cp-head]')->text());
        self::assertSame('stale', $crawler->filter('.rb-deck-aside [data-cp-synthesis]')->attr('data-cp-synthesis'));
        self::assertCount(4, $crawler->filter('.rb-deck-aside .rb-stat__value'), 'the stored figures stay');
    }

    public function test_an_unreadable_deck_says_the_refusal_without_a_figure_nor_a_gesture(): void
    {
        $legends = 0;
        $deck = $this->copy(static function (DeckCard $line) use (&$legends): bool {
            return CyberpunkDeckSection::Legends->value !== $line->getSection() || ++$legends <= 2;
        });
        $crawler = $this->sheet($deck);

        $root = $crawler->filter('[data-cp-sheet]');
        self::assertSame('unreadable', $root->attr('data-cp-state'));
        self::assertSame('legends', $crawler->filter('[data-cp-refusal]')->attr('data-cp-refusal'));
        self::assertStringContainsString('This deck cannot be analysed', $root->text());
        self::assertCount(0, $crawler->filter('[data-cp-run], .rb-stat__value, [data-cp-family]'));
        self::assertCount(0, $crawler->filter('[data-cp-view], script[data-cp-sankey]'), 'no graph, no view');
        self::assertSame(['Deck list'], $this->navLinks($crawler));
        self::assertCount(1, $crawler->filter('.rb-deck-aside details.rb-cp-legalsum'), 'the legality stays');
        self::assertSame('unreadable', $crawler->filter('.rb-deck-aside [data-cp-synthesis]')->attr('data-cp-synthesis'));
    }

    public function test_the_eight_lists_carry_the_matrix_and_the_sankey_hidden_in_interactions(): void
    {
        $decks = $this->entityManager()->getRepository(Deck::class)
            ->findBy(['game' => $this->game, 'imported' => true]);
        self::assertCount(10, $decks);
        $interactions = static::getContainer()->get(CyberpunkBuildInteractions::class);
        $twig = static::getContainer()->get(Environment::class);
        \assert($interactions instanceof CyberpunkBuildInteractions && $twig instanceof Environment);
        foreach ($decks as $deck) {
            $name = (string) $deck->getName();
            $crawler = $this->sheet((int) $deck->getId());
            $html = (string) $this->client->getResponse()->getContent();
            $served = $interactions->of($deck);
            $matrix = $twig->render('deck/cyberpunk_tcg/analysis/_matrix.html.twig', [
                'matrix' => (new CyberpunkInteractionMatrix())->matrix($served),
            ]);
            $family = $crawler->filter('#an-inter[data-cp-family="inter"]');
            $matrixPlace = '#an-inter-matrix[data-cp-view="matrix"][hidden] [data-cp-matrix]';
            self::assertCount(1, $family->filter($matrixPlace), $name);
            self::assertCount(1, $family->filter('#an-inter-sankey[data-cp-view="sankey"][hidden]'), $name);
            self::assertStringContainsString($matrix, $html, $name . ': the matrix as its template draws it');
            $script = $family->filter('script[type="application/json"][data-cp-sankey]');
            self::assertCount(1, $script, $name);
            self::assertSame(
                (new CyberpunkInteractionSankey())->sankey($served),
                json_decode($script->text(), true, flags: \JSON_THROW_ON_ERROR),
                $name,
            );
            $opened = '#<script type="application/json" data-cp-sankey>[^<]*<(?!/script>)#';
            self::assertDoesNotMatchRegularExpression($opened, $html, $name . ': nothing but the JSON in the script');
        }
    }

    /** @return list<string> */
    private function navLinks(Crawler $crawler): array
    {
        return $crawler->filter('[data-annav] a.rb-cp-annav__link')->each(
            static fn (Crawler $link): string => trim((string) preg_replace('/\d+$/', '', trim($link->text()))),
        );
    }

    private function sheet(int $deck, bool $signedIn = true): Crawler
    {
        if ($signedIn) {
            $this->client->loginUser($this->account());
        }
        $crawler = $this->client->request('GET', sprintf('/decks/%d', $deck));
        self::assertResponseIsSuccessful();

        return $crawler;
    }

    private function analyse(int $deck): void
    {
        $analysis = static::getContainer()->get(CyberpunkBuildAnalysis::class);
        $entity = $this->entityManager()->find(Deck::class, $deck);
        \assert($analysis instanceof CyberpunkBuildAnalysis && $entity instanceof Deck);
        $analysis->run($entity);
    }

    /**
     * A persisted copy of an imported deck, holding the lines `$keep` accepts (all by default).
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
            self::markTestSkipped('Hanako Control BBG is not in the test database (make db-test).');
        }
        $copy = (new Deck())->setName('E6 5.2 deck')->setGame($this->game);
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
        if (!$user instanceof User) {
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
