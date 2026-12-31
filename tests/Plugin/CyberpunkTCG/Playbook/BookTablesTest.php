<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Core\Simulation\Entity\SimulationCampaign;
use App\Plugin\CyberpunkTCG\Playbook\DiscardedPlays;
use App\Plugin\CyberpunkTCG\Playbook\PlayIndex;
use App\Plugin\CyberpunkTCG\Playbook\PlayLibrary;
use App\Plugin\CyberpunkTCG\Playbook\Tables\BookPage;
use App\Plugin\CyberpunkTCG\Playbook\Tables\BookRows;
use App\Plugin\CyberpunkTCG\Playbook\Tables\CounterTables;
use App\Plugin\CyberpunkTCG\Playbook\Tables\HandTables;
use App\Plugin\CyberpunkTCG\Playbook\Tables\IssueTables;
use App\Plugin\CyberpunkTCG\Playbook\Tables\PlanTables;
use App\Plugin\CyberpunkTCG\Playbook\Tables\ReplyTable;
use App\Plugin\CyberpunkTCG\Playbook\Tables\WeightGaps;
use PHPUnit\Framework\TestCase;

/** The tables of the published book (cyberpunk E17/5.1), on playbooks declared here, small enough to add up by hand. */
final class BookTablesTest extends TestCase
{
    private const array UNWRITTEN = ['answer' => 'unwritten'];

    /** Every signature and both positions: 4 + 2, then 1 + 3. */
    public function testTheGamesOfAListAreThoseOfEveryMatchupAndPosition(): void
    {
        $playbook = $this->playbook('one', []);

        self::assertSame(10, BookRows::games($playbook));
        self::assertSame(
            ['bbg' => ['first' => 4, 'second' => 2], 'rrg' => ['first' => 1, 'second' => 3]],
            BookRows::cells($playbook),
        );
    }

    public function testTheIssuesOfAStartAreAddedUpAndAFinishedLineHasNone(): void
    {
        $starts = [
            $this->row(['a'], $this->start(4, held: 1, drift: 1, break: 2), $this->start(1, held: 1)),
            $this->row(['a', 'b'], ['answer' => 'weighed', 'games' => 9, 'outcomes' => null]),
        ];
        $playbooks = [$this->playbook('one', [], $starts)];

        self::assertStringContainsString(
            '| `one` | 10 | 5 | 2 (40 %) | 1 (20 %) | 2 (40 %) | 0 (0 %) |',
            IssueTables::byList($playbooks),
        );
        self::assertStringContainsString('| deux cartes | 0 | 0 | 0 | 0 | 0 |', IssueTables::byLength($playbooks));
        self::assertSame(['positions' => 2, 'once' => 1, 'single' => 1], IssueTables::thin($playbooks));
    }

    /** `legend` is a Legend of the opponent; the held game of the second position has no reply in the book. */
    public function testTheRepliesKeepTheLegendsApartAndSayWhatIsMissing(): void
    {
        $counted = $this->start(4, held: 1, drift: 1, break: 2);
        $counted['outcomes']['held']['counter'] = $this->reply(1, ['legend' => 1]);
        $counted['outcomes']['drifts'][0]['counter'] = $this->reply(1, [], 1);
        $counted['outcomes']['break']['counter'] = $this->reply(2, ['drawn' => 2, 'legend' => 1]);
        $playbooks = [
            $this->playbook('one', [], [$this->row(['a'], $counted, $this->start(1, held: 1))]),
            $this->playbook('other', [], signature: 'bbg', legends: ['legend']),
        ];

        self::assertStringContainsString(
            '| `bbg` | 4 | 1 (25 %) | `legend` 2 (50 %) | `drawn` 2 (50 %) |',
            ReplyTable::of($playbooks),
        );
        self::assertSame(1, ReplyTable::missing($playbooks));
    }

    /** Beside its plans, a list writes the DRIFT the line always came after, and its reply is counted. */
    public function testAHeldDriftBringsItsReplyBack(): void
    {
        $start = $this->start(2, held: 2);
        $start['outcomes']['held']['counter'] = $this->reply(1, []);
        $start['outcomes']['heldDrifts'] = [['card' => 'b', 'games' => 1, 'counter' => $this->reply(1, ['drawn' => 1])]];
        $playbooks = [$this->playbook('one', [], [$this->row(['a'], $start)])];

        self::assertSame(0, ReplyTable::missing($playbooks));
        self::assertStringContainsString('`drawn` 1 (50 %)', ReplyTable::of($playbooks));
    }

