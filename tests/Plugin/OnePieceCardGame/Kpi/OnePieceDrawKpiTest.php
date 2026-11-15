<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Kpi;

use App\Core\Card\Entity\Card;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Core\Math\Hypergeometric;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceDeckPopulation;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceDrawKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulation;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulationGroups;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceTurnModel;
use PHPUnit\Framework\TestCase;

/**
 * `OnePieceDrawKpi` on `Resources/Decks/demonstration-ace-rouge.txt` built in memory (one-piece E3/2.3, ⚖️ E3-6):
 * every expected value is a fraction of binomials computed HERE, by {@see self::c()}, never by `Hypergeometric` and
 * never a float copied from the output.
 */
final class OnePieceDrawKpiTest extends TestCase
{
    private const DELTA = 1e-12;

    private const BBB = 'Équipage de Barbe Blanche';

    /**
     * The 15 numbers of the list, with the characteristics of the tracked corpus (`Cards/cards.normalized.json`):
     * copies, category, cost, Counter, types, keywords.
     *
     * @var array<string, array{int, OnePieceCardCategory, int, ?int, list<string>, list<string>}>
     */
    private const ACE_DECK = [
        'OP16-002' => [4, OnePieceCardCategory::Character, 1, 1000, ['Pays de Wano', self::BBB], ['on_play']],
        'OP16-010' => [4, OnePieceCardCategory::Character, 1, 2000, ['Hommes-poissons', self::BBB], ['on_play', 'ko']],
        'OP17-012' => [4, OnePieceCardCategory::Character, 2, 1000, [self::BBB], ['blocker', 'on_ko']],
        'OP17-016' => [4, OnePieceCardCategory::Character, 3, 2000, [self::BBB], ['on_play', 'ko']],
        'OP18-014' => [4, OnePieceCardCategory::Character, 3, null, ["Royaume d'Alabasta", self::BBB],
            ['when_attacking', 'rush']],
        'OP16-009' => [4, OnePieceCardCategory::Character, 4, 1000, [self::BBB], ['on_play', 'rush']],
        'OP17-009' => [4, OnePieceCardCategory::Character, 4, 1000, [self::BBB], ['opponents_turn', 'on_play', 'ko']],
        'OP16-118' => [4, OnePieceCardCategory::Character, 5, 1000, [self::BBB], ['on_play', 'on_ko']],
        'OP17-015' => [3, OnePieceCardCategory::Character, 5, 1000, [self::BBB], ['ko', 'on_ko']],
        'OP17-013' => [3, OnePieceCardCategory::Character, 6, 1000, [self::BBB], ['on_play']],
        'OP16-004' => [2, OnePieceCardCategory::Character, 7, 2000, [self::BBB], []],
        'OP16-003' => [2, OnePieceCardCategory::Character, 8, null, ['Quatre Empereurs', self::BBB],
            ['your_turn', 'double_attack', 'on_play']],
        'OP17-017' => [4, OnePieceCardCategory::Event, 1, null, ['Quatre Empereurs', self::BBB], ['counter']],
        'OP17-019' => [2, OnePieceCardCategory::Event, 1, null, ['Quatre Empereurs', self::BBB], ['main', 'trigger']],
        'OP16-021' => [2, OnePieceCardCategory::Stage, 1, null, [self::BBB], ['on_play', 'activate_main']],
    ];

    private int $nextId = 1;

    public function test_opening_hand_is_one_minus_the_hands_without_the_card(): void
    {
        $payload = $this->kpi()->openingHand($this->population());

        self::assertSame(50, $payload['population']);
        self::assertSame(5, $payload['drawn']);
        $this->near($this->hit(50, 4, 5), $this->card($payload, 'OP16-002')['probability']);
        $this->near($this->hit(50, 2, 5), $this->card($payload, 'OP16-003')['probability']);
        self::assertSame(['copies', 'probability'], array_keys($payload['groups']['counter:1000']));
        self::assertSame(26, $payload['groups']['counter:1000']['copies']);
        $this->near($this->hit(50, 26, 5), $payload['groups']['counter:1000']['probability']);
        $this->near($this->hit(50, 42, 5), $payload['groups']['category:personnage']['probability']);
        self::assertSame(1.0, $payload['groups']['type:' . self::BBB]['probability'], 'all 50 cards carry the type');
    }

