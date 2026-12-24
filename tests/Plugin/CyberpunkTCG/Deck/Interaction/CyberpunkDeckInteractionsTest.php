<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Interaction;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationCard;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkDeckInteractions;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Graph\CyberpunkGraphEdge;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Graph\CyberpunkGraphKeyNode;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Graph\CyberpunkInteractionGraph;
use PHPUnit\Framework\TestCase;

/**
 * **`CyberpunkDeckInteractions`** (cyberpunk E5/2.10): a deck's population → its graph, provider → key → demander.
 * gig_control_ggy and relic_smasher_yyy are the two decks the survey 0.2 drew (`#exemple`, `#mesures-graphes`); their
 * counts here are the reading the decisions fix (text, characteristics, rules, rival, ADR 0597 to 0601), and the task
 * explains each gap to the survey.
 */
final class CyberpunkDeckInteractionsTest extends TestCase
{
    private CorpusOf $corpus;

    protected function setUp(): void
    {
        $this->corpus = new CorpusOf();
    }

    public function testGigControl(): void
    {
        $graph = $this->graph('gig_control_ggy');

        self::assertSame(
            ['nodes' => 29, 'keys' => 10, 'fed_keys' => 6, 'unfed_keys' => 0, 'rival_keys' => 4, 'cards' => 16,
                'rules' => 3, 'edges' => 53, 'provides' => 38, 'demands' => 15],
            $graph->counts(),
        );
        self::assertSame(
            ['keyword:blocker', 'gig:die_event', 'gig:different_values', 'gig:street_cred', 'gig:value_pair',
                'call:legend', 'rival:keyword:go_solo', 'rival:tag:AI', 'rival:tag:DRONE', 'rival:tag:VEHICLE'],
            $this->keys($graph),
        );
        self::assertSame(['8.6.5', '11.14', '11.28.2'], array_map(static fn ($r) => $r->rule, $graph->rules));
        $valuePair = $this->key($graph, 'gig:value_pair');
        self::assertSame([7, 15, 3, 6], [
            $valuePair->providerCards, $valuePair->providerCopies, $valuePair->demanderCards, $valuePair->demanderCopies,
        ]);
        $call = $this->key($graph, 'call:legend');
        self::assertSame([0, ['11.14']], [$call->providerCards, $call->rules], 'only the rule calls a Legend');
        // cyberpunk E2/2.8: « that Unit » of Take Control has its antecedent, the rival Unit that steals (ADR 0603).
        self::assertSame([], $this->unreadCards($graph));
        self::assertSame([1, 2], [$this->key($graph, 'rival:tag:AI')->demanderCards, $this->key($graph, 'rival:tag:AI')->demanderCopies]);
    }

    public function testRelicSmasher(): void
    {
        $graph = $this->graph('relic_smasher_yyy');

        // cyberpunk E2/2.8: Rogue Amendiares: Preem Solo reads the value of the Gig it steals, a rival's (ADR 0603).
        self::assertSame(['nodes' => 33, 'keys' => 10, 'rules' => 6, 'edges' => 48], array_intersect_key(
            $graph->counts(),
            ['nodes' => 0, 'keys' => 0, 'rules' => 0, 'edges' => 0],
        ));
        self::assertSame(
            ['4.14', '8.6.5', '9.20.1.2', '11.4.2.3', '11.14', '11.28.2'],
            array_map(static fn ($r) => $r->rule, $graph->rules),
        );
        $trash = $this->key($graph, 'zone:trash');
        self::assertSame([4, 9, 1, 2, ['4.14', '11.4.2.3']], [
            $trash->providerCards, $trash->providerCopies, $trash->demanderCards, $trash->demanderCopies, $trash->rules,
        ]);
        self::assertSame(['rival:gig:value'], array_values(array_map(
            static fn (CyberpunkGraphKeyNode $key): string => $key->key,
            array_filter($graph->keys, static fn (CyberpunkGraphKeyNode $key): bool => $key->rival),
        )));
        self::assertContains(
            ['card' => $this->corpus->card('caliber-totentanz-s-top-dog')->cardId, 'key' => 'event:discard'],
            array_map(static fn (array $row): array => ['card' => $row['card'], 'key' => $row['key']], $graph->selfContained),
            'ADR 0600: the discard read by the card that discards has no edge',
        );
    }

