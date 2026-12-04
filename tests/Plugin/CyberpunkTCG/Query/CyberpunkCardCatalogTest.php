<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Query;

use App\Core\Card\Query\CardCatalogFilterInterface;
use App\Core\Card\Query\CardCatalogService;
use App\Core\Card\Query\CardPage;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use App\Plugin\CyberpunkTCG\Query\CyberpunkCardCatalog;
use App\Plugin\CyberpunkTCG\Query\CyberpunkFacetDictionary;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardFacets;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * The Cyberpunk TCG catalogue on the test database (cyberpunk E2/5.1): every count is checked against the tracked
 * corpus read independently — `Cards/cards.json` and the facets compiled from it —, never against a number written
 * here. Union inside a criterion, intersection between two, one card once by default.
 */
final class CyberpunkCardCatalogTest extends KernelTestCase
{
    private const ROOT = __DIR__.'/../../../..';

    private CyberpunkCardCatalog $catalog;

    private Game $game;

    /** @var list<array<string, mixed>> */
    private array $cards = [];

    protected function setUp(): void
    {
        self::bootKernel();
        $service = static::getContainer()->get(CardCatalogService::class);
        \assert($service instanceof CardCatalogService);
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $game = $entityManager->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (!$game instanceof Game) {
            self::markTestSkipped('The test database has no Cyberpunk TCG corpus: `make db-test`.');
        }
        $catalog = $service->catalog($game);
        self::assertInstanceOf(CyberpunkCardCatalog::class, $catalog, 'the Core resolves the plugin by its slug');
        $this->catalog = $catalog;
        $this->game = $game;
        $path = self::ROOT.'/src/Plugin/CyberpunkTCG/Cards/cards.json';
        $corpus = json_decode((string) file_get_contents($path), true);
        \assert(\is_array($corpus) && \is_array($corpus['cards']));
        $facets = (new CyberpunkCardFacets(self::ROOT))->of($corpus);
        foreach ($corpus['cards'] as $card) {
            $this->cards[] = [...$card, ...$facets[$card['id']]];
        }
    }

    public function test_by_default_one_card_once_its_default_printing(): void
    {
        $page = $this->page([]);

        self::assertSame(\count($this->cards), $page->total);
        self::assertSame(\count($this->cards), $this->catalog->total($this->game, $this->catalog->filter([])));
        $sources = [];
        for ($number = 1; $number <= $page->pageCount(); ++$number) {
            foreach ($this->page([], $number)->items as $card) {
                self::assertInstanceOf(CardCyberpunk::class, $card);
                self::assertTrue($card->isDefaultPrinting(), (string) $card->getOriginId());
                $sources[] = $card->getSourceCardId();
            }
        }
        self::assertCount(\count($this->cards), array_unique($sources), 'every card once, over every page');
    }

    public function test_every_printing_on_demand(): void
    {
        $printings = array_sum(array_map(static fn (array $card): int => \count($card['printings']), $this->cards));

        self::assertSame($printings, $this->page(['printing' => 'all'])->total);
    }

    /** ADR 0547: the « M » of « N of M » counts what the list looks at — cards, or every printing — and nothing else. */
    public function test_the_total_follows_what_the_list_counts(): void
    {
        $printings = array_sum(array_map(static fn (array $card): int => \count($card['printings']), $this->cards));
        $total = fn (array $query): int => $this->catalog->total($this->game, $this->catalog->filter($query));

        self::assertSame(\count($this->cards), $total(['color' => ['red'], 'keyword' => ['blocker']]));
        self::assertSame($printings, $total(['printing' => 'all']));
        self::assertSame($printings, $total(['printing' => 'all', 'rarity' => ['Nova Rare'], 'language' => ['fr']]));
        self::assertLessThan($printings, $this->page(['printing' => 'all', 'rarity' => ['Nova Rare']])->total);
    }

    public function test_a_list_criterion_is_a_union_and_two_criteria_an_intersection(): void
    {
        $red = $this->expected(static fn (array $c): bool => $c['color'] === 'Red');
        $redOrBlue = $this->expected(static fn (array $c): bool => \in_array($c['color'], ['Red', 'Blue'], true));
        $redOrBlueUnits = $this->expected(
            static fn (array $c): bool => \in_array($c['color'], ['Red', 'Blue'], true) && $c['card_type'] === 'Unit',
        );

        self::assertSame($red, $this->page(['color' => ['red']])->total);
        self::assertSame($redOrBlue, $this->page(['color' => ['red', 'blue']])->total);
        self::assertSame($redOrBlueUnits, $this->page(['color' => ['red', 'blue'], 'type' => ['unit']])->total);
        self::assertLessThan($redOrBlue, $redOrBlueUnits);
    }

