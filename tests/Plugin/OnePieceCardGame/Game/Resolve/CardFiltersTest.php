<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Cost\CostPart;
use App\Plugin\OnePieceCardGame\Game\Cost\CostPlan;
use App\Plugin\OnePieceCardGame\Game\Cost\CostReading;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Resolve\CardFilters;
use App\Plugin\OnePieceCardGame\Game\Resolve\Gap;
use App\Plugin\OnePieceCardGame\Game\Resolve\VerbForms;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Cost\CostGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.2 — THE ONE READING of a selector's filters (`Resolve/CardFilters`), judged on cards of the HAND of a real
 * board: each filter the decks print on a card outside the field, the printed category, and the filters it does not
 * judge — named, never guessed. The cost nodes read are the cards' own (`OP17-015`, `OP16-045`).
 */
final class CardFiltersTest extends TestCase
{
    private const array HAND = ['OP16-004', 'OP16-003', 'OP17-017', 'OP16-021', 'OP16-045', 'EB05-050', 'OP17-081'];

    public function test_each_filter_on_a_card_of_the_hand(): void
    {
        [$game, $hand] = $this->hand();
        $cases = [
            'power equal 8000 (Curiel)' => [[['filter' => 'power', 'comparator' => 'equal', 'value' => 8000]], [0]],
            'cost 5 or more' => [[['filter' => 'cost', 'comparator' => 'or_more', 'value' => 5]], [0, 1]],
            'base_cost 1' => [[['filter' => 'base_cost', 'value' => 1]], [2, 3, 5]],
            'colour blue' => [[['filter' => 'color', 'value' => ['color' => 'bleu']]], [4]],
            'name' => [[['filter' => 'name', 'value' => ['reference' => 'name', 'text' => 'Gerd']]], [6]],
            'other than Gerd' => [
                [['filter' => 'other_than', 'value' => ['reference' => 'name', 'text' => 'Gerd']]], [0, 1, 2, 3, 4, 5]],
            'type' => [[['filter' => 'type', 'value' => ['reference' => 'type', 'text' => 'Impel Down']]], [4]],
            'type including' => [
                [['filter' => 'type_including', 'value' => ['reference' => 'type', 'text' => 'Whitebeard']]],
                [0, 1, 2, 3],
            ],
            'printed [Trigger]' => [[['filter' => 'has_keyword', 'value' => ['keyword' => 'trigger']]], [5]],
            'negated' => [[['filter' => 'has_keyword', 'value' => ['keyword' => 'trigger'], 'negated' => true]],
                [0, 1, 2, 3, 4, 6]],
        ];
        foreach ($cases as $case => [$filters, $positions]) {
            $target = new Node(['categories' => ['card'], 'filters' => $filters]);
            foreach ($filters as $filter) {
                self::assertNull(CardFilters::gap(new Node($filter), ZoneKind::Hand), $case);
            }
            $expected = array_map(static fn (int $position): string => $hand[$position], $positions);
            self::assertSame($expected, $this->filters()->candidates($game->state, 0, ZoneKind::Hand, $target), $case);
        }
    }

    /** 2.2 — `character_card`, `event`, `stage_card`: the printed category of a card outside the field. */
    public function test_the_printed_category_outside_the_field(): void
    {
        [$game, $hand] = $this->hand();
        $of = fn (string $category): array => $this->filters()->candidates(
            $game->state,
            0,
            ZoneKind::Hand,
            new Node(['categories' => [$category]]),
        );

        self::assertSame([$hand[0], $hand[1], $hand[4], $hand[5], $hand[6]], $of('character_card'));
        self::assertSame([$hand[2]], $of('event'));
        self::assertSame([$hand[3]], $of('stage_card'));
        self::assertSame('cible `leader` hors du terrain', CardFilters::categoryGap(['leader']));
    }

    /** What the reading does not judge is a gap, never a guess. */
    public function test_the_filters_it_does_not_judge_are_named(): void
    {
        $state = ['filter' => 'state', 'value' => ['state' => 'rested']];
        $trigger = ['filter' => 'has_keyword', 'value' => ['keyword' => 'trigger']];
        self::assertSame('filtre `state` hors du terrain', CardFilters::gap(new Node($state), ZoneKind::Hand));
        self::assertNull(CardFilters::gap(new Node($state)));
        self::assertNull(CardFilters::gap(new Node($trigger)), 'on the field since fiche 3.6.27 (FAQ `qa_op17`)');
        self::assertSame('filtre `has_keyword`', CardFilters::gap(new Node(['filter' => 'has_keyword',
            'value' => ['keyword' => 'blocker']]), ZoneKind::Hand));
        self::assertNull(CardFilters::gap(new Node(['filter' => 'cost', 'comparator' => 'between',
            'value' => 2, 'valueMax' => 4]), ZoneKind::Hand), 'a range is read since fiche 3.6.22');
        self::assertSame('filtre `cost`', CardFilters::gap(new Node(['filter' => 'cost',
            'comparator' => 'between', 'value' => 2]), ZoneKind::Hand), 'a range with no upper bound');
        $counter = new Node(['filter' => 'has_counter']);
        self::assertSame('filtre `has_counter`', CardFilters::gap($counter, ZoneKind::Hand));
    }