    public function test_the_groups_are_the_columns_of_the_corpus_and_their_copies(): void
    {
        $groups = (new OnePiecePopulationGroups())->of($this->population());

        self::assertSame(42, $groups['category:personnage']);
        self::assertSame(6, $groups['category:evenement']);
        self::assertSame(2, $groups['category:lieu']);
        self::assertSame(16, $groups['cost:1']);
        self::assertSame(2, $groups['cost:8']);
        self::assertSame(26, $groups['counter:1000']);
        self::assertSame(10, $groups['counter:2000']);
        self::assertSame(4, $groups['keyword:blocker']);
        self::assertSame(31, $groups['keyword:on_play']);
        self::assertSame(8, $groups['type:Quatre Empereurs']);
        self::assertSame(50, $groups['type:' . self::BBB]);
        self::assertArrayNotHasKey('counter:0', $groups);
        $keys = array_keys($groups);
        self::assertSame('cost:8', $keys[array_search('cost:1', $keys, true) + 7], 'natural order, cost:1 to cost:8');
    }

    public function test_mulligan_gain_is_two_independent_hands(): void
    {
        $payload = $this->kpi()->mulliganGain($this->population());
        $izo = $this->card($payload, 'OP16-002');
        $miss = $this->c(46, 5) / $this->c(50, 5);

        $this->near(1 - $miss, $izo['opening_hand']);
        $this->near(1 - $miss * $miss, $izo['with_mulligan']);
        $this->near($miss - $miss * $miss, $izo['gain']);
        $costOne = $this->c(34, 5) / $this->c(50, 5);
        $this->near(1 - $costOne * $costOne, $payload['groups']['cost:1']['with_mulligan']);
        self::assertSame(['copies', 'gain', 'number', 'opening_hand', 'with_mulligan'], array_keys($izo));
    }

    public function test_seen_by_turn_draws_the_cards_seen_of_each_seat(): void
    {
        $payload = $this->kpi()->seenByTurn($this->population());

        self::assertSame(['first', 'population', 'second'], array_keys($payload));
        self::assertSame(range(5, 14), array_values($payload['first']['cards_seen']));
        self::assertSame(range(1, 10), array_keys($payload['second']['cards_seen']));
        $first = $this->card($payload['first'], 'OP16-002')['by_turn'];
        $second = $this->card($payload['second'], 'OP16-002')['by_turn'];
        $this->near($this->hit(50, 4, 5), $first[1]);
        $this->near($this->hit(50, 4, 14), $first[10]);
        $this->near($this->hit(50, 4, 15), $second[10]);
        $blocker = $payload['second']['groups']['keyword:blocker']['by_turn'][3];
        $this->near($this->hit(50, 4, 8), $blocker);
    }

    public function test_redundancy_is_a_table_of_copies_for_a_deck_of_this_size(): void
    {
        $payload = $this->kpi()->redundancy($this->population());

        self::assertSame([1, 2, 3, 4], array_keys($payload['copies']));
        $this->near($this->hit(50, 3, 5), $payload['copies'][3]['opening_hand']);
        $this->near($this->hit(50, 1, 9), $payload['copies'][1]['seen_by_turn']['second'][4]);
        $this->near(9 / 50, $payload['copies'][1]['seen_by_turn']['second'][4]);
        $this->near($this->hit(50, 4, 13), $payload['copies'][4]['seen_by_turn']['first'][9]);
    }

    public function test_deck_exhaustion_follows_the_leaders_life(): void
    {
        $payload = $this->kpi()->deckExhaustion($this->population());

        self::assertSame(
            [
                'deck_after_setup' => 40,
                'exhaustion_turn' => ['first' => 41, 'second' => 40],
                'life' => 5,
                'population' => 50,
            ],
            $payload,
        );
    }

    public function test_a_deck_of_forty_nine_cards_is_measured_as_it_is(): void
    {
        $kpi = $this->kpi();
        $population = $this->population(['OP16-021' => 1]);

        self::assertSame(49, $kpi->openingHand($population)['population']);
        $izo = $this->card($kpi->openingHand($population), 'OP16-002');
        $this->near($this->hit(49, 4, 5), $izo['probability']);
        $redundancy = $kpi->redundancy($population)['copies'][1];
        $this->near($this->hit(49, 1, 6), $redundancy['seen_by_turn']['second'][1]);
        self::assertSame(['first' => 40, 'second' => 39], $kpi->deckExhaustion($population)['exhaustion_turn']);
        self::assertSame(39, $kpi->deckExhaustion($population)['deck_after_setup']);
    }

