<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Query;

use App\Core\Card\Query\CardCatalogFilterInterface;
use App\Core\Card\Query\CardCatalogService;
use App\Core\Card\Query\CardFilterChip;
use App\Core\Card\Query\CardPage;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Query\OnePieceCardCatalog;
use App\Plugin\OnePieceCardGame\Query\OnePieceCardChips;
use App\Plugin\OnePieceCardGame\Query\OnePieceCardFiltersContext;
use App\Plugin\OnePieceCardGame\Query\OnePieceCardPages;
use App\Plugin\OnePieceCardGame\Query\OnePieceCardVocabulary;
use App\Plugin\OnePieceCardGame\Query\OnePieceKeywordDictionary;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporter;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporterSets;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporterValidator;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImportOptions;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * `OnePieceCardCatalog` on the test database (one-piece E1/3.2, 3.1.1): the six real cards of the 1.3 fixture — ten
 * printings, ten rows (ADR 0191) — plus forty generated ones in a second Set (enough for two pages), imported by
 * `OnePieceCardImporter`; the same fixture imported
 * into a SECOND game, which no answer may ever show.
 *
 * Isolation: `make db-test` loads no One Piece game; both games are created inside a transaction that `tearDown()`
 * rolls back.
 */
final class OnePieceCardCatalogTest extends KernelTestCase
{
    private const FIXTURE = __DIR__ . '/../Fixtures/cards.normalized.sample.json';

    private const DICTIONARY = __DIR__ . '/../../../../src/Plugin/OnePieceCardGame/Resources/Dictionary/keywords.json';

    private const FIXTURE_SET = '622116';

    private const TEST_SET = '699999';

    private const GENERATED = 40;

    /** The rows of the fixture: one per printing of its six cards. */
    private const FIXTURE_ROWS = 10;

    private EntityManagerInterface $entityManager;

    private OnePieceCardCatalog $catalog;

    private Game $game;

    private Game $otherGame;

    protected function setUp(): void
    {
        self::bootKernel();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->entityManager = $entityManager;
        $this->entityManager->getConnection()->beginTransaction();

        $importer = new OnePieceCardImporter(
            $entityManager,
            new OnePieceCardImporterValidator(),
            new OnePieceCardImporterSets($entityManager),
        );
        $this->game = $this->newGame(OnePieceCardCatalog::GAME_SLUG);
        $this->otherGame = $this->newGame('one_piece_catalog_other_test');
        $importer->import($this->game, self::document(), new OnePieceCardImportOptions());
        $importer->import($this->otherGame, self::fixture(), new OnePieceCardImportOptions());
        $this->entityManager->clear();
        $this->game = $this->reload($this->game);
        $this->otherGame = $this->reload($this->otherGame);

        // Through the Core service, as the controller (4.5) will. Built by hand: neither is referenced by any service
        // yet, so the compiled container has removed both (the tag itself is checked by `debug:container
        // --tag=app.card_catalog`, fiche 3.2).
        $catalog = $this->service()->catalog($this->game);
        \assert($catalog instanceof OnePieceCardCatalog);
        $this->catalog = $catalog;
    }

    protected function tearDown(): void
    {
        $connection = $this->entityManager->getConnection();
        if ($connection->isTransactionActive()) {
            $connection->rollBack();
        }

        parent::tearDown();
    }

    public function test_the_service_hands_this_catalogue_to_one_piece_and_nothing_to_riftbound(): void
    {
        $service = $this->service();
        $riftbound = (new Game())->setName('Riftbound (test)')->setSlug('riftbound');

        self::assertInstanceOf(OnePieceCardCatalog::class, $service->catalog($this->game));
        self::assertNull($service->catalog($riftbound));
        self::assertFalse($this->catalog->supports($this->otherGame));
        self::assertSame('card/one_piece/_filters.html.twig', $this->catalog->filtersTemplate());
    }

