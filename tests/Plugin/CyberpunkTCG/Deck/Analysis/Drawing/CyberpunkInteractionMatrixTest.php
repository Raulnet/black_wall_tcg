<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

use App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing\CyberpunkInteractionMatrix;
use PHPUnit\Framework\TestCase;

/**
 * The matrix cards × keys — cyberpunk E7/2.1 (ADR 0649, ADR 0650, ADR 0652) — prepared from a served graph written
 * by hand: the served cards then the rules as rows, the served keys as columns with their marks, each sort of cell
 * (provides by text, provides printed, demands with its sides, both, by a rule, empty), nothing counted.
 */
final class CyberpunkInteractionMatrixTest extends TestCase
{
    public function test_rows_are_the_served_cards_then_the_rules_and_columns_the_served_keys(): void
    {
        $matrix = (new CyberpunkInteractionMatrix())->matrix($this->served());

        self::assertSame(
            ['card:hanako', 'card:alt', 'card:peace', 'card:voodoo', 'card:take', 'rule:8.6.5'],
            array_column($matrix['rows'], 'id'),
        );
        self::assertSame(['Hanako ×1', 'Alt ×1', 'Peace Offering ×3', 'Voodoo Boy ×3', 'Take Control ×2',
            'rule 8.6.5'], array_column($matrix['rows'], 'text'));
        $hanako = $matrix['rows'][0];
        self::assertSame('card', $hanako['kind']);
        self::assertTrue($hanako['legend']);
        self::assertSame(1, $hanako['copies']);
        self::assertSame('/cards/10/preview', $hanako['preview']);
        $rule = $matrix['rows'][5];
        self::assertSame('rule', $rule['kind']);
        self::assertNull($rule['copies'], 'a rule is not copies');
        self::assertSame('/rules/8.6.5?game=4', $rule['path']);
        self::assertSame(
            ['gig:min_max', 'type:program_played', 'keyword:go_solo', 'rival:tag:AI'],
            array_column($matrix['columns'], 'key'),
        );
        self::assertSame([null, null, 'unfed', 'rival'], array_column($matrix['columns'], 'flag'));
        self::assertSame([null, null, '∅', 'vs'], array_column($matrix['columns'], 'mark'));
        self::assertArrayNotHasKey('providers', $matrix['columns'][0], 'a column repeats no count of the table');
        foreach ($matrix['rows'] as $row) {
            self::assertCount(4, $row['cells']);
        }
    }

    public function test_each_sort_of_cell_says_its_sense_and_its_served_detail(): void
    {
        $rows = (new CyberpunkInteractionMatrix())->matrix($this->served())['rows'];

        $text = $rows[2]['cells'][0];
        self::assertSame(['provides', '+', 'provides', false], [$text['sense'], $text['sign'], $text['word'],
            $text['printed']]);
        self::assertSame('provides: set, adjust', $text['detail']);
        self::assertSame('Peace Offering ×3 · Min or max Gig: provides: set, adjust', $text['label']);

        $printed = $rows[3]['cells'][1];
        self::assertSame('provides', $printed['sense']);
        self::assertTrue($printed['printed']);
        self::assertSame('provides, printed: type', $printed['detail']);

        $demand = $rows[0]['cells'][0];
        self::assertSame(['demands', '−'], [$demand['sense'], $demand['sign']]);
        self::assertSame(['own', 'self'], $demand['sides']);
        self::assertSame('demands for its side, for itself', $demand['detail']);

        $both = $rows[1]['cells'][0];
        self::assertSame(['both', '±', 'both'], [$both['sense'], $both['sign'], $both['word']]);
        self::assertSame('provides: swap · demands for its side', $both['detail']);

        $rule = $rows[5]['cells'][0];
        self::assertSame('provides', $rule['sense']);
        self::assertFalse($rule['printed']);
        self::assertSame('rule 8.6.5 · Min or max Gig: provides by rule', $rule['label']);

        self::assertSame('demands on the opponent', $rows[4]['cells'][3]['detail']);
        self::assertSame('demands', $rows[1]['cells'][2]['sense'], 'a key nothing feeds is demanded only');
        self::assertNull($rows[2]['cells'][1]);
        self::assertSame([null, null, null], array_slice($rows[5]['cells'], 1));
    }

