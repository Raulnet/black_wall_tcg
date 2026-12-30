<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Playbook\LibraryPlays;
use App\Tests\Plugin\CyberpunkTCG\Playbook\LibrarySyntheses as Syntheses;
use PHPUnit\Framework\TestCase;

/** What a play of the library is made of (cyberpunk E17/3.1, `document/playbook/README.md#derivee`). */
final class LibraryPlaysTest extends TestCase
{
    /**
     * The two trees written by hand in `plays-example.json`. They are trees of COMBOS, linked on paper, that a campaign no
     * longer counts and the library refuses: they are given here as chains without a link, which only the reading of
     * the starts, the drifts and the provenance sees.
     */
    public function test_the_two_trees_of_the_example_are_found_again_in_the_examples_of_the_synthesis(): void
    {
        $combos = Syntheses::document('engine/combos-example.json');
        $starts = Syntheses::document('engine/starts-example.json');
        $unlinked = static fn (array $rows): array => array_map(static fn (array $row): array => $row + ['links' => []], $rows);
        $seat = static fn (string $seat): array => ['chains' => [
            'suites' => $unlinked($combos[$seat]['graph']['suites']),
            'starts' => array_map(
                static fn (array $start): array => ['followed' => $unlinked($start['followed'])] + $start,
                $unlinked($starts[$seat]),
            ),
        ]];
        $plays = self::plays(['7b719fc7d0c8' => Syntheses::of($seat('deck'), $seat('opponent'), $combos['limit'])]);

        $example = Syntheses::document('playbook/plays-example.json')['plays'];
        $roots = array_unique(array_map(static fn (array $play): string => $play['cards'][0], $example));
        $trees = array_filter($plays, static fn (array $play): bool => \in_array($play['cards'][0], $roots, true));
        self::assertCount(21, $trees);
        self::assertEquals(
            // The only thing invented there: the play put aside, to show its form.
            array_map(static fn (array $play): array => ['lifecycle' => ['state' => 'discovered']] + $play, $example),
            array_map(static fn (array $play): array => array_diff_key($play, ['links' => 0]), array_values($trees)),
        );
    }

    public function test_the_same_cards_linked_otherwise_are_two_plays_and_drifts_of_each_other(): void
    {
        [$equipped, $played] = self::plays(['a' => Syntheses::of(['chains' => [
            'suites' => [
                Syntheses::chain('river zetatech', '1>0:equipped'),
                Syntheses::chain('river zetatech', '0>1:played'),
            ],
            'starts' => [['cards' => ['river'], 'links' => [], 'followed' => [
                ['card' => 'zetatech', 'links' => Syntheses::links('0>1:played 1>0:targeted')],
                ['card' => 'mantis', 'links' => Syntheses::links('1>0:equipped')],
            ]]],
        ]])]);

        self::assertSame(Syntheses::links('1>0:equipped'), $equipped['links']);
        self::assertSame(['mantis'], $equipped['drifts'], 'followed, though its chain is not written');
        self::assertSame(
            [Syntheses::links('0>1:played'), Syntheses::links('0>1:played 1>0:targeted')],
            $equipped['otherLinks'],
        );
        self::assertSame(
            [Syntheses::links('1>0:equipped'), Syntheses::links('0>1:played 1>0:targeted')],
            $played['otherLinks'],
        );
    }

    /** A drift is read after the start linked as the play is, not after the same cards linked otherwise. */
    public function test_a_start_is_its_cards_and_its_links(): void
    {
        $plays = self::plays(['a' => Syntheses::of(['chains' => ['suites' => [
            Syntheses::chain('a b', '1>0:equipped'),
            Syntheses::chain('a b', '0>1:played'),
            Syntheses::chain('a b c', '1>0:equipped 2>0:equipped'),
            Syntheses::chain('a b d', '0>1:played 2>0:equipped'),
        ]]])]);

        self::assertSame([[], [], [], []], array_column($plays, 'drifts'));
        self::assertSame(['a', 'b'], $plays[2]['start']);
    }

