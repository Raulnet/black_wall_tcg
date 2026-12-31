<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Core\Simulation\Entity\SimulationCampaign;
use App\Plugin\CyberpunkTCG\Playbook\AskedHand;
use App\Plugin\CyberpunkTCG\Playbook\DeckDraws;
use App\Plugin\CyberpunkTCG\Playbook\DeckMatchup;
use App\Plugin\CyberpunkTCG\Playbook\DeckPlaybook;
use App\Plugin\CyberpunkTCG\Playbook\Mulligan;
use App\Plugin\CyberpunkTCG\Playbook\PositionHands;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The opening hand of a list, derived from its campaigns (cyberpunk E18/3.2,
 * `document/playbook/README.md#main-derivee`): a real short campaign, whose every number is computed a second time by
 * {@see OpeningHands}, down to the answer to a mulligan.
 */
final class DeckHandsTest extends TestCase
{
    private const string PLUGIN = __DIR__.'/../../../../src/Plugin/CyberpunkTCG/';

    private const array HAND = [
        'mantis-blades', 'cyberpsychosis', 'cyberpsychosis', 'sketchy-ripper', 'heywood-ripperdoc', 'zetatech-faceplate',
    ];

    private const array POSITIONS = ['first', 'second'];

    /** A card of the example of the contract: 28 of the 100 kept hands, 112 games, 60 wins. */
    public function testTheWeightOfACardOfTheExampleComesBackFromItsKeptGames(): void
    {
        $hands = self::json('document/playbook/hands-example.json')['hands'];
        ['kept' => $kept, 'cards' => $cards] = $hands['matchups'][0]['second'];
        $recruits = $cards[0];
        self::assertSame(['6th-street-recruits', 28, 112, 60], \array_slice(array_values($recruits), 0, 4));

        $others = array_slice(array_column($hands['cards'], 'card'), 1);
        $rows = [];
        foreach ([[$recruits['hands'], $recruits, ['6th-street-recruits']], [$kept['hands'] - $recruits['hands'], [
            'games' => $kept['games'] - $recruits['games'],
            'wins' => $kept['wins'] - $recruits['wins'],
        ], ['zetatech-faceplate']]] as [$count, $of, $in]) {
            foreach (\array_slice(self::fives($others), 0, $count) as $rank => $five) {
                $rows[] = [
                    'hand' => [...$in, ...$five],
                    'games' => intdiv($of['games'], $count) + ($rank < $of['games'] % $count ? 1 : 0),
                    'wins' => intdiv($of['wins'], $count) + ($rank < $of['wins'] % $count ? 1 : 0),
                ];
            }
        }
        $draws = new DeckDraws(array_column($hands['cards'], 'copies', 'card'));
        $answer = PositionHands::of([self::matchup($rows)], $draws, [], []);

        self::assertSame($kept, $answer['kept']);
        $weighed = ['card' => 0, 'hands' => 0, 'games' => 0, 'wins' => 0, 'weight' => 0];
        self::assertSame(array_intersect_key($recruits, $weighed), array_intersect_key($answer['cards'][0], $weighed));
        self::assertSame(4.96, $answer['cards'][0]['weight']);
    }

    /** From the grain of the present card, which the derivation does not read, and by the second computation. */
    public function testEveryNumberOfARealCampaignIsFoundAgain(): void
    {
        $campaign = ShortCampaign::dealing();
        $playbook = ShortCampaign::playbook([$campaign]);
        $hands = $playbook['hands'];
        $deck = new OpeningHands(array_column($hands['cards'], 'copies', 'card'));
        self::assertSame([40, 19], [array_sum(array_column($hands['cards'], 'copies')), \count($hands['cards'])]);
        self::assertSame(['cards', 'functional', 'matchups', 'generalist'], array_keys($hands));
        foreach (self::POSITIONS as $position) {
            $told = $asked = [];
            foreach ($campaign->getSynthesis()['opponents'] ?? [] as $rank => $opponent) {
                $told[] = $opponent[$position]['openingHand'];
                $asked[] = [
                    $hands['matchups'][$rank][$position],
                    [$opponent[$position]['openingHand']],
                    $playbook['plans']['matchups'][$rank][$position]['plans'],
                ];
            }
            $all = $playbook['plans']['generalist'][$position]['plans'];
            foreach ([...$asked, [$hands['generalist'][$position], $told, $all]] as [$answer, $of, $plans]) {
                self::assertAnswer($answer, $of, $plans, $deck);
            }
            $pool = $all[0]['steps'][0]['pool'];
            $drawn = array_values(array_diff($pool, $playbook['deck']['legends']));
            self::assertSame(['pool' => $pool, 'chance' => $deck->opening($drawn)], $hands['functional'][$position]);
        }
    }