    public function test_each_criterion_counts_what_the_corpus_says(): void
    {
        $cases = [
            [['tag' => ['ganger']], static fn (array $c): bool => \in_array('Ganger', $c['classifications'], true)],
            [['cost_min' => '2', 'cost_max' => '4'], static fn (array $c): bool
                => \in_array($c['cost'], [2, 3, 4], true)],
            [['cost_none' => '1'], static fn (array $c): bool => $c['cost'] === null],
            [['cost_max' => '1', 'cost_none' => '1'], static fn (array $c): bool
                => $c['cost'] === null || $c['cost'] <= 1],
            [['power_none' => '1'], static fn (array $c): bool => $c['power'] === null],
            [['power_min' => '10'], static fn (array $c): bool => $c['power'] !== null && $c['power'] >= 10],
            [['ram_min' => '3', 'ram_max' => '3'], static fn (array $c): bool => $c['ram'] === 3],
            [['sellable' => '1'], static fn (array $c): bool => $c['is_eddiable'] === true],
            [['sellable' => '0'], static fn (array $c): bool => $c['is_eddiable'] === false],
            [['q' => 'v:'], static fn (array $c): bool => str_contains(mb_strtolower($c['display_name']), 'v:')],
            [['keyword' => ['blocker']], static fn (array $c): bool => \in_array('blocker', $c['astKeywords'], true)],
            [['keyword' => ['play', 'call']], static fn (array $c): bool
                => array_intersect(['play', 'call'], $c['astKeywords']) !== []],
            [['verb' => ['on_blocker']], static fn (array $c): bool => \in_array('on_blocker', $c['astVerbs'], true)],
            [['keyword' => ['blocker'], 'verb' => ['on_blocker']], static fn (array $c): bool
                => \in_array('blocker', $c['astKeywords'], true) && \in_array('on_blocker', $c['astVerbs'], true)],
            [['genre' => ['activated']], static fn (array $c): bool => \in_array('activated', $c['astGenres'], true)],
            [['verb' => ['draw']], static fn (array $c): bool => \in_array('draw', $c['astVerbs'], true)],
            [['verb' => ['draw'], 'keyword' => ['play']], static fn (array $c): bool
                => \in_array('draw', $c['astVerbs'], true) && \in_array('play', $c['astKeywords'], true)],
        ];
        foreach ($cases as [$query, $keep]) {
            $label = json_encode($query, \JSON_THROW_ON_ERROR);
            self::assertSame($this->expected($keep), $this->page($query)->total, $label);
        }
    }

    /** A printing's criterion keeps a card through the printing that matches — still once (5.1, question 4). */
    public function test_a_printing_criterion_keeps_the_card_through_its_matching_printing(): void
    {
        $withPrinting = fn (\Closure $keep): int => $this->expected(
            static fn (array $c): bool => array_filter($c['printings'], $keep) !== [],
        );
        $french = $this->page(['language' => ['fr']]);

        self::assertSame($withPrinting(static fn (array $p): bool => $p['language'] === 'fr'), $french->total);
        foreach ($french->items as $card) {
            self::assertInstanceOf(CardCyberpunk::class, $card);
            self::assertSame('fr', $card->getLanguage());
        }
        self::assertSame(
            $withPrinting(static fn (array $p): bool => $p['rarity'] === 'Iconic Legend'),
            $this->page(['rarity' => ['Iconic Legend']])->total,
        );
        self::assertSame(
            $withPrinting(static fn (array $p): bool => $p['collector_number'] === '005a'),
            $this->page(['number' => '005a'])->total,
        );
        self::assertSame(
            $withPrinting(static fn (array $p): bool => $p['set']['code'] === 'welcometonightcityretail-fr'),
            $this->page(['set' => 'welcometonightcityretail-fr'])->total,
        );
    }

    public function test_an_unknown_value_finds_no_card_and_a_page_out_of_bounds_is_the_last(): void
    {
        self::assertSame(0, $this->page(['tag' => ['nobody'], 'number' => '999z'])->total);
        $last = $this->page([], 99);

        self::assertSame($last->pageCount(), $last->page);
        self::assertNotSame([], $last->items);
    }

