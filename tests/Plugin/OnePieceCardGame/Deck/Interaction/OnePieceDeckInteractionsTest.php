<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Deck\Interaction;

use App\Plugin\OnePieceCardGame\Deck\Interaction\Graph\OnePieceDeckGraph;
use App\Plugin\OnePieceCardGame\Deck\Interaction\Graph\OnePieceGraphAside;
use App\Plugin\OnePieceCardGame\Deck\Interaction\Graph\OnePieceGraphEdge;
use App\Plugin\OnePieceCardGame\Deck\Interaction\Graph\OnePieceGraphKey;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceDeckInteractions;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionSide;
use App\Plugin\OnePieceCardGame\Deck\Interaction\Reading\OnePieceNodeSide;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceCompiledDeck;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceCompiledKnowledge;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceLeaderConditionKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceLeaderConditions;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * `OnePieceDeckInteractions` on the six lists of `Resources/Decks/` — one-piece E8/2.3.
 *
 * Held: the graph is provider → key → demander and nothing else, in a deterministic order; the Leader conditions give
 * the verdict of the KPI `leader_conditions`, leaf by leaf (ADR 0613, ADR 0621); the rule feeds what no card feeds
 * (ADR 0610) and a card that feeds itself (ADR 0614); the « +12 cost » of a Character is read in the deck (ADR 0333);
 * the opponent's family (ADR 0615) and the mark (ADR 0616) are on their keys; what is not an edge is set aside, named.
 */
final class OnePieceDeckInteractionsTest extends TestCase
{
    private OnePieceTrackedDecks $decks;
    private OnePieceDeckInteractions $graphs;
    private OnePieceCompiledKnowledge $knowledge;

    protected function setUp(): void
    {
        self::assertTrue(OnePieceTrackedDecks::artifactsOnDisk(), 'make onepiece-ast-generate, onepiece-index-build');
        $this->decks = new OnePieceTrackedDecks();
        $this->graphs = OnePieceDeckInteractions::fromProjectDir(OnePieceTrackedDecks::PROJECT);
        $this->knowledge = new OnePieceCompiledKnowledge(OnePieceTrackedDecks::PROJECT);
    }

    /** @return array<string, array{string}> */
    public static function lists(): array
    {
        return OnePieceInteractionChainsAgreementTest::lists();
    }

    #[DataProvider('lists')]
    public function test_a_key_has_providers_and_demanders_and_the_order_does_not_depend_on_the_deck_order(
        string $file,
    ): void {
        $population = $this->decks->population($file);
        $graph = $this->graph($population);
        $cards = array_column(array_map(static fn ($c): array => $c->payload(), $graph->cards), 'number');

        self::assertTrue($graph->isMeasured());
        self::assertSame((string) $population->leader->getCardNumber(), $graph->cards[0]->number);
        self::assertTrue($graph->cards[0]->leader);
        self::assertSame(1, $graph->cards[0]->copies);
        self::assertSame(50, array_sum(array_map(static fn ($c): int => $c->copies, \array_slice($graph->cards, 1))));
        foreach ($graph->keys as $key) {
            self::assertNotSame([], $key->providers, $key->id());
            self::assertNotSame([], $key->demanders, $key->id());
            foreach ($key->demanders as $edge) {
                self::assertSame(OnePieceGraphEdge::DEMAND, $edge->by);
                self::assertContains($edge->node, $cards);
                self::assertNotSame([], $edge->sites);
            }
            foreach ($key->providers as $edge) {
                self::assertContains($edge->by, [OnePieceGraphEdge::RULE, OnePieceGraphEdge::CHARACTERISTIC,
                    OnePieceGraphEdge::TEXT, OnePieceGraphEdge::LEADER]);
                self::assertTrue(OnePieceGraphEdge::RULE === $edge->by ? isset($graph->rules[$edge->node])
                    : \in_array($edge->node, $cards, true), $key->id() . ' ' . $edge->node);
            }
        }
        $reversed = new OnePiecePopulation(
            $population->leader,
            $population->life,
            array_reverse($population->cards),
            $population->snapshot,
        );
        $keys = $graph->payload()['keys'];
        self::assertSame(json_encode($keys), json_encode($this->graph($reversed)->payload()['keys']));
    }

    #[DataProvider('lists')]
    public function test_the_leader_conditions_give_the_verdict_of_the_kpi_leaf_by_leaf(string $file): void
    {
        $population = $this->decks->population($file);
        $compiled = $this->knowledge->of($population);
        $number = (string) $population->leader->getCardNumber();
        $leader = OnePieceLeaderConditions::of($population->leader, $compiled->artifacts[$number] ?? null);
        $kpi = [];
        foreach ((new OnePieceLeaderConditionKpi())->payload($compiled, $population, $leader)['sites'] as $site) {
            foreach ($site['leaves'] as $leaf) {
                $kpi[] = $site['number'] . ' ' . $leaf['form'] . (null === $leaf['value'] ? '' : ':' . $leaf['value'])
                    . ' ' . $leaf['verdict'];
            }
        }
        $graph = [];
        foreach ($this->graphs->of($population, $compiled)->keys as $key) {
            foreach ('leader_condition' === $key->form ? $key->demanders : [] as $edge) {
                $graph[] = $edge->node . ' ' . substr($key->key, \strlen('leader_condition:')) . ' met';
            }
        }
        foreach ($this->graphs->of($population, $compiled)->aside as $aside) {
            $verdict = [OnePieceGraphAside::LEADER_NOT_MET => 'not_met', OnePieceGraphAside::LEADER_UNREAD => 'unread'];
            if ('leader_condition' === $aside->form && isset($verdict[$aside->reason])) {
                $graph[] = $aside->number . ' ' . preg_replace('/^leader_condition:/', '', $aside->detail) . ' '
                    . $verdict[$aside->reason];
            }
        }

        self::assertNotSame([], $kpi, $file);
        self::assertSame(self::set($kpi), self::set($graph), $file);
    }