    public function test_a_play_enters_by_the_first_campaign_that_kept_it_and_is_weighed_by_all_that_wrote_it(): void
    {
        $chain = Syntheses::chain('a b', '1>0:equipped');
        $named = ['named' => true];
        $weak = Syntheses::chain('a b', '1>0:equipped', -3) + $named;
        $strong = Syntheses::chain('a c', '1>0:equipped', 9);
        $never = Syntheses::chain('a z', '1>0:equipped', 0, 0) + $named;
        $of = static fn (array ...$suites): array => Syntheses::of(['chains' => ['suites' => array_values($suites)]], limit: 1);

        $plays = self::plays(['1' => $of($weak, $strong), '2' => $of($chain), '3' => $of($never)]);

        self::assertSame([['a', 'b'], ['a', 'c']], array_column($plays, 'cards'), 'named and never kept: not a play');
        self::assertSame(['enteredBy' => '2', 'weighedBy' => ['1', '2']], $plays[0]['provenance']);
        self::assertSame(['c'], $plays[0]['drifts'], 'z was named, and never followed a');
    }

    /** The same games counted twice, the second time among the others: still the place of the first. */
    public function test_the_provenance_is_in_the_order_the_campaigns_were_first_given(): void
    {
        $of = static fn (string $cards): array
            => Syntheses::of(['chains' => ['suites' => [Syntheses::chain($cards, '1>0:equipped')]]]);
        $plays = new LibraryPlays();
        foreach ([['x', 'a c'], ['y', 'a b'], ['x', 'a b']] as [$campaign, $cards]) {
            $plays->add($campaign, $of($cards));
        }

        self::assertSame(['enteredBy' => 'x', 'weighedBy' => ['x', 'y']], $plays->all()[0]['provenance']);
    }

    public function test_a_counter_of_one_card_is_a_play_and_a_marked_chain_has_both_categories(): void
    {
        $line = static fn (string $card, string $form, string ...$targets): array => [
            'card' => $card, 'form' => $form,
            'reduced' => array_map(static fn (string $target): array => ['target' => $target, 'total' => 1], $targets),
        ];
        $marked = Syntheses::chain('river overwatch', '1>0:equipped') + ['counters' => [$line('', 'attack', 'power')]];
        $synthesis = Syntheses::of([
            'chains' => ['suites' => [$marked, Syntheses::chain('river zetatech', '1>0:equipped')]],
            'counters' => ['lines' => [
                $line('overwatch', 'defend', 'gigs'),
                $line('overwatch', 'attack', 'power', 'gigs'),
                $line('overwatch', 'attack', 'power'),
            ]],
        ]);
        [$alone, $both, $chain] = self::plays(['a' => $synthesis]);

        self::assertSame([['overwatch'], [], [], ['counter']], [
            $alone['cards'], $alone['start'], $alone['drifts'], $alone['categories'],
        ]);
        self::assertSame([
            ['form' => 'attack', 'targets' => ['power']],
            ['form' => 'attack', 'targets' => ['power', 'gigs']],
            ['form' => 'defend', 'targets' => ['gigs']],
        ], $alone['counters'], 'one play for the card, whatever it did');
        self::assertSame(['chain', 'counter'], $both['categories']);
        self::assertSame([['form' => 'attack', 'targets' => ['power']]], $both['counters']);
        self::assertSame(['chain'], $chain['categories']);
        self::assertArrayNotHasKey('counters', $chain);
    }

    public function test_a_campaign_that_did_not_count_the_counters_does_not_say_a_chain_is_none(): void
    {
        $synthesis = Syntheses::of(['chains' => ['suites' => [Syntheses::chain('a b', '1>0:equipped')]]]);

        self::assertArrayNotHasKey('categories', self::plays(['a' => $synthesis])[0]);
    }

    /**
     * @param array<array-key, array<string, mixed>> $syntheses by the `id` of their campaign
     *
     * @return list<array<string, mixed>>
     */
    private static function plays(array $syntheses): array
    {
        $plays = new LibraryPlays();
        foreach ($syntheses as $campaign => $synthesis) {
            $plays->add((string) $campaign, $synthesis);
        }

        return $plays->all();
    }
}