    /**
     * OP17-015 « You may trash 1 card with a type including "Whitebeard Pirates" from your hand » — its cost read into
     * a `trash_hand` (2.4.3.1), the cards of the hand it takes judged by the same reading. The `[On K.O.]` window it
     * sits on is not opened yet (fiche 3.6.4): the cost is tested on its own.
     */
    public function test_a_type_including_cost_takes_the_cards_whose_type_contains_the_text(): void
    {
        [$game, $hand] = $this->hand();
        $parts = CostReading::parts($this->cost('OP17-015', 't1'));
        self::assertIsArray($parts);
        self::assertSame(CostPart::TRASH_HAND, $parts[0]->kind);
        $plan = new CostPlan(SetupGames::corpus(), $this->filters());

        self::assertSame(
            [[$hand[0]], [$hand[1]], [$hand[2]], [$hand[3]]],
            $plan->pick($game->state, 0, $parts)?->options(),
        );
        $this->expectException(\LogicException::class);
        (new CostPlan(SetupGames::corpus()))->pick($game->state, 0, $parts);
    }

    /** OP16-045's cost read on the field; « to the deck » with no position is a gap of the AST, top or bottom read. */
    public function test_return_to_where_the_cost_prints(): void
    {
        $cost = $this->cost('OP16-045', 't1');
        $parts = CostReading::parts($cost);
        self::assertIsArray($parts);
        self::assertSame([CostPart::RETURN_FIELD, ZoneKind::Hand], [$parts[0]->kind, $parts[0]->to]);

        $data = $cost->data;
        $data['actions'][0]['instruction']['to'] = ['zone' => 'deck_zone', 'owner' => 'owners', 'position' => null];
        $gap = CostReading::parts(new Node($data));
        self::assertInstanceOf(Gap::class, $gap);
        self::assertSame(['ast', 'position absente sur `return` vers le deck'], [$gap->cause, $gap->missing]);

        $data['actions'][0]['instruction']['to']['position'] = 'bottom';
        $bottom = CostReading::parts(new Node($data));
        self::assertIsArray($bottom);
        self::assertSame([ZoneKind::Deck, false], [$bottom[0]->to, $bottom[0]->toTop]);
    }

    /** A cost filter the reading does not judge skips the effect, « coût : filtre … ». */
    public function test_a_cost_filter_it_does_not_judge_is_a_gap(): void
    {
        $data = $this->cost('OP17-109', 't0')->data;
        $data['actions'][0]['instruction']['target']['filters'][0]['value'] = ['keyword' => 'blocker'];

        $gap = CostReading::parts(new Node($data));

        self::assertInstanceOf(Gap::class, $gap);
        self::assertSame(['moteur', 'coût : filtre `has_keyword`'], [$gap->cause, $gap->missing]);
    }

    /**
     * 3.5.2 — `add` from the trash to the hand, read with its filters: OP17-081 « Add up to 1 Character card with a
     * cost of 8 or less other than [Gerd] from your trash to your hand », ST27-005 « [On K.O.] Add up to 1 black card
     * from your trash to your hand » (its window is not opened yet, fiche 3.6.4).
     */
    public function test_add_from_the_trash_is_read_with_its_filters(): void
    {
        foreach (['OP17-081' => 't1', 'ST27-005' => 't1'] as $number => $effect) {
            foreach ((new ArtefactFiles())->effects($number) as $compiled) {
                if ($compiled->id() === $effect) {
                    self::assertNull(VerbForms::gap($compiled->instructions()[0]), $number);
                    self::assertTrue(VerbForms::fromTrash($compiled->instructions()[0]), $number);
                }
            }
        }
    }

    /** @return array{0: LiveGame, 1: list<string>} seat 0's hand of turn 5, its first seven cards renamed */
    private function hand(): array
    {
        $game = ResolveGames::atTurnFive('demonstration-ace-rouge', 'demonstration-luffy-vert-bleu');
        $game = ResolveGames::keep($game, 0, 'hand', count(self::HAND));
        $game = CostGames::hand($game, 0, self::HAND);

        return [$game, $game->state->seat(0)->zone(ZoneKind::Hand)->ids()];
    }

    private function filters(): CardFilters
    {
        return FieldGames::readers()->filters;
    }

    private function cost(string $number, string $effect): Node
    {
        foreach ((new ArtefactFiles())->effects($number) as $compiled) {
            if ($compiled->id() === $effect) {
                return $compiled->node->node('cost') ?? throw new \LogicException('No cost on ' . $number);
            }
        }

        throw new \LogicException(sprintf('No effect %s on %s', $effect, $number));
    }
}
