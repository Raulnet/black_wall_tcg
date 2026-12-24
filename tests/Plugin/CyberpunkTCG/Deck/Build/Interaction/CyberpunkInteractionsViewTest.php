<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Build\Interaction;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Build\Interaction\CyberpunkInteractionsView;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkDeckInteractions;
use App\Tests\Plugin\CyberpunkTCG\Deck\Interaction\CorpusOf;
use PHPUnit\Framework\TestCase;

/**
 * **`CyberpunkInteractionsView`** (cyberpunk E5/3.2): the graph of 2.10, served. The tracked lists are read from the
 * corpus without a database; no printing is handed, so `image` and `path` are null and the rest is asserted.
 *
 * It asserts STRUCTURES and stable cards, never the list of `unread` cards nor the counts that the compiler's
 * references (E2/2.8) will move.
 */
final class CyberpunkInteractionsViewTest extends TestCase
{
    private CorpusOf $corpus;

    protected function setUp(): void
    {
        $this->corpus = new CorpusOf();
    }

    /** Nothing is folded: every key, card, rule and edge of the graph is served, its counts beside them. */
    public function testItServesTheWholeGraphAndItsCounts(): void
    {
        foreach ($this->corpus->populations()->lists() as $slug => $path) {
            $population = $this->corpus->populations()->deck($path);
            $graph = CyberpunkDeckInteractions::fromProjectDir(CorpusOf::ROOT)->of($population);
            $view = $this->view($population);

            self::assertSame($graph->counts(), $view['counts'], $slug);
            self::assertSame($graph->toArray()['keys'], $view['keys'], $slug);
            self::assertSame($graph->toArray()['edges'], $view['edges'], $slug);
            self::assertSame(
                \count($view['keys']) + \count($view['cards']) + \count($view['rules']),
                $view['counts']['nodes'],
                $slug,
            );
            foreach ($view['keys'] as $key) {
                self::assertStringNotContainsString('{value}', $key['label'], $slug.' '.$key['key']);
            }
        }
    }

    /** A card node: its characteristics, and its demands and provisions summed up from the edges, key by key. */
    public function testACardNodeSumsUpItsEdges(): void
    {
        $view = $this->view($this->population('gig_control_ggy'));
        $edges = $view['edges'];
        foreach ($view['cards'] as $card) {
            self::assertContains($card['section'], ['legends', 'main']);
            self::assertArrayHasKey('color', $card);
            self::assertNull($card['image']);
            self::assertNull($card['path']);
            self::assertNull($card['preview']);
            $demands = array_values(array_filter($edges, static fn (array $e): bool => $e['to'] === $card['id']));
            $provides = array_values(array_filter($edges, static fn (array $e): bool => $e['from'] === $card['id']));
            self::assertSame(
                array_map(static fn (array $e): array => ['key' => substr($e['from'], 4), 'sides' => $e['sides']], $demands),
                $card['demands'],
            );
            self::assertSame(
                array_map(static fn (array $e): array => ['key' => substr($e['to'], 4), 'origins' => $e['origins']], $provides),
                $card['provides'],
            );
        }

        $negotiators = $this->card($view, 'Augmented Negotiators');
        self::assertSame('main', $negotiators['section']);
        self::assertSame(3, $negotiators['copies']);
        self::assertContains(['key' => 'keyword:blocker', 'sides' => ['self']], $negotiators['demands']);
        self::assertContains(['key' => 'keyword:blocker', 'origins' => ['text']], $negotiators['provides']);
    }

    /** A rule node links to its entry in `/rules`, the game named, as the checklist does. */
    public function testARuleNodeLinksToTheRulebook(): void
    {
        $view = $this->view($this->population('gig_control_ggy'), 7);

        $rules = array_column($view['rules'], null, 'rule');
        self::assertSame('/rules/11.28.2?game=7', $rules['11.28.2']['path']);
        self::assertSame('rule:11.14', $rules['11.14']['id']);
        self::assertNotSame('', $rules['8.6.5']['label']);
    }

    /** The lists outside the drawing name their card; the discard read by the card that discards is one (ADR 0600). */
    public function testTheListsOutsideTheDrawingNameTheirCard(): void
    {
        $view = $this->view($this->population('relic_smasher_yyy'));

        self::assertContains(
            ['card' => $this->corpus->card('caliber-totentanz-s-top-dog')->cardId, 'name' => 'Caliber: Totentanz\'s Top Dog',
                'key' => 'event:discard'],
            array_map(
                static fn (array $row): array => array_intersect_key($row, ['card' => 0, 'name' => 0, 'key' => 0]),
                $view['self_contained'],
            ),
        );
        foreach ($view['unread'] as $row) {
            self::assertSame(['card', 'name', 'reason', 'key', 'printed', 'need'], array_keys($row));
        }
    }

    public function testTwoViewsOfOneDeckAreEqualToTheByte(): void
    {
        $population = $this->population('ola_rrg');

        self::assertSame(json_encode($this->view($population)), json_encode($this->view($population)));
    }

    /** @return array<string, mixed> */
    private function view(CyberpunkDeckPopulation $population, int $game = 1): array
    {
        $graph = CyberpunkDeckInteractions::fromProjectDir(CorpusOf::ROOT)->of($population);

        return (new CyberpunkInteractionsView(new PathsOnly()))->view($graph, $population, [], $game);
    }

    private function population(string $slug): CyberpunkDeckPopulation
    {
        return $this->corpus->populations()->deck($this->corpus->populations()->lists()[$slug]);
    }

    /**
     * @param array<string, mixed> $view
     *
     * @return array<string, mixed>
     */
    private function card(array $view, string $name): array
    {
        foreach ($view['cards'] as $card) {
            if ($card['name'] === $name) {
                return $card;
            }
        }
        self::fail('No card '.$name);
    }
}