    public function test_a_provision_by_text_and_by_a_printed_characteristic_is_not_marked_printed(): void
    {
        $served = $this->served();
        $served['edges'][] = $this->edge(
            'card:take',
            'key:type:program_played',
            'provides',
            ['characteristic', 'text'],
            [],
            ['type', 'set'],
        );

        $cell = (new CyberpunkInteractionMatrix())->matrix($served)['rows'][4]['cells'][1];

        self::assertFalse($cell['printed']);
        self::assertSame(['characteristic', 'text'], $cell['origins']);
    }

    public function test_an_empty_graph_has_no_row_and_no_column(): void
    {
        $empty = ['keys' => [], 'cards' => [], 'rules' => [], 'edges' => []];
        $matrix = (new CyberpunkInteractionMatrix())->matrix($empty);

        self::assertSame([], $matrix['rows']);
        self::assertSame([], $matrix['columns']);
    }

    /** @return array<string, mixed> */
    private function served(): array
    {
        $key = $this->key(...);
        $card = $this->card(...);
        $edge = $this->edge(...);

        return [
            'keys' => [
                $key('gig:min_max', 'Min or max Gig'),
                $key('type:program_played', 'Program played'),
                $key('keyword:go_solo', 'Go Solo', unfed: true),
                $key('rival:tag:AI', "Rival's AI", rival: true),
            ],
            'cards' => [
                $card('hanako', 'Hanako', 1, 'legends'),
                $card('alt', 'Alt', 1),
                $card('peace', 'Peace Offering', 3),
                $card('voodoo', 'Voodoo Boy', 3),
                $card('take', 'Take Control', 2),
            ],
            'rules' => [
                ['id' => 'rule:8.6.5', 'kind' => 'rule', 'rule' => '8.6.5', 'label' => 'Gig',
                    'path' => '/rules/8.6.5?game=4'],
            ],
            'edges' => [
                $edge('card:alt', 'key:gig:min_max', 'provides', ['text'], [], ['swap']),
                $edge('card:peace', 'key:gig:min_max', 'provides', ['text'], [], ['set', 'adjust']),
                $edge('card:voodoo', 'key:type:program_played', 'provides', ['characteristic'], [], ['type']),
                $edge('key:gig:min_max', 'card:alt', 'demands', [], ['own']),
                $edge('key:gig:min_max', 'card:hanako', 'demands', [], ['own', 'self']),
                $edge('key:keyword:go_solo', 'card:alt', 'demands', [], ['own']),
                $edge('key:rival:tag:AI', 'card:take', 'demands', [], ['rival']),
                $edge('key:type:program_played', 'card:alt', 'demands', [], ['own']),
                $edge('rule:8.6.5', 'key:gig:min_max', 'provides', ['rule']),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function key(string $key, string $label, bool $unfed = false, bool $rival = false): array
    {
        return ['id' => 'key:' . $key, 'kind' => 'key', 'key' => $key, 'family' => 'f', 'label' => $label,
            'rival' => $rival, 'unfed' => $unfed, 'providers' => ['cards' => 1, 'copies' => 3],
            'demanders' => ['cards' => 1, 'copies' => 1], 'rules' => []];
    }

    /** @return array<string, mixed> */
    private function card(string $id, string $name, int $copies, string $section = 'main'): array
    {
        return ['id' => 'card:' . $id, 'kind' => 'card', 'card_id' => $id, 'name' => $name, 'section' => $section,
            'type' => 'unit', 'copies' => $copies, 'printing_id' => 10, 'path' => '/cards/10',
            'preview' => '/cards/10/preview'];
    }

    /**
     * @param list<string> $origins
     * @param list<string> $sides
     * @param list<string> $forms
     *
     * @return array<string, mixed>
     */
    private function edge(
        string $from,
        string $to,
        string $role,
        array $origins = [],
        array $sides = [],
        array $forms = [],
    ): array {
        return ['from' => $from, 'to' => $to, 'role' => $role, 'origins' => $origins, 'sides' => $sides,
            'forms' => $forms];
    }
}