    public function test_the_game_total_ignores_the_filter_and_the_other_game(): void
    {
        $filtered = $this->page(['category' => ['leader']]);

        $none = $this->catalog->filter([]);
        $leaders = $this->catalog->filter(['category' => ['leader']]);

        // ADR 0547: `total()` receives the filter; this list always counts printings, so the filter changes nothing.
        self::assertSame(self::FIXTURE_ROWS + self::GENERATED, $this->catalog->total($this->game, $none));
        self::assertSame(self::FIXTURE_ROWS + self::GENERATED, $this->catalog->total($this->game, $leaders));
        self::assertSame(self::FIXTURE_ROWS, $this->catalog->total($this->otherGame, $leaders));
        self::assertSame(4, $filtered->total);
        self::assertSame(self::FIXTURE_ROWS + self::GENERATED, $this->page([])->total);
    }

    public function test_each_criterion_retains_its_cards(): void
    {
        $cases = [
            [['category' => ['leader']], ['OP16-001', 'OP16-001_p1', 'OP16-022', 'OP16-022_p1']],
            [['category' => ['evenement', 'lieu']], ['OP16-019', 'OP16-021', 'OP16-021_p1']],
            [['color' => ['vert']], ['OP16-022', 'OP16-022_p1', 'OP16-034', 'OP16-034_p1']],
            [['attribute' => ['tranche']], ['OP16-051']],
            [['cost_min' => '1', 'cost_max' => '1'], ['OP16-021', 'OP16-021_p1', 'OP16-034', 'OP16-034_p1']],
            [['cost_min' => '7'], ['OP16-019']],
            [
                ['power_min' => '5000', 'power_max' => '7000', 'set' => self::FIXTURE_SET],
                ['OP16-001', 'OP16-001_p1', 'OP16-022', 'OP16-022_p1', 'OP16-051'],
            ],
            [['counter_value' => ['1000']], ['OP16-034', 'OP16-034_p1', 'OP16-051']],
            [['keyword' => ['rush']], ['OP16-001', 'OP16-001_p1']],
            [['keyword' => ['rush', 'main']], ['OP16-001', 'OP16-001_p1', 'OP16-019']],
            [['set' => self::FIXTURE_SET, 'has_trigger' => '1'], ['OP16-019']],
            [['block' => ['5']], [
                'OP16-001', 'OP16-001_p1', 'OP16-019', 'OP16-021', 'OP16-021_p1',
                'OP16-022', 'OP16-022_p1', 'OP16-034', 'OP16-034_p1', 'OP16-051',
            ]],
            [['rarity' => ['L']], ['OP16-001', 'OP16-001_p1', 'OP16-022', 'OP16-022_p1']],
            [['q' => 'MOBY'], ['OP16-021', 'OP16-021_p1']],
            [['q' => 'op16-05'], ['OP16-051']],
            [['q' => 'PIOCHEZ 2'], ['OP16-051']],
            [['q' => '100%'], []],
        ];

        foreach ($cases as [$query, $expected]) {
            self::assertSame($expected, $this->numbers($this->page($query)), json_encode($query) ?: '');
        }
    }

    /** A card without a cost (a Leader) or a power (an Event) never enters a range that is set. */
    public function test_a_range_never_retains_a_card_without_the_number(): void
    {
        $costs = $this->numbers($this->page(['cost_min' => '0', 'set' => self::FIXTURE_SET]));
        $powers = $this->numbers($this->page(['power_min' => '0', 'set' => self::FIXTURE_SET]));

        self::assertNotContains('OP16-001', $costs);
        self::assertNotContains('OP16-019', $powers);
        self::assertNotContains('OP16-034', $powers);
        self::assertSame(['OP16-019', 'OP16-021', 'OP16-021_p1', 'OP16-034', 'OP16-034_p1', 'OP16-051'], $costs);
    }

