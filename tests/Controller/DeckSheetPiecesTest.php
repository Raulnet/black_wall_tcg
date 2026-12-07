<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Contract\DeckSheetInterface;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Deck\Service\DeckSheetService;
use App\Core\Game\Entity\Game;
use App\Repository\CardRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Environment;
use Twig\Loader\ChainLoader;
use Twig\Loader\FilesystemLoader;

/**
 * La fiche commune d'un deck rend les **morceaux** qu'un jeu y dépose (`DeckSheetInterface`, ADR 0634), chacun à son
 * emplacement, isolé du reste de la page — et garde tout le reste.
 *
 * Aucun plugin n'implémente le contrat : le fournisseur est celui du test, sous un jeu créé pour lui, et ses gabarits
 * vivent dans `tests/Controller/templates/deck_sheet/`, montés sous `@deck_sheet_test` le temps du test. Que la fiche
 * ne bouge pas sans fournisseur est tenu par {@see DeckBuilderHtmlUnchangedTest}.
 *
 * Le deck et le jeu sont écrits dans une transaction annulée après le test.
 */
final class DeckSheetPiecesTest extends WebTestCase
{
    private KernelBrowser $client;

    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->entityManager = $entityManager;
        $this->entityManager->getConnection()->beginTransaction();
        $this->mountTemplates();
    }

    protected function tearDown(): void
    {
        if ($this->entityManager->getConnection()->isTransactionActive()) {
            $this->entityManager->getConnection()->rollBack();
        }

        parent::tearDown();
    }

    public function test_every_piece_lands_in_its_slot_and_the_common_sheet_stays(): void
    {
        $deck = $this->deckOfOneCard();
        $page = $this->show($deck, $this->provider($deck->getGame(), [
            'above_list', 'below_list', 'aside', 'stylesheets', 'javascripts',
        ]));

        $left = $page->filter('.rb-deck-layout > div')->first();
        self::assertSame('above_list', $left->children()->first()->attr('data-piece'));
        self::assertSame('below_list', $left->children()->last()->attr('data-piece'));
        self::assertCount(1, $left->filter('.rb-viewswitch'), 'La bascule de vue reste celle de la fiche.');

        $aside = $page->filter('.rb-deck-aside');
        self::assertStringContainsString('Legality', $aside->text(), 'La checklist reste celle de la fiche.');
        self::assertSame('aside', $aside->children()->last()->attr('data-piece'));
        self::assertStringNotContainsString('No analysis for this game', $aside->text());

        self::assertCount(1, $page->filter('head link[data-piece="stylesheets"]'));
        $scripts = $page->filter('script[src]')->each(static fn (Crawler $node): string => (string) $node->attr('src'));
        self::assertSame(['/js/card-modal.js', '/js/test-piece.js'], array_slice($scripts, -2));
    }

    /** Un morceau voit `deck`, `game` et le contexte du fournisseur, qui ne les remplace pas ; rien d'autre. */
    public function test_a_piece_is_isolated_and_cannot_replace_deck_or_game(): void
    {
        $deck = $this->deckOfOneCard();
        $page = $this->show($deck, $this->provider($deck->getGame(), ['above_list']));

        self::assertSame(
            sprintf('above from the provider of %s in %s, isolated', $deck->getName(), $deck->getGame()?->getSlug()),
            $page->filter('[data-piece="above_list"]')->text(),
        );
    }

    /** Un emplacement que le jeu ne remplit pas garde ce que la fiche commune y rend. */
    public function test_an_unfilled_slot_keeps_the_common_sheet(): void
    {
        $deck = $this->deckOfOneCard();
        $page = $this->show($deck, $this->provider($deck->getGame(), ['above_list']));

        self::assertCount(1, $page->filter('[data-piece]'));
        self::assertStringContainsString('No analysis for this game', $page->filter('.rb-deck-aside')->text());
    }

    /**
     * La légalité d'un jeu prend la place de la checklist commune, en tête de la colonne, isolée comme les autres
     * morceaux (ADR 0643) ; le cadre d'analyse commun reste dessous.
     */
    public function test_a_legality_piece_replaces_the_common_checklist(): void
    {
        $deck = $this->deckOfOneCard();
        $page = $this->show($deck, $this->provider($deck->getGame(), ['legality']));

        $aside = $page->filter('.rb-deck-aside');
        self::assertSame('legality', $aside->children()->first()->attr('data-piece'));
        self::assertSame(
            sprintf('legality from the provider of %s, isolated', $deck->getName()),
            $aside->filter('[data-piece="legality"]')->text(),
        );
        self::assertCount(0, $aside->filter('.rb-legality'), 'La checklist commune ne se rend pas en plus.');
        self::assertStringNotContainsString('Legality not checked', $aside->text());
        self::assertStringContainsString('No analysis for this game', $aside->text());
    }

    /** Sans morceau de légalité, la checklist commune reste en tête de la colonne. */
    public function test_without_a_legality_piece_the_common_checklist_stays(): void
    {
        $deck = $this->deckOfOneCard();
        $page = $this->show($deck, $this->provider($deck->getGame(), ['aside']));

        $aside = $page->filter('.rb-deck-aside');
        self::assertCount(0, $aside->filter('[data-piece="legality"]'));
        self::assertStringContainsString('Legality', $aside->children()->first()->text());
    }

    private function show(Deck $deck, DeckSheetInterface $provider): Crawler
    {
        static::getContainer()->set(DeckSheetService::class, new DeckSheetService([$provider]));
        $page = $this->client->request('GET', sprintf('/decks/%d', $deck->getId()));
        self::assertResponseIsSuccessful();

        return $page;
    }

    /** @param list<string> $slots */
    private function provider(?Game $game, array $slots): DeckSheetInterface
    {
        $templates = [];
        foreach ($slots as $slot) {
            $templates[$slot] = sprintf('@deck_sheet_test/_%s.html.twig', $slot);
        }

        return new class ((string) $game?->getSlug(), $templates) implements DeckSheetInterface {
            /** @param array<string, string> $templates */
            public function __construct(private readonly string $slug, private readonly array $templates)
            {
            }

            public function supports(Game $game): bool
            {
                return $game->getSlug() === $this->slug;
            }

            public function templates(): array
            {
                return $this->templates;
            }

            public function context(Deck $deck): array
            {
                return ['label' => 'from the provider', 'deck' => 'forged', 'game' => 'forged'];
            }
        };
    }

    private function deckOfOneCard(): Deck
    {
        $cards = static::getContainer()->get(CardRepository::class);
        \assert($cards instanceof CardRepository);
        $card = $cards->findOneBy([]);
        if ($card === null) {
            self::markTestSkipped('Corpus absent — lancer `make db-test`.');
        }

        $game = (new Game())->setName('Jeu à morceaux')->setSlug('a-morceaux-' . uniqid());
        $deck = (new Deck())->setName('E6 1.1 deck à morceaux')->setGame($game)->setImported(true);
        $line = (new DeckCard())->setCard($card)->setSection('main')->setQuantity(1);
        $deck->addDeckCard($line);
        foreach ([$game, $line, $deck] as $entity) {
            $this->entityManager->persist($entity);
        }
        $this->entityManager->flush();

        return $deck;
    }

    private function mountTemplates(): void
    {
        $twig = static::getContainer()->get('twig');
        \assert($twig instanceof Environment);
        $fixtures = new FilesystemLoader();
        $fixtures->addPath(__DIR__ . '/templates/deck_sheet', 'deck_sheet_test');
        $loader = $twig->getLoader();
        $twig->setLoader($loader instanceof ChainLoader ? $loader : new ChainLoader([$loader]));
        $chain = $twig->getLoader();
        \assert($chain instanceof ChainLoader);
        $chain->addLoader($fixtures);
    }
}
