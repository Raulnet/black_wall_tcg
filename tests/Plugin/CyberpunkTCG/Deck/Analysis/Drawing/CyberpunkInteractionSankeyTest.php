<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

use App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing\CyberpunkInteractionSankey;
use PHPUnit\Framework\TestCase;

/**
 * The nodes and the links of the Sankey — cyberpunk E7/2.2 — prepared from a served graph written by hand: three
 * imposed columns, a card that provides and demands split in two nodes, a rule on the left, a printed provision said
 * as such, a key nothing provides and a key against the opponent in the middle with their sign and their word, every
 * link of the same value.
 */
final class CyberpunkInteractionSankeyTest extends TestCase
{
    public function test_three_columns_in_the_served_order_a_card_that_provides_and_demands_is_two_nodes(): void
    {
        $sankey = (new CyberpunkInteractionSankey())->sankey($this->served());

        self::assertSame([
            'provides:card:zeta', 'provides:card:peace', 'provides:card:voodoo', 'rule:8.6.5',
            'key:gig:different', 'key:type:program_played', 'key:keyword:go_solo', 'key:rival:tag:AI',
            'demands:card:hanako', 'demands:card:zeta', 'demands:card:alt', 'demands:card:take',
        ], array_column($sankey['nodes'], 'id'));
        self::assertSame([0, 0, 0, 0, 1, 1, 1, 1, 2, 2, 2, 2], array_column($sankey['nodes'], 'column'));
        $nodes = array_column($sankey['nodes'], null, 'id');
        self::assertSame('Zetatech Faceplate ×2', $nodes['provides:card:zeta']['label']);
        self::assertSame('Zetatech Faceplate ×2', $nodes['demands:card:zeta']['label']);
        self::assertSame('card:zeta', $nodes['demands:card:zeta']['card']);
        self::assertSame('/cards/10/preview', $nodes['provides:card:zeta']['preview']);
        self::assertTrue($nodes['demands:card:hanako']['legend']);
        self::assertSame('card', $nodes['demands:card:hanako']['kind']);
        self::assertSame(
            ['kind' => 'rule', 'label' => 'rule 8.6.5', 'title' => 'Gig', 'path' => '/rules/8.6.5?game=4'],
            array_intersect_key($nodes['rule:8.6.5'], array_flip(['kind', 'label', 'title', 'path'])),
        );
        self::assertArrayNotHasKey('demands:card:peace', $nodes, 'a card that only provides is one node');
    }

    public function test_each_link_has_the_same_value_and_says_how_it_was_read(): void
    {
        $links = (new CyberpunkInteractionSankey())->sankey($this->served())['links'];

        self::assertSame([
            ['source' => 'provides:card:zeta', 'target' => 'key:gig:different', 'value' => 1, 'kind' => 'text'],
            ['source' => 'provides:card:peace', 'target' => 'key:gig:different', 'value' => 1, 'kind' => 'text'],
            ['source' => 'rule:8.6.5', 'target' => 'key:gig:different', 'value' => 1, 'kind' => 'rule'],
            ['source' => 'key:gig:different', 'target' => 'demands:card:zeta', 'value' => 1, 'kind' => 'text'],
            ['source' => 'key:gig:different', 'target' => 'demands:card:hanako', 'value' => 1, 'kind' => 'text'],
            ['source' => 'provides:card:voodoo', 'target' => 'key:type:program_played', 'value' => 1,
                'kind' => 'printed'],
            ['source' => 'key:type:program_played', 'target' => 'demands:card:alt', 'value' => 1, 'kind' => 'text'],
            ['source' => 'key:keyword:go_solo', 'target' => 'demands:card:alt', 'value' => 1, 'kind' => 'text'],
            ['source' => 'key:rival:tag:AI', 'target' => 'demands:card:take', 'value' => 1, 'kind' => 'text'],
        ], $links);
    }