    /** 32 seeds, 31 hands: one was dealt twice. The same against each opponent, and no changed one. */
    public function testAHandIsCountedOnceAndOnlyWhenKept(): void
    {
        $hands = ShortCampaign::playbook([ShortCampaign::dealing()])['hands'];

        self::assertSame(['hands' => 31, 'games' => 32, 'wins' => 9], $hands['matchups'][0]['first']['kept']);
        self::assertSame(['hands' => 31, 'games' => 64, 'wins' => 26], $hands['generalist']['first']['kept']);
    }

    /** One campaign, then the function of E18/2.3, unchanged: what it answers is the reading of the contract. */
    public function testAShortCampaignAnswersAMulligan(): void
    {
        $campaign = ShortCampaign::dealing();
        $playbook = ShortCampaign::playbook([$campaign]);
        $hands = $playbook['hands'];
        $mulligan = new Mulligan($playbook);
        $reading = new OpeningHands(array_column($hands['cards'], 'copies', 'card'));
        $legends = $playbook['deck']['legends'];
        $decisions = [];
        $dealt = $campaign->getSynthesis()['opponents'][0]['second']['openingHand']['hands'] ?? [];
        foreach ($dealt as ['hand' => $hand]) {
            $answer = $mulligan->answer(new AskedHand('bbg', 'second', $hand, $legends, $legends));
            $decisions[] = $answer['decision'];
            self::assertSame(['bbg', 'bbg'], [$answer['weights'], $answer['plans']]);
            self::assertEquals($reading->answer(
                ['hand' => $hand, 'board' => $legends, 'faceDown' => $legends],
                $playbook['plans']['matchups'][0]['second']['plans'],
                $hands['matchups'][0]['second']['ultimate'],
                $hands['matchups'][0]['second'],
                $hands['functional']['second'],
            ), array_diff_key($answer, ['weights' => 0, 'plans' => 0]));
        }
        self::assertSame(['keep', 'mulligan'], array_values(array_unique($decisions)));
    }

    /** Never zero: nothing to compare. And the redraw with it, since the card may always come back. */
    public function testACardNoKeptHandHeldHasNoWeightThere(): void
    {
        $card = 'gorilla-arms';
        $playbook = ShortCampaign::playbook([ShortCampaign::dealing(self::changing(
            static fn (array $row, string $signature): bool
                => 'bbg' === $signature && \in_array($card, $row['hand'], true),
        ))]);
        ['matchups' => [$bbg, $rrg], 'generalist' => $generalist] = $playbook['hands'];
        $row = static fn (array $answer): array => array_column($answer['cards'], null, 'card')[$card];

        self::assertSame([0, 0, 0, null], \array_slice(array_values($row($bbg['first'])), 1, 4));
        self::assertNull($bbg['first']['redraw']);
        self::assertIsNumeric($row($rrg['first'])['weight']);
        self::assertIsNumeric($generalist['first']['redraw']);

        $legends = $playbook['deck']['legends'];
        $answer = (new Mulligan($playbook))->answer(new AskedHand('bbg', 'first', self::HAND, $legends, $legends));
        self::assertSame(['unmeasured', [$card]], [$answer['decision'], $answer['unweighed']]);
    }

    /** Every hand changed against one signature: unwritten there, the answer falls back on all the opponents. */
    public function testAPositionWithoutAKeptHandIsUnwritten(): void
    {
        $playbook = ShortCampaign::playbook([ShortCampaign::dealing(self::changing(
            static fn (array $row, string $signature): bool => 'bbg' === $signature,
        ))]);
        $hands = $playbook['hands'];
        self::assertSame(['answer' => 'unwritten'], $hands['matchups'][0]['first']);
        self::assertSame($hands['matchups'][1]['first']['kept'], $hands['generalist']['first']['kept']);
        self::assertSame([], self::faults($playbook));

        $legends = $playbook['deck']['legends'];
        $answer = (new Mulligan($playbook))->answer(new AskedHand('bbg', 'first', self::HAND, $legends, $legends));
        self::assertSame(['generalist', 'bbg'], [$answer['weights'], $answer['plans']]);
    }