    public function test_the_bar_offers_every_value_with_its_cards(): void
    {
        $context = $this->catalog->filtersContext($this->game, $this->catalog->filter(['verb' => ['draw']]));
        $count = static fn (array $options, string $value): ?int
            => array_column($options, 'count', 'value')[$value] ?? null;

        self::assertSame(['red', 'green', 'blue', 'yellow'], array_column($context['colors'], 'value'));
        $yellow = $this->expected(static fn (array $c): bool => $c['color'] === 'Yellow');
        self::assertSame($yellow, $count($context['colors'], 'yellow'));
        self::assertCount(39, $context['tags']);
        self::assertCount(9, $context['keywords']);
        self::assertSame('Go Solo', array_column($context['keywords'], 'label', 'value')['go_solo']);
        self::assertCount(39, $context['verbs'], 'the 36 verbs the corpus uses, and 3 effects on a keyword (ADR 0549)');
        foreach (['on_adrenaline', 'on_blocker', 'on_go_solo'] as $effect) {
            $expected = $this->expected(static fn (array $c): bool => \in_array($effect, $c['astVerbs'], true));
            self::assertSame($expected, $count($context['verbs'], $effect), $effect);
            self::assertGreaterThan(0, $expected);
        }
        self::assertSame('draw', $context['verbs'][0]['value'], 'by number of cards');
        self::assertTrue($context['verbs'][0]['selected']);
        self::assertSame(
            ['activated', 'choice_options', 'keyword', 'persistent', 'program_effect', 'replacement', 'triggered'],
            self::sorted(array_column($context['genres'], 'value')),
            'no genre of a line that is not an ability',
        );
        self::assertSame(\count($this->cards), $context['printings']['cards']);
        self::assertSame($this->expected(static fn (array $c): bool => $c['cost'] === null), $context['cost']['none']);
    }

    public function test_one_chip_per_value_and_its_cross_keeps_the_others(): void
    {
        $filter = $this->catalog->filter([
            'game' => (string) $this->game->getId(), 'color' => ['red', 'blue'], 'tag' => ['ganger'],
            'cost_min' => '2', 'cost_none' => '1', 'verb' => ['look_at'], 'printing' => 'all',
        ]);
        $chips = $this->catalog->chips($this->game, $filter);

        self::assertSame(
            ['Color Blue', 'Color Red', 'Classification Ganger', 'Cost ≥ 2 or none', 'Printings Every printing',
                'Does look at'],
            array_map(static fn ($chip): string => $chip->key.' '.$chip->value, $chips),
        );
        self::assertSame(['red'], $chips[0]->query['color']);
        self::assertArrayNotHasKey('cost_none', $chips[3]->query, 'a range goes whole');
        self::assertSame($this->game->getId(), $chips[0]->query['game'], 'the game stays');
    }

    /**
     * ADR 0550: a group finds the cards that do ANY of its values — the same list as its verbs chosen by hand —, the
     * bar counts it so, and a chosen group is one chip whose cross takes all its verbs away.
     */
    public function test_a_group_finds_what_its_verbs_find_and_is_one_chip(): void
    {
        $dictionary = new CyberpunkFacetDictionary(self::ROOT);
        $context = $this->catalog->filtersContext($this->game, $this->catalog->filter([]));
        $counts = array_column($context['groups'], 'count', 'value');
        foreach ($dictionary->ids(CyberpunkFacetDictionary::GROUP) as $group) {
            $members = $dictionary->members($group);
            $expected = $this->expected(static fn (array $c): bool => array_intersect($members, $c['astVerbs']) !== []);
            self::assertSame($expected, $this->page(['group' => [$group]])->total, $group);
            self::assertSame($expected, $this->page(['verb' => $members])->total, $group);
            self::assertSame($expected, $counts[$group], $group);
        }

        $filter = $this->catalog->filter([
            'game' => (string) $this->game->getId(), 'group' => ['destruction', 'hand'], 'verb' => ['swap'],
        ]);
        $chips = $this->catalog->chips($this->game, $filter);
        self::assertSame(
            ['Effects Draw and hand', 'Effects Destruction', 'Does swap'],
            array_map(static fn ($chip): string => $chip->key.' '.$chip->value, $chips),
        );
        self::assertSame(['defeat', 'swap'], $chips[0]->query['verb'], 'the cross of a group takes its verbs away');
        self::assertSame(['add', 'defeat', 'draw', 'return'], $chips[2]->query['verb']);
    }

    public function test_a_filter_of_another_catalogue_is_refused(): void
    {
        $foreign = new class () implements CardCatalogFilterInterface {
            public function toQuery(): array
            {
                return [];
            }

            public function isActive(): bool
            {
                return false;
            }
        };

        $this->expectException(\InvalidArgumentException::class);
        $this->catalog->page($this->game, $foreign, 1);
    }

    /** @param array<string, mixed> $query */
    private function page(array $query, int $page = 1): CardPage
    {
        return $this->catalog->page($this->game, $this->catalog->filter($query), $page);
    }

    /** @param \Closure(array<string, mixed>): bool $keep */
    private function expected(\Closure $keep): int
    {
        return \count(array_filter($this->cards, $keep));
    }

    /**
     * @param list<string> $values
     * @return list<string>
     */
    private static function sorted(array $values): array
    {
        sort($values);

        return $values;
    }
}
