<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

use App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing\CyberpunkSupplyDemandTable;
use PHPUnit\Framework\TestCase;

/**
 * The table of supply and demand of the family « Interactions » — cyberpunk E6/3.3 — prepared from a served graph
 * written by hand: one row per key in the served order, the served counts and nothing recounted, a rule and a printed
 * characteristic said as such, a key without a provider marked and named.
 */
final class CyberpunkSupplyDemandTableTest extends TestCase
{
    public function test_one_row_per_served_key_in_order_with_the_served_counts(): void
    {
        $table = (new CyberpunkSupplyDemandTable())->table($this->served());

        self::assertSame('interactions · 5 keys', $table['key']);
        self::assertSame(
            ['gig:min_max', 'type:program_played', 'call:legend', 'keyword:go_solo', 'rival:tag:AI'],
            array_column($table['rows'], 'key'),
        );
        $gig = $table['rows'][0];
        self::assertNull($gig['flag']);
        self::assertSame(7, $gig['provides']['copies'], 'the served count, not the sum of the cards');
        self::assertSame(50.0, $gig['provides']['width']);
        self::assertSame(['Peace Offering ×3'], array_column($gig['provides']['cards'], 'text'));
        self::assertSame(['8.6.5'], array_column($gig['provides']['rules'], 'rule'));
        self::assertSame('/rules/8.6.5?game=4', $gig['provides']['rules'][0]['path']);
        self::assertSame('Peace Offering ×3 · rule 8.6.5', $gig['provides']['title']);
        self::assertSame(2, $gig['demands']['copies']);
        self::assertSame(['Hanako ×1', 'Alt ×1'], array_column($gig['demands']['cards'], 'text'));
        self::assertTrue($gig['demands']['cards'][0]['legend']);
    }

    public function test_a_rule_and_a_printed_characteristic_are_said_as_such(): void
    {
        $rows = (new CyberpunkSupplyDemandTable())->table($this->served())['rows'];

        $program = $rows[1]['provides'];
        self::assertSame([], $program['cards']);
        self::assertSame(['Voodoo Boy ×3'], array_column($program['printed'], 'text'));
        self::assertSame('printed: Voodoo Boy ×3', $program['title']);
        $call = $rows[2]['provides'];
        self::assertNull($call['copies'], 'a rule is not copies');
        self::assertNull($call['width']);
        self::assertSame('rule 11.14', $call['title']);
    }

    public function test_a_key_without_a_provider_says_why_and_the_notes_name_what_the_table_leaves_out(): void
    {
        $table = (new CyberpunkSupplyDemandTable())->table($this->served());

        [, , , $unfed, $rival] = $table['rows'];
        self::assertSame('unfed', $unfed['flag']);
        self::assertNull($unfed['provides']);
        self::assertSame('∅ nothing in the deck provides it', $unfed['none']);
        self::assertSame('rival', $rival['flag']);
        self::assertSame("against the opponent — not the deck's to provide", $rival['none']);
        self::assertSame([
            '1 key fed by no card of the list and by no rule: Go Solo (demanded by Alt ×1).',
            'Read on the card that feeds it, fed by no rule, outside the table: Caliber — « discard a card ».',
            'Not read by the index, outside the table: Alt — « if you control 2 Gigs ».',
        ], $table['notes']);
    }

    public function test_an_empty_graph_draws_no_row(): void
    {
        $table = (new CyberpunkSupplyDemandTable())->table(['keys' => [], 'cards' => [], 'edges' => []]);

        self::assertSame('interactions · 0 keys', $table['key']);
        self::assertSame([], $table['rows']);
        self::assertSame([], $table['notes']);
    }

    /** @return array<string, mixed> */
    private function served(): array
    {
        $key = $this->key(...);
        $card = $this->card(...);
        $edge = $this->edge(...);

        return [
            'keys' => [
                $key('gig:min_max', 'Min or max Gig', 7, 2),
                $key('type:program_played', 'Program played', 3, 1),
                $key('call:legend', 'Legend called', 0, 1),
                $key('keyword:go_solo', 'Go Solo', 0, 1, unfed: true),
                $key('rival:tag:AI', "Rival's AI", 0, 2, rival: true),
            ],
            'cards' => [
                $card('hanako', 'Hanako', 1, 'legends'),
                $card('alt', 'Alt', 1),
                $card('peace', 'Peace Offering', 3),
                $card('voodoo', 'Voodoo Boy', 3),
                $card('take', 'Take Control', 2),
            ],
            'rules' => [
                ['id' => 'rule:8.6.5', 'rule' => '8.6.5', 'label' => 'Gig', 'path' => '/rules/8.6.5?game=4'],
                ['id' => 'rule:11.14', 'rule' => '11.14', 'label' => 'Call', 'path' => '/rules/11.14?game=4'],
            ],
            'edges' => [
                $edge('card:peace', 'key:gig:min_max', 'provides', ['text']),
                $edge('rule:8.6.5', 'key:gig:min_max', 'provides', ['rule']),
                $edge('key:gig:min_max', 'card:hanako', 'demands'),
                $edge('key:gig:min_max', 'card:alt', 'demands'),
                $edge('card:voodoo', 'key:type:program_played', 'provides', ['characteristic']),
                $edge('key:type:program_played', 'card:alt', 'demands'),
                $edge('rule:11.14', 'key:call:legend', 'provides', ['rule']),
                $edge('key:call:legend', 'card:hanako', 'demands'),
                $edge('key:keyword:go_solo', 'card:alt', 'demands'),
                $edge('key:rival:tag:AI', 'card:take', 'demands'),
            ],
            'self_contained' => [['card' => 'caliber', 'name' => 'Caliber', 'key' => 'event:discard',
                'printed' => 'discard a card']],
            'unread' => [['card' => 'alt', 'name' => 'Alt', 'reason' => 'unparsed', 'key' => 'gig:threshold',
                'printed' => 'if you control 2 Gigs', 'need' => 'x']],
        ];
    }

    /** @return array<string, mixed> */
    private function key(
        string $key,
        string $label,
        int $provides,
        int $demands,
        bool $unfed = false,
        bool $rival = false,
    ): array {
        return ['id' => 'key:' . $key, 'key' => $key, 'label' => $label, 'rival' => $rival, 'unfed' => $unfed,
            'providers' => ['cards' => 0, 'copies' => $provides], 'demanders' => ['cards' => 1, 'copies' => $demands]];
    }

    /** @return array<string, mixed> */
    private function card(string $id, string $name, int $copies, string $section = 'main'): array
    {
        return ['id' => 'card:' . $id, 'name' => $name, 'copies' => $copies, 'section' => $section,
            'printing_id' => 10, 'path' => '/cards/10'];
    }

    /**
     * @param list<string> $origins
     *
     * @return array<string, mixed>
     */
    private function edge(string $from, string $to, string $role, array $origins = []): array
    {
        return ['from' => $from, 'to' => $to, 'role' => $role, 'origins' => $origins, 'sides' => [], 'forms' => []];
    }
}