    public function test_the_plus_twelve_cost_of_a_character_is_read_with_the_deck_and_the_unsided_key_is_marked(): void
    {
        $key = $this->key('koala_hand_cream_11_10_2026.txt', 'bound:character|cost:or_more:12@unsided');

        self::assertSame(['EB05-047', 'OP17-089', 'OP17-119'], $key->providerCards());
        self::assertSame(OnePieceGraphEdge::CHARACTERISTIC, $key->providers[0]->by);
        self::assertCount(8, $key->demanders);
        self::assertSame('Your opponent can also fill it', $key->mark);
        self::assertNull($this->key('koala_hand_cream_11_10_2026.txt', 'trash@own')->mark);
    }

    public function test_the_rule_feeds_what_no_card_feeds_and_a_card_that_feeds_itself(): void
    {
        $don = $this->key('demonstration-ace-rouge.txt', 'don_field@own');
        $ko = $this->key('demonstration-ace-rouge.txt', 'ko@self');
        $life = $this->key('koala_hand_cream_11_10_2026.txt', 'life_low:2@own');

        self::assertSame([['6.4.1', 'rule']], array_map(static fn ($e): array => [$e->node, $e->by], $don->providers));
        self::assertSame(['OP16-021'], array_column(array_map(static fn ($e) => $e->payload(), $don->demanders), 'node'));
        self::assertSame('7.1.4.1.2', $ko->providers[0]->node);
        self::assertSame(['OP17-015'], $ko->providerCards());
        self::assertSame('ko', $ko->family);
        self::assertSame(['4.6.2.1'], array_map(static fn ($e): string => $e->node, $life->providers));
    }

    public function test_the_opponent_family_and_the_leader_as_provider(): void
    {
        $rested = $this->key('demonstration-ace-rouge.txt', 'opponent_rested@opponent');
        $leader = $this->key('purple_kaido_shimomon_11_12_2026.txt', 'leader_condition:type:Animal Kingdom Pirates@own');
        $type = $this->key('demonstration-ace-rouge.txt', 'type:card|type_including:Whitebeard Pirates@own');

        self::assertSame('opponent', $rested->family);
        self::assertSame('7.1.1.1', $rested->providers[0]->node);
        self::assertSame([['OP17-058', 'leader']], array_map(
            static fn ($e): array => [$e->node, $e->by],
            $leader->providers,
        ));
        self::assertCount(7, $leader->demanders);
        self::assertContains('OP16-001', $type->providerCards());
        self::assertCount(16, $type->providerCards());
    }

    public function test_what_is_not_an_edge_is_set_aside_with_its_reason(): void
    {
        $aside = array_map(
            static fn (OnePieceGraphAside $a): string => $a->reason . ' ' . $a->number . ' ' . $a->detail,
            $this->graph($this->decks->population('demonstration-ace-rouge.txt'))->aside,
        );

        self::assertSame([
            'no_provider OP16-118 name:|name:Monkey.D.Luffy',
            'leader_condition_not_met OP17-013 leader_condition:name:Edward.Newgate',
            'description_unread OP17-017 category:leader_or_character',
            'only_itself OP18-014 type:character|type:Alabasta',
        ], $aside);
    }

    public function test_the_side_of_teach_follows_the_one_constant_of_the_open_doubt(): void
    {
        $graph = $this->graph($this->decks->population('black_teach_sabotee_yp_11_08_2026.txt'));
        $sides = [];
        foreach ($graph->keys as $key) {
            foreach ($key->demanders as $edge) {
                foreach ($edge->sites as $site) {
                    if ('ST27-005' === $edge->node && 't0.i0' === $site['node'] && str_contains($key->form, 'bound')) {
                        $sides[] = $key->side;
                    }
                }
            }
        }

        self::assertSame([OnePieceNodeSide::OWNERLESS->value], $sides);
        $forms = [OnePieceInteractionSide::Unsided->value => 'bound',
            OnePieceInteractionSide::Opponent->value => 'opponent_bound'];
        self::assertSame($forms[OnePieceNodeSide::OWNERLESS->value], $this->formOf($graph, 'ST27-005', 't0.i0'));
    }

    public function test_a_deck_without_artifacts_is_not_measured(): void
    {
        $population = $this->decks->population('demonstration-ace-rouge.txt');
        $graph = $this->graphs->of($population, OnePieceCompiledDeck::notMeasured('artefacts absents'));

        self::assertFalse($graph->isMeasured());
        self::assertSame('not_measured', $graph->payload()['status']);
        self::assertSame([], $graph->keys);
    }

    private function graph(OnePiecePopulation $population): OnePieceDeckGraph
    {
        return $this->graphs->of($population, $this->knowledge->of($population));
    }

    private function key(string $file, string $id): OnePieceGraphKey
    {
        foreach ($this->graph($this->decks->population($file))->keys as $key) {
            if ($id === $key->id()) {
                return $key;
            }
        }
        self::fail($file . ': no key ' . $id);
    }

    private function formOf(OnePieceDeckGraph $graph, string $number, string $node): ?string
    {
        foreach ($graph->keys as $key) {
            foreach ($key->demanders as $edge) {
                if ($number === $edge->node && \in_array($node, array_column($edge->sites, 'node'), true)) {
                    return $key->form;
                }
            }
        }

        return null;
    }

    /**
     * @param list<string> $lines
     *
     * @return list<string>
     */
    private static function set(array $lines): array
    {
        $lines = array_values(array_unique($lines));
        sort($lines);

        return $lines;
    }
}
