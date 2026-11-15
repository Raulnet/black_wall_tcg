<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Deck;

use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Deck\Build\OnePieceBuildCatalog;
use App\Plugin\OnePieceCardGame\Deck\Build\OnePieceBuildEntry;
use App\Plugin\OnePieceCardGame\Deck\Build\OnePieceBuildPage;
use App\Plugin\OnePieceCardGame\Deck\Build\OnePieceBuildVocabulary;
use App\Plugin\OnePieceCardGame\Deck\Legality\DeckConstructionOverrides;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePieceCopyLimit;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use App\Plugin\OnePieceCardGame\Query\OnePieceCardVocabulary;
use App\Plugin\OnePieceCardGame\Query\OnePieceKeywordDictionary;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporter;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporterSets;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporterValidator;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImportOptions;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * `OnePieceBuildCatalog` on the test database (one-piece E2/3.3): the six real cards of the 1.4 fixture (ten
 * printings) plus seven written here — a Character reprinted in a second Set, a cost 10 and a cost 11, a DON!!, a
 * Leader, `OP16-042` (whose limit the tracked list lifts) and one card whose base row is renamed away, so that its
 * number has no base. The fixture is imported into a SECOND game too, which no answer may show.
 *
 * Twelve entries: three Leaders (`OP16-001` red, `OP16-022` green/blue, `OP99-005` black), one DON!! (`OP99-004`) and
 * eight deck cards. Isolation: both games live in a transaction `tearDown()` rolls back.
 */
final class OnePieceBuildCatalogTest extends KernelTestCase
{
    private const FIXTURE = __DIR__ . '/../Fixtures/cards.normalized.sample.json';

    private const DICTIONARY = __DIR__ . '/../../../../src/Plugin/OnePieceCardGame/Resources/Dictionary/keywords.json';

    private const FIXTURE_SET = '622116';

    private const TEST_SET = '699999';

    private const REPRINT_SET = '699998';

    private const DECK_CARDS = [
        'OP16-019', 'OP16-021', 'OP16-034', 'OP16-042', 'OP16-051', 'OP99-001', 'OP99-002', 'OP99-003',
    ];

    private EntityManagerInterface $entityManager;

    private OnePieceBuildCatalog $catalog;

    private Game $game;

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
        $this->game = $this->newGame('one_piece');
        $other = $this->newGame('one_piece_build_other_test');
        $importer->import($this->game, self::document(), new OnePieceCardImportOptions());
        $importer->import($other, self::fixture(), new OnePieceCardImportOptions());
        $this->entityManager->getConnection()->executeStatement(
            "UPDATE card SET origin_id = 'OP99-006_p1' WHERE game_id = :game AND origin_id = 'OP99-006'",
            ['game' => $this->game->getId()],
        );
        $this->entityManager->clear();