    public function test_a_key_nothing_provides_and_a_key_against_the_opponent_keep_the_middle_with_a_mark(): void
    {
        $nodes = array_column((new CyberpunkInteractionSankey())->sankey($this->served())['nodes'], null, 'id');

        $unfed = $nodes['key:keyword:go_solo'];
        self::assertSame(
            [1, 'Go Solo', 'unfed', '∅', 'nothing in the deck provides it'],
            [$unfed['column'], $unfed['label'], $unfed['flag'], $unfed['sign'], $unfed['word']],
        );
        $rival = $nodes['key:rival:tag:AI'];
        self::assertSame(
            [1, 'rival', null, 'against the opponent'],
            [$rival['column'], $rival['flag'], $rival['sign'], $rival['word']],
        );
        $fed = $nodes['key:gig:different'];
        self::assertSame([null, null, null], [$fed['flag'], $fed['sign'], $fed['word']]);
    }

    public function test_the_label_says_what_it_shows_and_the_sentence_points_to_the_table_and_the_matrix(): void
    {
        $sankey = (new CyberpunkInteractionSankey())->sankey($this->served());

        self::assertSame(
            "Sankey of the deck's interactions: on the left, 3 cards and 1 rule that provide; in the middle, 4 keys; "
            . 'on the right, 4 cards that demand; 9 links of the same width.',
            $sankey['label'],
        );
        self::assertStringContainsString('table of what the deck demands and provides', $sankey['see']);
        self::assertStringContainsString('matrix of cards and keys', $sankey['see']);
    }

    public function test_an_empty_graph_has_no_node_and_no_link(): void
    {
        $sankey = (new CyberpunkInteractionSankey())->sankey(['keys' => [], 'cards' => [], 'edges' => []]);

        self::assertSame([], $sankey['nodes']);
        self::assertSame([], $sankey['links']);
        self::assertStringContainsString('0 keys', $sankey['label']);
    }

    /** @return array<string, mixed> */
    private function served(): array
    {
        $key = $this->key(...);
        $card = $this->card(...);
        $edge = $this->edge(...);

        return [
            'keys' => [
                $key('gig:different', 'Different Gig values'),
                $key('type:program_played', 'Program played'),
                $key('keyword:go_solo', 'Go Solo', unfed: true),
                $key('rival:tag:AI', "Rival's AI", rival: true),
            ],
            'cards' => [
                $card('hanako', 'Hanako', 1, 'legends'),
                $card('zeta', 'Zetatech Faceplate', 2),
                $card('alt', 'Alt', 1),
                $card('peace', 'Peace Offering', 3),
                $card('voodoo', 'Voodoo Boy', 3),
                $card('take', 'Take Control', 2),
            ],
            'rules' => [['id' => 'rule:8.6.5', 'kind' => 'rule', 'rule' => '8.6.5', 'label' => 'Gig',
                'path' => '/rules/8.6.5?game=4']],
            'edges' => [
                $edge('card:zeta', 'key:gig:different', 'provides', ['text', 'characteristic']),
                $edge('card:peace', 'key:gig:different', 'provides', ['text']),
                $edge('rule:8.6.5', 'key:gig:different', 'provides', ['rule']),
                $edge('key:gig:different', 'card:zeta', 'demands'),
                $edge('key:gig:different', 'card:hanako', 'demands'),
                $edge('card:voodoo', 'key:type:program_played', 'provides', ['characteristic']),
                $edge('key:type:program_played', 'card:alt', 'demands'),
                $edge('key:keyword:go_solo', 'card:alt', 'demands'),
                $edge('key:rival:tag:AI', 'card:take', 'demands'),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function key(string $key, string $label, bool $unfed = false, bool $rival = false): array
    {
        return ['id' => 'key:' . $key, 'kind' => 'key', 'key' => $key, 'label' => $label, 'rival' => $rival,
            'unfed' => $unfed];
    }

    /** @return array<string, mixed> */
    private function card(string $id, string $name, int $copies, string $section = 'main'): array
    {
        return ['id' => 'card:' . $id, 'kind' => 'card', 'name' => $name, 'copies' => $copies,
            'section' => $section, 'printing_id' => 10, 'path' => '/cards/10', 'preview' => '/cards/10/preview'];
    }

    /**
     * @param list<string> $origins
     *
     * @return array<string, mixed>
     */
    private function edge(string $from, string $to, string $role, array $origins = []): array
    {
        return ['from' => $from, 'to' => $to, 'role' => $role, 'origins' => $origins,
            'sides' => 'demands' === $role ? ['own'] : [], 'forms' => []];
    }
}