    /** The journeys are not asked: the weights are there, and nothing that comes from a plan. */
    public function testWithoutAPlanTheWeightsAreWritten(): void
    {
        $playbook = ShortCampaign::playbook([ShortCampaign::dealing(DeckPlansTest::silent(...))]);
        $answer = $playbook['hands']['matchups'][0]['second'];

        self::assertArrayNotHasKey('plans', $playbook);
        self::assertSame(['first' => null, 'second' => null], $playbook['hands']['functional']);
        self::assertSame([], $answer['ultimate']);
        self::assertSame([[]], array_values(array_unique(array_column($answer['cards'], 'plans'), \SORT_REGULAR)));
        self::assertSame([], self::faults($playbook));
    }

    /** Other seeds add up, other plays named or not; another way to play them does not, and the most games are read. */
    public function testOnlyHandsPlayedTheSameWayAreAdded(): void
    {
        $id = static fn (array $playbook, int $rank): string
            => $playbook['matchups'][0]['first']['campaigns'][$rank]['id'];
        $kept = static fn (array $playbook): array => $playbook['hands']['matchups'][0]['first'];

        $settings = ShortCampaign::dealing()->getConfiguration();
        $added = ShortCampaign::playbook([ShortCampaign::dealing(), ShortCampaign::dealing(null, 7, [
            'journeyPlays' => \array_slice($settings['journeyPlays'], 1),
        ])]);
        self::assertSame([$id($added, 0), $id($added, 1)], $kept($added)['campaigns']);
        // The fixture is read twice: the same hands, twice the games.
        self::assertSame(['hands' => 31, 'games' => 64, 'wins' => 18], $kept($added)['kept']);
        self::assertSame([$id($added, 1)], $added['plans']['matchups'][0]['first']['campaigns']);
        self::assertSame([], self::faults($added));

        // `planning()` counted no hand: it is a game more of the matchup, not of the hands.
        $beside = ShortCampaign::playbook([
            ShortCampaign::dealing(settings: ['variants' => ShortCampaign::planning()->getConfiguration()['variants']]),
            ShortCampaign::planning(),
        ]);
        self::assertSame([$id($beside, 0)], $kept($beside)['campaigns']);
        self::assertSame(32, $kept($beside)['kept']['games']);
    }

    /** The two copies of a card are one presence: the weight does not say what the second brings. */
    public function testASecondCopyIsNotSeen(): void
    {
        $twice = ShortCampaign::dealing(static function (array $synthesis): array {
            foreach ($synthesis['opponents'][0]['first']['openingHand']['hands'] as &$row) {
                $cards = array_values(array_unique($row['hand']));
                $row['hand'] = [...$cards, ...array_fill(0, 6 - \count($cards), $cards[0])];
            }

            return $synthesis;
        });
        $weights = static fn (SimulationCampaign $campaign): array => array_column(
            ShortCampaign::playbook([$campaign])['hands']['matchups'][0]['first']['cards'],
            'weight',
        );

        self::assertSame($weights(ShortCampaign::dealing()), $weights($twice));
    }

    public function testTheSameCampaignsGiveTheSameBytesAndTheSchemaTakesThem(): void
    {
        $playbook = ShortCampaign::playbook([ShortCampaign::dealing()]);
        $text = DeckPlaybook::text($playbook);

        self::assertSame($text, DeckPlaybook::text(ShortCampaign::playbook([ShortCampaign::dealing()])));
        self::assertSame($playbook, json_decode($text, true, 512, \JSON_THROW_ON_ERROR));
        self::assertSame([], self::faults($playbook));
        // One card a line.
        self::assertSame(
            \count($playbook['hands']['cards']) * 6,
            preg_match_all('/^ +\{"card":"[^"]+","hands":/m', $text),
        );
    }

    /**
     * The bytes of a playbook on campaigns that counted no opening hand. The first two moved once since E18/3.2, when every
     * list came to write `heldDrifts` (ADR 0969, reading 12), and by nothing else: without that key, they are the former ones.
     */
    #[DataProvider('before')]
    public function testWithoutAnOpeningHandThePlaybookIsTheOneOfBefore(\Closure $campaign, string $bytes): void
    {
        $playbook = ShortCampaign::playbook([$campaign()]);

        self::assertArrayNotHasKey('hands', $playbook);
        self::assertSame($bytes, hash('sha256', DeckPlaybook::text($playbook)));
    }