    public function test_has_trigger_reads_the_trigger_text_both_ways(): void
    {
        $with = $this->page(['has_trigger' => '1']);
        $without = $this->page(['has_trigger' => '0']);

        self::assertSame(1 + self::GENERATED / 4, $with->total);
        self::assertSame(self::FIXTURE_ROWS + self::GENERATED, $with->total + $without->total);
        self::assertNotContains('OP16-019', $this->numbers($without));
    }

    /** AND between criteria, a UNION inside one: a red/green leader passes `color[]=rouge`. */
    public function test_criteria_combine_and_a_list_is_a_union(): void
    {
        self::assertSame(
            ['OP16-001', 'OP16-001_p1'],
            $this->numbers($this->page(['color' => ['rouge'], 'category' => ['leader']])),
        );
        self::assertSame(
            ['OP16-001', 'OP16-001_p1', 'OP16-019', 'OP16-021', 'OP16-021_p1', 'OP16-022', 'OP16-022_p1', 'OP16-034',
                'OP16-034_p1'],
            $this->numbers($this->page(['color' => ['rouge', 'vert']])),
        );
        self::assertSame(
            ['OP16-022', 'OP16-022_p1'],
            $this->numbers($this->page(['color' => ['bleu'], 'category' => ['leader']])),
        );
    }

    /** By card number, then by printing id: a card's printings follow one another, its base first (3.1.1). */
    public function test_pages_are_sorted_by_card_number_and_an_out_of_range_page_is_the_last(): void
    {
        $first = $this->page([]);
        $second = $this->page([], 2);
        $beyond = $this->page([], 99);
        $all = [...$this->numbers($first), ...$this->numbers($second)];
        $sorted = $all;
        sort($sorted);

        self::assertCount(36, $first->items);
        self::assertSame(36, $first->perPage);
        self::assertCount(self::FIXTURE_ROWS + self::GENERATED - 36, $second->items);
        self::assertSame($sorted, $all);
        self::assertSame('OP16-001', $all[0]);
        self::assertCount(self::FIXTURE_ROWS + self::GENERATED, array_unique($all));
        self::assertSame(['OP16-001', 'OP16-001_p1', 'OP16-019'], \array_slice($all, 0, 3));
        self::assertSame(2, $beyond->page);
        self::assertSame($this->numbers($second), $this->numbers($beyond));
        self::assertSame(1, $this->page(['q' => 'aucune carte ne dit ça'], 5)->page);
    }

    public function test_no_card_of_another_game_is_ever_returned(): void
    {
        $page = $this->page(['set' => self::FIXTURE_SET]);

        self::assertSame(self::FIXTURE_ROWS, $page->total);
        foreach ($page->items as $card) {
            self::assertSame($this->game->getId(), $card->getGame()?->getId());
        }
    }