    /** A row by position of a list that has plans, and none for the others. */
    public function testTheDefaultPlanOfAListIsPublished(): void
    {
        $planned = ShortCampaign::playbook([ShortCampaign::planning()]);
        $rows = \array_slice(explode("\n", PlanTables::of([$this->playbook('one', []), $planned])), 2);

        self::assertSame([
            '| `yyr_river` | premier | `river-ward-detective-on-the-hunt + zetatech-faceplate` | `live-with-the-aftermath` '
                .'| 6 (25 %) | 2 | 45 | 7 | 0 (0 %) |',
            '| `yyr_river` | second | `river-ward-detective-on-the-hunt + zetatech-faceplate` | `live-with-the-aftermath` '
                .'| 8 (33 %) | 2 | 27 | 8 | 2 (25 %) |',
        ], $rows);
    }

    /** A row by position of a list that has its hands; a card without a weight is named, and there is no redraw. */
    public function testTheOpeningHandOfAListIsPublished(): void
    {
        $dealt = ShortCampaign::playbook([ShortCampaign::dealing()]);
        $rows = fn (array $playbook): array => \array_slice(
            explode("\n", HandTables::of([$this->playbook('one', []), $playbook])),
            2,
        );
        self::assertSame([
            '| `yyr_river` | premier | `6th-street-recruits` 37,50 (8 mains), `dexter-deshawn-one-last-chance` 21,14 (7 '
                .'mains), `johnny-silverhand-never-stop-fighting` 20,91 (10 mains) | `river-ward-detective-on-the-hunt + '
                .'zetatech-faceplate` (39,4 %) | 31 | 26 (41 %) | 7,70 | — |',
            '| `yyr_river` | second | `6th-street-recruits` 41,67 (8 mains), `meredith-stout-stone-cold-corpo` 35,71 (4 '
                .'mains), `dexter-deshawn-one-last-chance` 14,86 (7 mains) | `live-with-the-aftermath` (39,4 %) | 31 | '
                .'20 (31 %) | 3,40 | — |',
        ], $rows($dealt));

        $dealt['hands']['generalist']['first'] = ['answer' => 'unwritten'];
        $dealt['hands']['generalist']['second']['redraw'] = null;
        $dealt['hands']['generalist']['second']['cards'][0]['weight'] = null;
        self::assertCount(1, $rows($dealt));
        self::assertStringEndsWith('| — | `6th-street-recruits` |', $rows($dealt)[0]);
    }

    /** The section is there when a list has plans, and the page is the one of before when none has. */
    public function testThePageHasTheSectionOfThePlansOnlyWithPlans(): void
    {
        $page = static function (SimulationCampaign $campaign): string {
            $library = (new PlayLibrary())->of([$campaign], DiscardedPlays::none());

            return (new BookPage($library, [ShortCampaign::derive([$campaign], $library)], PlayIndex::of($library)))->page();
        };
        $with = $page(ShortCampaign::planning());
        $without = $page(ShortCampaign::planning(DeckPlansTest::silent(...)));
        $dealt = $page(ShortCampaign::dealing());

        self::assertStringContainsString("<a id=\"plans\"></a>\n## Les plans de jeu", $with);
        self::assertStringNotContainsString('n\'ont pas de contre dans le livre', $with);
        self::assertStringNotContainsString('plans de jeu', $without);
        self::assertStringNotContainsString('La main de départ', $with);
        self::assertStringContainsString("<a id=\"mains\"></a>\n## La main de départ", $dealt);
        self::assertStringContainsString('Le playbook ne l\'écrit pas, et son contre part avec lui.', $without);
    }

    /** By what it took, whatever the steals; two target sets are two rows; steals nobody counted are not zero. */
    public function testTheCountersAreRankedByWhatTheyTook(): void
    {
        $playbooks = [
            $this->playbook('one', [
                $this->row(['small'], $this->counters(['power', 2, 6, 9])),
                $this->row(['big'], $this->counters(['gigs', 1, 10, 0]), $this->counters(['gigs', 3, 10, 0])),
                // A chain that is also a counter is not one of these.
                $this->row(['big', 'small'], ['answer' => 'weighed', 'games' => 1, 'value' => ['total' => 99]]),
            ]),
            $this->playbook('two', [$this->row(['big'], $this->counters(['gigs', 1, 5, null], ['cards', 1, 1, 0]))]),
        ];
        $rows = \array_slice(explode("\n", CounterTables::ranked($playbooks)), 2);

        self::assertSame([
            '| `big` | `attack` | `gigs` | 2 | 5 | 25 | 5,0 | — |',
            '| `small` | `attack` | `power` | 1 | 2 | 6 | 3,0 | 9 |',
            '| `big` | `attack` | `cards` | 1 | 1 | 1 | 1,0 | 0 |',
        ], $rows);
        self::assertSame(3, CounterTables::count($playbooks));
        self::assertStringContainsString('| `one` | `big` |', CounterTables::first($playbooks));
    }