        $this->catalog = new OnePieceBuildCatalog(
            $entityManager,
            new OnePieceCopyLimit(new DeckConstructionOverrides()),
            new OnePieceKeywordDictionary(self::DICTIONARY),
            new OnePieceBuildVocabulary(
                new OnePieceCardVocabulary($entityManager),
                new OnePieceKeywordDictionary(self::DICTIONARY),
            ),
        );
    }

    protected function tearDown(): void
    {
        $connection = $this->entityManager->getConnection();
        if ($connection->isTransactionActive()) {
            $connection->rollBack();
        }

        parent::tearDown();
    }

    public function test_without_a_leader_only_leaders_are_proposed_one_entry_per_number(): void
    {
        $page = $this->page([], null);

        self::assertSame(['OP16-001', 'OP16-022', 'OP99-005'], self::numbers($page));
        self::assertSame(3, $page->total);
        self::assertSame(9, $page->hidden->byCategory, 'eight deck cards and a DON!!');
        self::assertSame(0, $page->hidden->byLeaderColours);
        self::assertSame('9 cartes cachées : pas des Leaders — posez d\'abord un Leader', $page->hidden->label());
        self::assertNull($page->toArray()['leaderColors']);
    }

    /** Two printings, one entry: the base's image, both printings counted. */
    public function test_an_entry_is_a_card_number_shown_by_its_base(): void
    {
        $ace = $this->entry('OP16-001', [], null);

        self::assertSame(2, $ace->printings);
        self::assertSame('https://fr.onepiece-cardgame.com/images/cardlist/card/OP16-001.webp?261016', $ace->image);
        self::assertSame(5, $ace->life);
        self::assertSame([OnePieceColor::Red], $ace->colors);
        self::assertContains(['id' => 'rush', 'printed' => '[Initiative]'], $ace->keywords);
        self::assertSame(1, $this->entry('OP16-019', [], [OnePieceColor::Red])->printings);
    }

    /** An entry shows a keyword as its card prints it (5.1.4); the vocabulary's criteria stay French and English. */
    public function test_an_entry_names_its_keywords_in_the_language_of_its_card(): void
    {
        $this->entityManager->getConnection()->executeStatement(
            "UPDATE card_one_piece SET language = 'en' WHERE id IN"
            . " (SELECT c.id FROM card c WHERE c.game_id = :game AND c.origin_id = 'OP16-001')",
            ['game' => $this->game->getId()],
        );

        self::assertContains(['id' => 'rush', 'printed' => '[Rush]'], $this->entry('OP16-001', [], null)->keywords);
        self::assertContains(
            ['id' => 'blocker', 'printed' => '[Bloqueur]'],
            $this->entry('OP99-002', [], [OnePieceColor::Black])->keywords,
        );
    }

    public function test_a_number_without_a_base_printing_is_never_proposed(): void
    {
        foreach ([null, [OnePieceColor::Black]] as $leader) {
            $page = $this->page(['q' => 'op99-006', 'leader_colors_only' => '0'], $leader);
            self::assertSame(0, $page->total);
            self::assertSame(0, $page->hidden->total());
        }
    }

    /** 5.1.2.2: a card is admitted if ONE of its colours is the Leader's; the rest is counted, and said. */
    public function test_with_a_leader_only_deck_cards_of_its_colours_by_default_and_the_hidden_are_counted(): void
    {
        $page = $this->page([], [OnePieceColor::Red]);

        self::assertSame(['OP16-019', 'OP16-021', 'OP99-002'], self::numbers($page));
        self::assertSame(5, $page->hidden->byLeaderColours);
        self::assertSame(4, $page->hidden->byCategory, 'three Leaders and a DON!!');
        self::assertSame(
            '9 cartes cachées : hors des couleurs du Leader, ou pas des cartes de deck',
            $page->hidden->label(),
        );
        self::assertSame(['rouge'], $page->toArray()['leaderColors']);
        self::assertSame(['OP16-034', 'OP16-042', 'OP16-051'], self::numbers($this->page([], [
            OnePieceColor::Green, OnePieceColor::Blue,
        ])));
    }

    public function test_unticking_the_leader_colours_shows_every_deck_card_and_never_a_leader_or_a_don(): void
    {
        $page = $this->page(['leader_colors_only' => '0'], [OnePieceColor::Red]);

        self::assertSame(self::DECK_CARDS, self::numbers($page));
        self::assertSame(0, $page->hidden->byLeaderColours);
        self::assertSame(4, $page->hidden->byCategory);
        self::assertSame('4 cartes cachées : pas des cartes de deck', $page->hidden->label());
        self::assertSame(['leader_colors_only' => 0], $page->toArray()['criteria']);
    }

    /** The hidden counts are taken under the explicit criteria: unticking would reveal exactly these. */
    public function test_the_hidden_count_follows_the_explicit_criteria(): void
    {
        $page = $this->page(['color' => ['vert']], [OnePieceColor::Red]);

        self::assertSame([], self::numbers($page));
        self::assertSame(2, $page->hidden->byLeaderColours, 'OP16-034 and OP16-042');
        self::assertSame(1, $page->hidden->byCategory, 'the green/blue Leader');
        self::assertSame('1 carte cachée : pas des cartes de deck', $this->page(['q' => 'ace'], [OnePieceColor::Red])
            ->hidden->label());
    }

    public function test_each_criterion_retains_its_entries(): void
    {
        $cases = [
            [['category' => ['evenement']], ['OP16-019', 'OP99-003']],
            [['category' => ['lieu', 'personnage']], ['OP16-021', 'OP16-034', 'OP16-042', 'OP16-051', 'OP99-001',
                'OP99-002']],
            [['cost' => ['10+']], ['OP99-002', 'OP99-003']],
            [['cost' => ['1', '10+']], ['OP16-021', 'OP16-034', 'OP99-002', 'OP99-003']],
            [['cost' => ['9']], ['OP16-019']],
            [['counter_value' => ['none']], ['OP16-019', 'OP16-021', 'OP99-002', 'OP99-003']],
            [['counter_value' => ['2000']], ['OP16-042']],
            [['counter_value' => ['none', '1000']], ['OP16-019', 'OP16-021', 'OP16-034', 'OP16-051', 'OP99-001',
                'OP99-002', 'OP99-003']],
            [['color' => ['vert']], ['OP16-034', 'OP16-042']],
            [['color' => ['noir', 'jaune']], ['OP99-001', 'OP99-002', 'OP99-003']],
            [['keyword' => 'blocker'], ['OP99-002']],
            [['q' => 'MOBY'], ['OP16-021']],
            [['q' => 'op99-00'], ['OP99-001', 'OP99-002', 'OP99-003']],
            [['q' => '100%'], []],
            [['set' => self::FIXTURE_SET], ['OP16-019', 'OP16-021', 'OP16-034', 'OP16-051']],
        ];

        foreach ($cases as [$query, $expected]) {
            $page = $this->page(['leader_colors_only' => '0', ...$query], [OnePieceColor::Red]);
            self::assertSame($expected, self::numbers($page), json_encode($query) ?: '');
        }
    }

    /** The Set looks at EVERY printing of the number; the entry is still shown by its base. */
    public function test_a_card_reprinted_in_another_set_is_found_under_it_with_its_base_image(): void
    {
        $page = $this->page(['set' => self::REPRINT_SET, 'leader_colors_only' => '0'], [OnePieceColor::Red]);

        self::assertSame(['OP99-001'], self::numbers($page));
        self::assertSame('https://example.test/OP99-001.webp', $page->entries[0]->image);
        self::assertSame(2, $page->entries[0]->printings);
    }

    public function test_each_entry_carries_its_copy_limit(): void
    {
        $page = $this->page(['leader_colors_only' => '0'], [OnePieceColor::Red]);
        $limits = array_combine(self::numbers($page), array_map(
            static fn (OnePieceBuildEntry $e): ?int => $e->limit,
            $page->entries,
        ));

        self::assertNull($limits['OP16-042']);
        unset($limits['OP16-042']);
        self::assertSame([4], array_values(array_unique($limits)));
    }

    public function test_the_sorts_close_every_tie_by_number_and_put_a_missing_value_last(): void
    {
        $all = ['leader_colors_only' => '0'];
        $red = [OnePieceColor::Red];

        self::assertSame(
            ['OP16-021', 'OP16-034', 'OP99-001', 'OP16-042', 'OP16-051', 'OP16-019', 'OP99-002', 'OP99-003'],
            self::numbers($this->page([...$all, 'sort' => 'cost'], $red)),
        );
        self::assertSame(
            ['OP99-001', 'OP16-042', 'OP16-051', 'OP99-002', 'OP16-019', 'OP16-021', 'OP16-034', 'OP99-003'],
            self::numbers($this->page([...$all, 'sort' => 'power'], $red)),
        );
        self::assertSame('Carte d\'essai 0', $this->page([...$all, 'sort' => 'name'], $red)->entries[0]->name);
    }

    public function test_an_out_of_range_page_is_the_last_and_the_shape_is_stable(): void
    {
        $page = $this->page(['page' => '7'], null);
        $array = $page->toArray();

        self::assertSame(1, $page->page);
        self::assertSame(
            ['number', 'name', 'category', 'categoryLabel', 'colors', 'cost', 'power', 'counter', 'life', 'keywords',
                'image', 'printings', 'limit'],
            array_keys($array['entries'][0]),
        );
        self::assertSame(['total', 'byCategory', 'byLeaderColours', 'label', 'reasons'], array_keys($array['hidden']));
        self::assertSame('leaders', $array['mode']);
        self::assertSame(36, $array['perPage']);
        self::assertSame(1, $array['pages']);
        self::assertSame([['value' => 'rouge', 'label' => 'Rouge']], $array['entries'][0]['colors']);
        self::assertSame('Leader', $array['entries'][0]['categoryLabel']);
    }

    public function test_discarded_values_are_reported_and_a_leader_category_is_not_a_choice(): void
    {
        $page = $this->page(['category' => ['leader', 'evenement'], 'cost' => ['12'], 'sort' => 'rarity'], [
            OnePieceColor::Red,
        ]);

        self::assertSame(['OP16-019'], self::numbers($page));
        self::assertSame(
            ['category' => ['leader'], 'cost' => ['12'], 'sort' => ['rarity']],
            $page->toArray()['discarded'],
        );
    }

    /** E2/5.2.1 — the page carries the two selectors' lists: the game's Sets in the game's order, the dictionary. */
    public function test_the_page_carries_the_sets_in_the_games_order_and_the_keyword_dictionary(): void
    {
        $vocabulary = $this->page([], null)->toArray()['vocabulary'];

        self::assertSame([
            ['id' => self::FIXTURE_SET, 'label' => "BOOSTER -L'HEURE DE LA BATAILLE DÉCISIVE- [OP-16]"],
            ['id' => self::TEST_SET, 'label' => 'BOOSTER -TEST- [OP-99]'],
            ['id' => self::REPRINT_SET, 'label' => 'PREMIUM [PRB-99]'],
        ], $vocabulary['sets'], 'OP before PRB, by number within a family, the selector label as is, this game only');

        $dictionary = json_decode((string) file_get_contents(self::DICTIONARY), true, 512, \JSON_THROW_ON_ERROR);
        \assert(\is_array($dictionary) && \is_array($dictionary['keywords']));
        self::assertSame(array_column($dictionary['keywords'], 'id'), array_column($vocabulary['keywords'], 'id'));
        self::assertSame(
            ['id' => 'rush', 'printed' => '[Initiative]', 'english' => '[Rush]'],
            $vocabulary['keywords'][0],
        );
        self::assertSame(
            $this->page(['category' => ['personnage']], [OnePieceColor::Red])->toArray()['vocabulary'],
            $vocabulary,
            'the same lists whatever the page',
        );
    }

    /** E2/5.2.1 — « Change Leader »: `pick=leader` offers every Leader to a deck that has one. */
    public function test_picking_a_leader_offers_the_leaders_even_with_a_leader_in_place(): void
    {
        $red = [OnePieceColor::Red];
        $deckPage = $this->page([], $red);
        self::assertSame('deck', $deckPage->mode());
        self::assertNotContains('OP16-001', self::numbers($deckPage), 'without the criterion, nothing changes');

        $page = $this->page(['pick' => 'leader', 'category' => ['personnage'], 'leader_colors_only' => '1'], $red);
        self::assertSame(['OP16-001', 'OP16-022', 'OP99-005'], self::numbers($page), 'every colour, category ignored');
        self::assertSame('leaders', $page->mode());
        self::assertSame(9, $page->hidden->byCategory);
        self::assertSame(0, $page->hidden->byLeaderColours);
        self::assertSame('9 cartes cachées : pas des Leaders', $page->hidden->label());
        self::assertNull($page->toArray()['leaderColors'], 'the Leader\'s colours filter nothing here');
        self::assertSame('leader', $page->toArray()['criteria']['pick'] ?? null);

        self::assertSame(['OP99-005'], self::numbers($this->page(['pick' => 'leader', 'color' => ['noir']], $red)));
        self::assertSame('leaders', $this->page([], null)->mode());
    }

    public function test_no_card_of_another_game_is_ever_returned(): void
    {
        $page = $this->page(['set' => self::FIXTURE_SET], null);

        self::assertSame(['OP16-001', 'OP16-022'], self::numbers($page));
        self::assertSame(4, $page->hidden->byCategory);
    }

    /**
     * @param array<string, mixed>     $query
     * @param list<OnePieceColor>|null $leader
     */
    private function page(array $query, ?array $leader): OnePieceBuildPage
    {
        return $this->catalog->page($this->game, $this->catalog->criteria($query), $leader);
    }

    /**
     * @param array<string, mixed>     $query
     * @param list<OnePieceColor>|null $leader
     */
    private function entry(string $number, array $query, ?array $leader): OnePieceBuildEntry
    {
        $page = $this->page(['q' => $number, ...$query], $leader);
        self::assertCount(1, $page->entries, $number);

        return $page->entries[0];
    }

    /** @return list<string> */
    private static function numbers(OnePieceBuildPage $page): array
    {
        return array_map(static fn (OnePieceBuildEntry $e): string => $e->number, $page->entries);
    }

    private function newGame(string $slug): Game
    {
        $game = (new Game())->setName('One Piece Card Game (' . $slug . ')')->setSlug($slug);
        $this->entityManager->persist($game);
        $this->entityManager->flush();

        return $game;
    }

    /** @return array<string, mixed> */
    private static function document(): array
    {
        $document = self::fixture();
        $document['sets'][] = [
            'seriesId' => self::TEST_SET, 'code' => 'OP-99',
            'name' => 'BOOSTER -TEST- [OP-99]',
            'source' => 'fr',
        ];
        $document['sets'][] = [
            'seriesId' => self::REPRINT_SET, 'code' => 'PRB-99',
            'name' => 'PREMIUM [PRB-99]',
            'source' => 'fr',
        ];
        $cards = [
            ['OP99-001', 'personnage', ['noir'], 2, 3000, 1000, null, []],
            ['OP99-002', 'personnage', ['noir', 'rouge'], 10, 9000, null, null, ['blocker']],
            ['OP99-003', 'evenement', ['jaune'], 11, null, null, null, []],
            ['OP99-004', 'don', ['rouge'], null, null, null, null, []],
            ['OP99-005', 'leader', ['noir'], null, 5000, null, 5, []],
            ['OP16-042', 'personnage', ['vert'], 4, 4000, 2000, null, []],
            ['OP99-006', 'personnage', ['noir'], 3, 3000, null, null, []],
        ];
        foreach ($cards as $i => [$number, $category, $colors, $cost, $power, $counter, $life, $keywords]) {
            $printings = [self::printing($number, true, self::TEST_SET)];
            if ($number === 'OP99-001') {
                $printings[] = self::printing($number . '_r1', false, self::REPRINT_SET);
            }
            $document['cards'][] = [
                'number' => $number, 'set' => self::TEST_SET, 'language' => 'fr', 'name' => 'Carte d\'essai ' . $i,
                'category' => $category, 'colors' => $colors, 'types' => ['Essai'], 'attributes' => [],
                'power' => $power, 'cost' => $cost, 'life' => $life, 'counter' => $counter, 'text' => 'Texte neutre.',
                'triggerText' => null, 'block' => '4',
                'keywords' => array_map(static fn (string $id): array => ['id' => $id], $keywords),
                'printings' => $printings,
            ];
        }

        return $document;
    }

    /** @return array<string, mixed> */
    private static function printing(string $id, bool $base, string $set): array
    {
        return [
            'id' => $id, 'base' => $base, 'set' => $set, 'extension' => 'Set de test',
            'rarity' => 'C', 'image' => 'https://example.test/' . $id . '.webp',
        ];
    }

    /** @return array<string, mixed> */
    private static function fixture(): array
    {
        $document = json_decode((string) file_get_contents(self::FIXTURE), true, 512, \JSON_THROW_ON_ERROR);
        \assert(\is_array($document));

        return $document;
    }
}