    public function test_a_filter_it_did_not_make_is_refused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->catalog->page($this->game, new class () implements CardCatalogFilterInterface {
            public function toQuery(): array
            {
                return [];
            }

            public function isActive(): bool
            {
                return false;
            }
        }, 1);
    }

    public function test_one_chip_per_criterion_value_whose_cross_removes_only_it(): void
    {
        $filter = $this->catalog->filter([
            'game' => $this->game->getId(),
            'q' => 'luffy',
            'color' => ['vert', 'bleu'],
            'cost_min' => '3',
            'cost_max' => '5',
            'keyword' => ['rush'],
            'has_trigger' => '0',
            'set' => self::FIXTURE_SET,
        ]);
        $chips = $this->catalog->chips($this->game, $filter);
        $labels = array_map(static fn (CardFilterChip $c): string => $c->key . ' ' . $c->value, $chips);
        $byLabel = array_combine($labels, $chips);

        self::assertSame([
            'Texte luffy',
            'Couleur Vert',
            'Couleur Bleu',
            'Coût 3–5',
            'Mot-clef [Initiative] · [Rush]',
            'Déclenchement Non',
            'Set BOOSTER -L\'HEURE DE LA BATAILLE DÉCISIVE- [OP-16]',
        ], $labels);
        $full = $filter->toQuery();
        $green = $byLabel['Couleur Vert']->query;
        self::assertSame(['bleu'], $green['color']);
        self::assertSame(array_diff_key($full, ['color' => 1]), array_diff_key($green, ['color' => 1]));
        self::assertArrayNotHasKey('cost_min', $byLabel['Coût 3–5']->query);
        self::assertArrayNotHasKey('cost_max', $byLabel['Coût 3–5']->query);
        self::assertArrayNotHasKey('keyword', $byLabel['Mot-clef [Initiative] · [Rush]']->query);
        self::assertSame($this->game->getId(), $byLabel['Mot-clef [Initiative] · [Rush]']->query['game']);
        self::assertSame(\count($full) - 1, \count($byLabel['Texte luffy']->query));
        self::assertSame(['≥ 3'], array_map(
            static fn (CardFilterChip $c): string => $c->value,
            $this->catalog->chips($this->game, $this->catalog->filter(['cost_min' => '3'])),
        ));
    }

    public function test_the_filters_context_offers_every_option_with_its_count_and_the_discarded_values(): void
    {
        $filter = $this->catalog->filter([
            'game' => $this->game->getId(),
            'color' => ['vert', 'pourpre'],
            'keyword' => ['rush'],
        ]);
        $context = $this->catalog->filtersContext($this->game, $filter);
        $counts = static fn (string $key): array => array_column($context[$key], 'count', 'value');

        self::assertSame(
            ['leader' => 4, 'personnage' => 3 + self::GENERATED, 'evenement' => 1, 'lieu' => 2, 'don' => 0],
            $counts('categories'),
        );
        self::assertSame(
            ['Leader', 'Personnage', 'Événement', 'Lieu', 'DON!!'],
            array_column($context['categories'], 'label'),
        );
        self::assertSame(4, $counts('colors')['vert']);
        self::assertSame(self::GENERATED, $counts('colors')['noir']);
        self::assertSame([true], array_values(array_filter(array_column($context['colors'], 'selected'))));
        self::assertSame([1000 => 3, 2000 => self::GENERATED / 2], $counts('counterValues'));
        self::assertSame('+1000', $context['counterValues'][0]['label']);
        self::assertSame(['4' => self::GENERATED, '5' => self::FIXTURE_ROWS], $counts('blocks'));
        self::assertSame(['SEC', 'L', 'R', 'C'], array_column($context['rarities'], 'value'));
        self::assertSame(['min' => 1, 'max' => 9, 'selectedMin' => null, 'selectedMax' => null], $context['cost']);
        self::assertSame(1000, $context['power']['min']);
        self::assertSame(10000, $context['power']['max']);
        self::assertSame(['with' => 11, 'without' => 39, 'selected' => null], $context['hasTrigger']);
        self::assertSame(['color' => ['pourpre']], $context['discarded']);

        $keywords = $context['keywords'];
        self::assertCount(24, $keywords);
        self::assertSame('blocker', $keywords[0]['value']);
        self::assertSame('[Bloqueur] · [Blocker]', $keywords[0]['label']);
        self::assertSame(array_column($keywords, 'count'), array_reverse(self::sortedCounts($keywords)));
        $rush = array_values(array_filter($keywords, static fn (array $k): bool => $k['value'] === 'rush'))[0];
        self::assertTrue($rush['selected']);
        self::assertSame(2, $rush['count']);
        self::assertNotSame('', $rush['rule']);

        self::assertSame([
            [
                'value' => self::FIXTURE_SET,
                'label' => 'BOOSTER -L\'HEURE DE LA BATAILLE DÉCISIVE- [OP-16]',
                'count' => self::FIXTURE_ROWS,
                'selected' => false,
            ],
            [
                'value' => self::TEST_SET,
                'label' => 'BOOSTER -SET DE TEST- [OP-99]',
                'count' => self::GENERATED,
                'selected' => false,
            ],
        ], $context['sets'], 'Each Set under its label, entire; by family, then by number (OP-16 before OP-99).');
    }

    /**
     * @param list<array{count: int}> $options
     * @return list<int>
     */
    private static function sortedCounts(array $options): array
    {
        $counts = array_column($options, 'count');
        sort($counts);

        return $counts;
    }

    private function service(): CardCatalogService
    {
        $dictionary = new OnePieceKeywordDictionary(self::DICTIONARY);

        return new CardCatalogService([new OnePieceCardCatalog(
            $dictionary,
            new OnePieceCardPages($this->entityManager),
            new OnePieceCardChips($this->entityManager, $dictionary),
            new OnePieceCardFiltersContext(new OnePieceCardVocabulary($this->entityManager), $dictionary),
        )]);
    }

    /** @param array<string, mixed> $query */
    private function page(array $query, int $page = 1): CardPage
    {
        $filter = $this->catalog->filter(['game' => $this->game->getId(), ...$query]);

        return $this->catalog->page($this->game, $filter, $page);
    }

    /** @return list<string> the printing ids (`Card::$originId`) of the page, in its order — one row each */
    private function numbers(CardPage $page): array
    {
        return array_values(array_map(static function (mixed $card): string {
            \assert($card instanceof CardOnePiece);

            return (string) $card->getOriginId();
        }, $page->items));
    }

    private function newGame(string $slug): Game
    {
        $game = (new Game())->setName('One Piece Card Game (' . $slug . ')')->setSlug($slug);
        $this->entityManager->persist($game);
        $this->entityManager->flush();

        return $game;
    }

    private function reload(Game $game): Game
    {
        $reloaded = $this->entityManager->find(Game::class, $game->getId());
        \assert($reloaded instanceof Game);

        return $reloaded;
    }

    /**
     * The fixture plus {@see self::GENERATED} Characters of a second Set: black, Ranged, cost 2 → 6, power 1000 →
     * 10000, a Counter of 2000 on even ranks, a trigger text on every fourth, `[Bloqueur]` on the first ten, block 4,
     * rarity SEC.
     *
     * @return array<string, mixed>
     */
    private static function document(): array
    {
        $document = self::fixture();
        $document['sets'][] = [
            'seriesId' => self::TEST_SET, 'code' => 'OP-99',
            'name' => 'BOOSTER -SET DE TEST- [OP-99]',
            'source' => 'fr',
        ];
        for ($i = 0; $i < self::GENERATED; ++$i) {
            $number = sprintf('OP99-%03d', $i + 1);
            $document['cards'][] = [
                'number' => $number, 'set' => self::TEST_SET, 'language' => 'fr', 'name' => 'Carte d\'essai ' . $i,
                'category' => 'personnage', 'colors' => ['noir'], 'types' => ['Essai'], 'attributes' => ['distance'],
                'power' => 1000 * ($i % 10 + 1), 'cost' => $i % 5 + 2, 'life' => null,
                'counter' => $i % 2 === 0 ? 2000 : null, 'text' => 'Texte neutre.',
                'triggerText' => $i % 4 === 0 ? '[Déclenchement] Piochez 1 carte.' : null, 'block' => '4',
                'keywords' => $i < 10 ? [['id' => 'blocker']] : [],
                'printings' => [[
                    'id' => $number, 'base' => true, 'set' => self::TEST_SET, 'extension' => 'Set de test [OP-99]',
                    'rarity' => 'SEC', 'image' => 'https://example.test/' . $number . '.webp',
                ]],
            ];
        }

        return $document;
    }

    /** @return array<string, mixed> */
    private static function fixture(): array
    {
        $document = json_decode((string) file_get_contents(self::FIXTURE), true, 512, \JSON_THROW_ON_ERROR);
        \assert(\is_array($document));

        return $document;
    }
}