    /** Never card → card; each key node counts exactly the cards and copies its edges reach. */
    public function testEdgesGoThroughAKeyAndTheKeyCountsItsEnds(): void
    {
        foreach ($this->corpus->populations()->lists() as $slug => $path) {
            $graph = (CyberpunkDeckInteractions::fromProjectDir(CorpusOf::ROOT))->of($this->corpus->populations()->deck($path));
            $copies = [];
            foreach ($graph->cards as $card) {
                $copies[$card->id()] = $card->copies;
            }
            foreach ($graph->edges as $edge) {
                $keyEnd = CyberpunkGraphEdge::PROVIDES === $edge->role ? $edge->to : $edge->from;
                self::assertStringStartsWith('key:', $keyEnd, $slug);
            }
            foreach ($graph->keys as $key) {
                $in = array_filter($graph->edges, static fn ($e): bool => $e->to === $key->id() && isset($copies[$e->from]));
                $out = array_filter($graph->edges, static fn ($e): bool => $e->from === $key->id());
                self::assertSame($key->providerCards, \count($in), $slug.' '.$key->key);
                self::assertSame($key->providerCopies, array_sum(array_map(static fn ($e) => $copies[$e->from], $in)));
                self::assertSame($key->demanderCopies, array_sum(array_map(static fn ($e) => $copies[$e->to], $out)));
                self::assertTrue(!$key->rival || 0 === $key->providerCards, 'ADR 0601: '.$key->key);
            }
        }
    }

    public function testTwoBuildsOfOneDeckAreEqualWhateverTheOrderOfItsCards(): void
    {
        $population = $this->population('ola_rrg');
        $reversed = new CyberpunkDeckPopulation(array_reverse($population->legends), array_reverse($population->main));
        $interactions = CyberpunkDeckInteractions::fromProjectDir(CorpusOf::ROOT);

        self::assertEquals($interactions->of($population)->toArray(), $interactions->of($population)->toArray());
        self::assertSame(
            json_encode($interactions->of($population)->toArray()),
            json_encode($interactions->of($reversed)->toArray()),
        );
    }

    /** A printed characteristic feeds a demand only from a card of a type it names: a BRAINDANCE Unit is not a Program. */
    public function testACharacteristicFeedsOnlyTheTypesTheDemandNames(): void
    {
        $judy = $this->corpus->card('judy-a-lvarez-braindance-maestro');
        $program = $this->tagged('braindance-program', 'Program');
        $unit = $this->tagged('braindance-unit', 'Unit');
        $graph = CyberpunkDeckInteractions::fromProjectDir(CorpusOf::ROOT)
            ->of(new CyberpunkDeckPopulation([$judy], [$program, $unit]));

        $key = $this->key($graph, 'tag:BRAINDANCE');
        self::assertSame([1, 3], [$key->providerCards, $key->providerCopies]);
        self::assertSame(['braindance-program'], array_values(array_map(
            static fn ($e): string => substr($e->from, 5),
            array_filter($graph->edges, static fn ($e): bool => $e->to === $key->id()),
        )));
    }

    /** hanako_control_bbg's demands that nothing in the list feeds are keys of their own, with no incoming edge. */
    public function testADemandWithoutAProviderIsAKeyWithoutAnIncomingEdge(): void
    {
        $graph = $this->graph('hanako_control_bbg');
        $unfed = array_values(array_filter($graph->keys, static fn (CyberpunkGraphKeyNode $key): bool => $key->unfed()));

        self::assertSame(['keyword:go_solo', 'type:gear_played'], array_map(static fn ($key) => $key->key, $unfed));
        foreach ($unfed as $key) {
            self::assertSame([], array_filter($graph->edges, static fn ($e): bool => $e->to === $key->id()));
        }
    }

    private function graph(string $slug): CyberpunkInteractionGraph
    {
        return CyberpunkDeckInteractions::fromProjectDir(CorpusOf::ROOT)->of($this->population($slug));
    }

    private function population(string $slug): CyberpunkDeckPopulation
    {
        return $this->corpus->populations()->deck($this->corpus->populations()->lists()[$slug]);
    }

    private function key(CyberpunkInteractionGraph $graph, string $key): CyberpunkGraphKeyNode
    {
        foreach ($graph->keys as $node) {
            if ($node->key === $key) {
                return $node;
            }
        }
        self::fail('No key '.$key);
    }

    /** @return list<string> */
    private function keys(CyberpunkInteractionGraph $graph): array
    {
        return array_map(static fn (CyberpunkGraphKeyNode $key): string => $key->key, $graph->keys);
    }

    /** @return list<string> */
    private function unreadCards(CyberpunkInteractionGraph $graph): array
    {
        $names = array_column(array_map(static fn ($card) => (array) $card, $graph->cards), 'name', 'cardId');
        $all = array_column(array_map(static fn ($card) => (array) $card, $this->corpus->populations()->cards()), 'name', 'cardId');

        return array_values(array_unique(array_map(
            static fn (array $row): string => $names[$row['card']] ?? $all[$row['card']],
            $graph->unread,
        )));
    }

    private function tagged(string $id, string $type): CyberpunkPopulationCard
    {
        return new CyberpunkPopulationCard($id, $id, 3, $type, null, 1, null, null, true, ['status' => 'empty', 'lines' => []], ['Braindance']);
    }
}