    /** Same matchup and position only; one game on a side is counted and not read; no game at all is not a weight. */
    public function testTwoListsAreComparedInTheSameMatchupAndPosition(): void
    {
        $weighed = static fn (int $games, int $value): array => [
            'answer' => 'weighed', 'games' => $games, 'value' => ['total' => $value],
        ];
        $gaps = WeightGaps::of([
            $this->playbook('one', [
                $this->row(['a', 'b'], $weighed(2, 10), $weighed(2, 4)),
                $this->row(['a', 'c'], $weighed(1, 90), $weighed(5, 50)),
            ]),
            $this->playbook('two', [
                $this->row(['a', 'b'], $weighed(4, -4), $weighed(2, 40)),
                $this->row(['a', 'c'], $weighed(3, 3), $weighed(0, 0)),
            ]),
        ]);

        self::assertSame(['all' => 3, 'kept' => 2], $gaps->pairs());
        self::assertSame([
            '| `a` → `b` | `1>0:equipped` | `bbg` | second '
                .'| `two` : 20,0 (2 parties) | `one` : 2,0 (2 parties) | 18,0 |',
            '| `a` → `b` | `1>0:equipped` | `bbg` | premier '
                .'| `one` : 5,0 (2 parties) | `two` : −1,0 (4 parties) | 6,0 |',
        ], \array_slice(explode("\n", $gaps->table()), 2));
    }

    /**
     * @param list<array<string, mixed>> $plays
     * @param list<array<string, mixed>> $starts
     * @param list<string>               $legends
     *
     * @return array<string, mixed>
     */
    private function playbook(
        string $list,
        array $plays,
        array $starts = [],
        string $signature = 'yyr',
        array $legends = [],
    ): array {
        $campaigns = static fn (int ...$games): array => ['campaigns' => array_map(
            static fn (int $of): array => ['games' => $of],
            array_values($games),
        )];

        return [
            'deck' => ['list' => $list, 'signature' => $signature, 'legends' => $legends],
            'matchups' => [
                ['signature' => 'bbg', 'first' => $campaigns(3, 1), 'second' => $campaigns(2)],
                ['signature' => 'rrg', 'first' => $campaigns(1), 'second' => $campaigns(3)],
            ],
            'plays' => $plays,
            'starts' => $starts,
        ];
    }

    /**
     * @param list<string>              $cards
     * @param array<string, mixed>      $first  its answer against `bbg`; nobody wrote it against `rrg`
     * @param array<string, mixed>|null $second
     *
     * @return array<string, mixed>
     */
    private function row(array $cards, array $first, ?array $second = null): array
    {
        return [
            'cards' => $cards,
            'links' => 1 === \count($cards) ? [] : [['from' => 1, 'to' => 0, 'form' => 'equipped']],
            'matchups' => [
                ['signature' => 'bbg', 'first' => $first, 'second' => $second ?? self::UNWRITTEN],
                ['signature' => 'rrg', 'first' => self::UNWRITTEN, 'second' => self::UNWRITTEN],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function start(int $games, int $held = 0, int $drift = 0, int $break = 0): array
    {
        $none = $this->reply(0, []);

        return ['answer' => 'weighed', 'games' => $games, 'outcomes' => [
            'held' => ['games' => $held, 'counter' => $none],
            'drifts' => 0 === $drift ? [] : [['games' => $drift, 'counter' => $none]],
            'break' => ['games' => $break, 'counter' => $none],
            'gameOver' => ['games' => $games - $held - $drift - $break, 'counter' => $none],
        ]];
    }

    /**
     * @param array<string, int> $cards
     *
     * @return array<string, mixed>
     */
    private function reply(int $games, array $cards, int $none = 0): array
    {
        return ['games' => $games, 'none' => $none, 'cards' => array_map(
            static fn (string $card, int $of): array => ['card' => $card, 'games' => $of],
            array_keys($cards),
            $cards,
        )];
    }

    /**
     * @param array{string, int, int, int|null} ...$rows the target, the games, what it took, the steals it removed
     *
     * @return array<string, mixed>
     */
    private function counters(array ...$rows): array
    {
        return ['answer' => 'weighed', 'counters' => array_map(static fn (array $of): array => [
            'form' => 'attack',
            'reduced' => [['target' => $of[0], 'total' => 1]],
            'games' => $of[1],
            'taken' => ['total' => $of[2]],
        ] + (null === $of[3] ? [] : ['stealsRemoved' => ['total' => $of[3]]]), array_values($rows))];
    }
}