    public function test_a_draw_larger_than_the_deck_is_capped(): void
    {
        $kpi = $this->kpi();
        $population = $this->population(['OP16-002' => 4, 'OP16-010' => 4], true);

        self::assertSame(8, $population->size());
        $seen = $this->card($kpi->seenByTurn($population)['first'], 'OP16-002');
        self::assertSame(1.0, $seen['by_turn'][10], '14 drawn of 8');
        $this->near($this->hit(8, 1, 5), $kpi->redundancy($population)['copies'][1]['opening_hand']);
        self::assertSame(1.0, $kpi->redundancy($population)['copies'][1]['seen_by_turn']['second'][3], '8 drawn of 8');
        self::assertSame(['first' => 1, 'second' => 0], $kpi->deckExhaustion($population)['exhaustion_turn']);
        self::assertSame(0, $kpi->deckExhaustion($population)['deck_after_setup']);
    }

    public function test_the_payloads_are_sorted_and_deterministic(): void
    {
        $kpi = $this->kpi();
        $payloads = $kpi->payloads($this->population());

        self::assertSame(
            ['deck_exhaustion', 'mulligan_gain', 'opening_hand', 'redundancy', 'seen_by_turn'],
            array_keys($payloads),
        );
        self::assertTrue(array_is_list($payloads['opening_hand']['cards']), 'per-card entries are a list');
        self::assertFalse(array_is_list($payloads['opening_hand']['groups']));
        $numbers = array_column($payloads['opening_hand']['cards'], 'number');
        $sorted = $numbers;
        sort($sorted, \SORT_STRING);
        self::assertSame($sorted, $numbers);
        self::assertCount(15, $numbers);
        self::assertSame(json_encode($payloads), json_encode($kpi->payloads($this->population())));
    }

    private function kpi(): OnePieceDrawKpi
    {
        return new OnePieceDrawKpi(new Hypergeometric(), new OnePieceTurnModel(), new OnePiecePopulationGroups());
    }

    private function near(float $expected, mixed $actual): void
    {
        self::assertEqualsWithDelta($expected, $actual, self::DELTA);
    }

    /**
     * P(at least one of `wanted` in `drawn` of `size`) = 1 − C(size − wanted, drawn) / C(size, drawn), by hand.
     */
    private function hit(int $size, int $wanted, int $drawn): float
    {
        return 1 - $this->c($size - $wanted, $drawn) / $this->c($size, $drawn);
    }

    /**
     * C(n, k) in integers — the test's own binomial, never `Hypergeometric::binomial()`.
     */
    private function c(int $n, int $k): float
    {
        if ($k < 0 || $k > $n) {
            return 0.0;
        }
        $result = 1;
        for ($i = 1; $i <= $k; ++$i) {
            $result = intdiv($result * ($n - $k + $i), $i);
        }

        return (float) $result;
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function card(array $payload, string $number): array
    {
        foreach ($payload['cards'] as $entry) {
            if ($entry['number'] === $number) {
                return $entry;
            }
        }
        self::fail('no entry for ' . $number);
    }

    /**
     * The demonstration deck, its copies overridden by `$copies`; `$only` keeps the overridden numbers alone.
     *
     * @param array<string, int> $copies
     */
    private function population(array $copies = [], bool $only = false): OnePiecePopulation
    {
        $deck = (new Deck())->setName('Essai')->setGame((new Game())->setName('One Piece')->setSlug('one_piece'));
        $leader = $this->printing('OP16-001', OnePieceCardCategory::Leader)->setLife(5)->setPower(5000);
        $deck->addDeckCard((new DeckCard())->setCard($leader)->setQuantity(1)->setSection('leader'));
        foreach (self::ACE_DECK as $number => [$quantity, $category, $cost, $counter, $types, $keywords]) {
            if ($only && !isset($copies[$number])) {
                continue;
            }
            $card = $this->printing($number, $category)->setCost($cost)->setCounter($counter)->setTypes($types)
                ->setKeywords($keywords);
            $line = (new DeckCard())->setCard($card)->setQuantity($copies[$number] ?? $quantity)->setSection('main');
            $deck->addDeckCard($line);
        }

        return (new OnePieceDeckPopulation())->of($deck);
    }

    private function printing(string $number, OnePieceCardCategory $category): CardOnePiece
    {
        $card = (new CardOnePiece())->setCardNumber($number)->setCategory($category)->setColors([OnePieceColor::Red]);
        $card->setName('Carte ' . $number)->setOriginId($number);
        (new \ReflectionProperty(Card::class, 'id'))->setValue($card, $this->nextId++);

        return $card;
    }
}