    /** @return iterable<string, array{\Closure, string}> */
    public static function before(): iterable
    {
        yield 'neither sums nor plans' => [
            ShortCampaign::played(...),
            'd910e3075518738c43846f97a4fb1ff1d44c0ed84e319326486e52b3a47fae65',
        ];
        yield 'with its sums' => [
            ShortCampaign::gaining(...),
            'e246c84b7fdab96bc4eac9446cd70534bacaeb32710c4dad83e2650b21f987d3',
        ];
        yield 'with its plans' => [
            ShortCampaign::planning(...),
            'b01b64aa72d7011873c2ad4caa2120e9d7493189f2f97ef45435735932ddf1db',
        ];
    }

    /**
     * @param array<string, mixed>       $answer
     * @param list<array<string, mixed>> $told   the `openingHand` of each opponent it adds up
     * @param list<array<string, mixed>> $plans
     */
    private static function assertAnswer(array $answer, array $told, array $plans, OpeningHands $deck): void
    {
        $rows = $kept = [];
        foreach ($told as ['hands' => $hands, 'presence' => $presence]) {
            foreach ($hands as $row) {
                if (0 < $row['kept']['games']) {
                    $rows[implode(' ', $row['hand'])] = $row['hand'];
                }
            }
            foreach ($presence as ['card' => $card, 'kept' => $of]) {
                foreach (['games', 'wins'] as $count) {
                    $kept[$card][$count] = $of[$count] + ($kept[$card][$count] ?? 0);
                }
            }
        }
        self::assertSame(\count($rows), $answer['kept']['hands']);
        $weights = [];
        foreach ($answer['cards'] as $card) {
            $name = $card['card'];
            self::assertSame($kept[$name], ['games' => $card['games'], 'wins' => $card['wins']], $name);
            $with = array_filter($rows, static fn (array $hand): bool => \in_array($name, $hand, true));
            self::assertCount($card['hands'], $with, $name);
            $weights[$name] = OpeningHands::weight($card, $answer['kept']);
            self::assertSame($weights[$name], $card['weight'], $name);
        }
        self::assertNotNull($answer['redraw']);
        self::assertSame($deck->redraw($weights), $answer['redraw']);
        $ultimate = [];
        foreach ($plans as $rank => $plan) {
            $ultimate[] = ['plan' => $rank] + $deck->ultimate($plan, $weights);
        }
        self::assertSame($ultimate, $answer['ultimate']);
    }

    /**
     * @param \Closure(array<string, mixed>, string): bool $which hands kept when playing first are changed
     *
     * @return \Closure(array<string, mixed>): array<string, mixed>
     */
    private static function changing(\Closure $which): \Closure
    {
        return static function (array $synthesis) use ($which): array {
            foreach ($synthesis['opponents'] as &$opponent) {
                foreach ($opponent['first']['openingHand']['hands'] as &$row) {
                    if ($which($row, $opponent['signature'])) {
                        $row['kept'] = ['games' => 0, 'wins' => 0];
                    }
                }
                unset($row);
            }

            return $synthesis;
        };
    }

    /**
     * @param list<string> $cards
     *
     * @return list<list<string>> distinct hands of five cards, in byte order, the last card of the list in none
     */
    private static function fives(array $cards): array
    {
        $fives = [];
        foreach (range(0, 8) as $from) {
            foreach (range($from + 4, 16) as $last) {
                $fives[] = [...\array_slice($cards, $from, 4), $cards[$last]];
            }
        }

        return $fives;
    }

    /** @param list<array{hand: list<string>, games: int, wins: int}> $kept */
    private static function matchup(array $kept): DeckMatchup
    {
        $conditions = ['behaviours' => ['own' => 'mcts', 'rival' => 'mcts'], 'variants' => [], 'search' => null];

        return new DeckMatchup(
            '000000000003',
            1,
            100,
            'deck',
            'yyr_river',
            ['hanako_control_bbg'],
            'bbg',
            'second',
            400,
            200,
            $conditions,
            [],
            [],
            [],
            [],
            kept: $kept,
        );
    }

    /**
     * @param array<string, mixed> $playbook
     *
     * @return list<array<string, string>>
     */
    private static function faults(array $playbook): array
    {
        return (new CyberpunkJsonSchemaValidator())->validate(
            $playbook,
            self::json('Resources/Schema/Playbook.schema.json'),
        );
    }

    /** @return array<string, mixed> */
    private static function json(string $file): array
    {
        return json_decode((string) file_get_contents(self::PLUGIN.$file), true, 512, \JSON_THROW_ON_ERROR);
    }
}
