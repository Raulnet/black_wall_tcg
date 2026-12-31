<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Core\Simulation\Entity\SimulationCampaign;
use App\Plugin\CyberpunkTCG\Playbook\AskedHand;
use App\Plugin\CyberpunkTCG\Playbook\DeckMatchup;
use App\Plugin\CyberpunkTCG\Playbook\DeckMatchups;
use App\Plugin\CyberpunkTCG\Playbook\DeckPlans;
use App\Plugin\CyberpunkTCG\Playbook\DeckPlaybook;
use App\Plugin\CyberpunkTCG\Playbook\DiscardedPlays;
use App\Plugin\CyberpunkTCG\Playbook\Mulligan;
use App\Plugin\CyberpunkTCG\Playbook\PlayedCampaign;
use App\Plugin\CyberpunkTCG\Playbook\PlayLibrary;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use App\Plugin\CyberpunkTCG\Simulation\CampaignCombos;
use PHPUnit\Framework\TestCase;

/**
 * **The game plans of a list, derived** (cyberpunk E18/3.1, `document/playbook/README.md#plans-derives`): held to
 * {@see PlansOfJourneys}, a second reading of the contract, on its example and on a real campaign that finds a plan, a
 * DRIFT, a BREAK, the new plan opened after it and an old one rejoined.
 */
final class DeckPlansTest extends TestCase
{
    private const string PLUGIN = __DIR__.'/../../../../src/Plugin/CyberpunkTCG/';

    private const array POSITIONS = ['first', 'second'];

    public function testTheExampleOfTheContractIsWhatIsDerived(): void
    {
        $matchups = new DeckMatchups();
        $told = PlansExampleTest::told();
        foreach ($told as $of) {
            $matchups->add(self::matchup($of));
        }
        $expected = json_decode(
            (string) file_get_contents(self::PLUGIN.'document/playbook/plans-example.json'),
            true,
            512,
            \JSON_THROW_ON_ERROR,
        )['plans'];

        $plans = DeckPlans::of($matchups, array_values(array_unique(array_column($told, 'campaign'))));
        self::assertNotNull($plans);
        self::assertEquals($expected, $plans);
        // The order of the keys is the one of the contract: a fingerprint reads it.
        self::assertSame(json_encode($plans), json_encode(json_decode(DeckPlans::text($plans), true)));
        self::assertSame(array_keys($expected['matchups'][0]['first']['plans'][0]), array_keys(
            $plans['matchups'][0]['first']['plans'][0],
        ));
    }

    /** Two campaigns, whose journeys add up or not: the second reading of the contract says the same, plan by plan. */
    public function testARealCampaignGivesWhatTheContractReadsInIt(): void
    {
        $campaigns = [ShortCampaign::planning(), ShortCampaign::planning(self::otherGames(...), 6)];
        foreach ([[$campaigns[0]], $campaigns] as $read) {
            $plans = ShortCampaign::playbook($read)['plans'];
            foreach (self::POSITIONS as $position) {
                foreach ($plans['matchups'] as $matchup) {
                    self::assertEquals(
                        PlansOfJourneys::of(self::told($read, $position, $matchup['signature'])),
                        $matchup[$position],
                    );
                }
                self::assertEquals(
                    PlansOfJourneys::of(self::told($read, $position), true),
                    $plans['generalist'][$position],
                );
            }
        }
    }

    public function testItFindsAPlanItsDriftItsBreakTheNewOneOpenedAndTheOldOneRejoined(): void
    {
        $plans = ShortCampaign::playbook([ShortCampaign::planning()])['plans'];
        $bbg = array_column($plans['matchups'], null, 'signature')['bbg'];
        $mantis = [['mantis-blades', 'river-ward-detective-on-the-hunt', 'zetatech-faceplate']];
        $river = ['river-ward-detective-on-the-hunt', 'zetatech-faceplate'];
        $live = ['live-with-the-aftermath'];

        // Its line, held twice of twice; then, no longer plan written, a DRIFT and a BREAK.
        $start = self::plan($bbg['first'], $mantis);
        self::assertSame([...$mantis, $river], array_column($start['line'], 'pool'));
        self::assertSame([2, 2], [$start['games'], $start['outcomes']['held']['games']]);
        $longer = self::plan($bbg['first'], [...$mantis, $river]);
        self::assertSame([null, null], [$longer['line'], $longer['outcomes']['held']]);
        self::assertSame(
            [['dexter-deshawn-one-last-chance', 'live-with-the-aftermath']],
            array_column($longer['outcomes']['drifts'], 'pool'),
        );
        self::assertSame([1, 1], [$longer['outcomes']['drifts'][0]['games'], $longer['outcomes']['break']['games']]);

        // After its BREAK: the plan of the line, too late.
        $after = self::plan($bbg['first'], [$river])['outcomes']['break']['after'];
        self::assertSame([$live, true], [$after['opened'][0]['pool'], $after['opened'][0]['onLine']]);
        // Or a card of the step that was left, twice.
        $after = self::plan($bbg['second'], [$river])['outcomes']['break']['after'];
        self::assertSame([[], 'left', $river[0], 2], [
            $after['opened'], $after['rejoined'][0]['from'], $after['rejoined'][0]['card'], $after['rejoined'][0]['games'],
        ]);
        // The line changes with who is faced, and the generalist plan goes further than either.
        $line = static fn (array $answer): int => \count(self::plan($answer, [
            ['mantis-blades', 'river-ward-detective-on-the-hunt'],
        ])['line']);
        self::assertSame([2, 3], [$line($bbg['second']), $line($plans['generalist']['second'])]);
    }

    public function testTheSameCampaignsGiveTheSameBytesAndTheSchemaTakesThem(): void
    {
        $derived = static fn (): array => ShortCampaign::playbook([ShortCampaign::planning()]);
        $playbook = $derived();
        self::assertSame(DeckPlaybook::text($playbook), DeckPlaybook::text($derived()));
        self::assertSame($playbook, json_decode(DeckPlaybook::text($playbook), true, 512, \JSON_THROW_ON_ERROR));
        self::assertSame('2.3', $playbook['format']);
        $schema = json_decode(
            (string) file_get_contents(self::PLUGIN.'Resources/Schema/Playbook.schema.json'),
            true,
            512,
            \JSON_THROW_ON_ERROR,
        );
        self::assertSame([], (new CyberpunkJsonSchemaValidator())->validate($playbook, $schema));
    }

    /** No journey, no plan, and nothing else is missing: `heldDrifts` needs none (ADR 0969, reading 12). */
    public function testWithoutAJourneyOnlyThePlansAreMissing(): void
    {
        $playbook = ShortCampaign::playbook([ShortCampaign::planning(self::silent(...))]);
        $planned = ShortCampaign::playbook([ShortCampaign::planning()]);

        self::assertArrayNotHasKey('plans', $playbook);
        self::assertStringContainsString('"heldDrifts":[{', DeckPlaybook::text($playbook));
        unset($planned['plans']);
        self::assertSame(['fingerprint' => ''] + $planned, ['fingerprint' => ''] + $playbook);
    }

    /**
     * What the answer of an opening hand reads of the plans (cyberpunk E18/2.3), read in derived ones: only the hands,
     * which E18/3.2 derives, are those of the example.
     */
    public function testTheOpeningHandReadsTheDerivedPlansAsTheyAre(): void
    {
        $playbook = ShortCampaign::playbook([ShortCampaign::planning()]);
        $example = json_decode(
            (string) file_get_contents(self::PLUGIN.'document/playbook/hands-example.json'),
            true,
            512,
            \JSON_THROW_ON_ERROR,
        );
        $mulligan = new Mulligan($playbook + ['hands' => $example['hands']]);
        $asked = $example['asked'][0];
        $plans = array_column($playbook['plans']['matchups'], null, 'signature')['bbg']['second']['plans'];
        $ranks = static fn (string $pool): array => array_keys(array_filter(
            $plans,
            static fn (array $plan): bool => $pool === implode(' ', $plan['steps'][0]['pool']),
        ));
        $answer = static fn (array $cards): array => $mulligan->answer(new AskedHand(
            'bbg',
            'second',
            array_values([...$cards, ...\array_slice(['cyberpsychosis', 'mandibular-upgrade', 'sketchy-ripper', 'secondhand-bombus',
                'heywood-ripperdoc', 'gorilla-arms'], 0, 6 - \count($cards))]),
            $asked['board'],
            $asked['faceDown'],
        ));

        // *River Ward* is a Legend of the list: with the blades, the plans of both cards open.
        $opened = $answer(['mantis-blades']);
        self::assertSame($ranks('mantis-blades river-ward-detective-on-the-hunt'), array_column($opened['opened'], 'plan'));
        // With neither, what each first step lacks, once by step, with the plans it leads to.
        $approached = array_column($opened['beliefs'], 'plans');
        self::assertContains($ranks('river-ward-detective-on-the-hunt zetatech-faceplate'), $approached);
        self::assertContains($ranks('mantis-blades river-ward-detective-on-the-hunt zetatech-faceplate'), $approached);
        foreach ($opened['beliefs'] as $belief) {
            self::assertSame(['zetatech-faceplate'], $belief['missing']);
            self::assertGreaterThan(0, $belief['chance']);
        }
    }

    /** A start also writes the DRIFTs the line always came after, plans or not: each game has its reply. */
    public function testAHeldDriftIsWrittenWithTheReplyItHad(): void
    {
        $outcomes = static fn (SimulationCampaign $campaign): array => ShortCampaign::answer(
            ShortCampaign::playbook([$campaign]),
            'starts',
            'river-ward-detective-on-the-hunt',
            'rrg',
            'first',
        )['outcomes'] ?? [];
        $with = $outcomes(ShortCampaign::planning());

        self::assertSame(
            ['adrenaline-converter' => 1, 'mandibular-upgrade' => 1],
            array_column($with['heldDrifts'], 'games', 'card'),
        );
        $replies = array_column([
            $with['held'], ...$with['drifts'], ...$with['heldDrifts'], $with['break'], $with['gameOver'],
        ], 'counter');
        self::assertSame(12, array_sum(array_column($replies, 'games')));
        self::assertSame($outcomes(ShortCampaign::planning(self::silent(...))), $with);
    }

    /** Two campaigns that named other plays do not add their journeys, and still add their weights. */
    public function testOnlyJourneysReadWithTheSameNamesAreAdded(): void
    {
        $river = 'river-ward-detective-on-the-hunt';
        $weights = static fn (array $playbook): ?array => ShortCampaign::answer($playbook, 'starts', $river, 'bbg', 'first');
        $first = ShortCampaign::planning();
        $plays = $first->getConfiguration()['journeyPlays'];
        $named = static fn (array $of, int $seed): SimulationCampaign => ShortCampaign::planning(
            self::otherGames(...),
            $seed,
            ['behaviours' => ['deck' => 'mcts', 'opponent' => 'mcts'], 'journeyPlays' => $of],
        );
        $id = static fn (SimulationCampaign $campaign): string => PlayedCampaign::of($campaign)->id;
        $read = static fn (array $playbook): array => $playbook['plans']['generalist']['first']['campaigns'];

        // The order they were named in is nothing.
        $reordered = $named(array_reverse($plays), 6);
        self::assertSame([$id($first), $id($reordered)], $read(ShortCampaign::playbook([$first, $reordered])));

        $fewer = $named(\array_slice($plays, 1), 7);
        $playbook = ShortCampaign::playbook([$first, $fewer]);
        // As many games: the last one stored.
        self::assertSame([$id($fewer)], $read($playbook));
        self::assertSame(24, $weights($playbook)['games'] ?? null);
        self::assertCount(2, $playbook['matchups'][0]['first']['campaigns']);
        // The most games.
        self::assertSame(
            [$id($first), $id($reordered)],
            $read(ShortCampaign::playbook([$first, $reordered, $fewer])),
        );
    }

    public function testACampaignOfAnotherPolicyIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('mcts');
        $campaign = ShortCampaign::planning(settings: []);
        self::assertSame('baseline', $campaign->getConfiguration()['behaviours']['deck']);
        ShortCampaign::derive(
            [$campaign],
            (new PlayLibrary())->of([ShortCampaign::planning()], DiscardedPlays::none()),
        );
    }

    /**
     * @param array<string, mixed> $synthesis
     *
     * @return array<string, mixed> the same without its journeys
     */
    public static function silent(array $synthesis): array
    {
        foreach ($synthesis['opponents'] as $rank => $opponent) {
            foreach (self::POSITIONS as $position) {
                unset($synthesis['opponents'][$rank][$position]['combos']['deck']['journeys']);
            }
        }

        return $synthesis;
    }

    /**
     * Made up, so that a second campaign is not the first one twice: against `rrg` it found the journeys of `bbg`.
     *
     * @param array<string, mixed> $synthesis
     *
     * @return array<string, mixed>
     */
    public static function otherGames(array $synthesis): array
    {
        foreach (self::POSITIONS as $position) {
            $of = $synthesis['opponents'][0][$position];
            $synthesis['opponents'][1][$position]['wins'] = $of['wins'];
            $synthesis['opponents'][1][$position]['combos']['deck']['journeys'] = $of['combos']['deck']['journeys'];
        }

        return $synthesis;
    }

    /**
     * @param list<SimulationCampaign> $campaigns
     *
     * @return non-empty-list<array{campaign: string, signature: string, journeys: array<string, mixed>}>
     */
    private static function told(array $campaigns, string $position, ?string $signature = null): array
    {
        $told = [];
        foreach ($campaigns as $campaign) {
            foreach ($campaign->getSynthesis()['opponents'] ?? [] as $opponent) {
                if (($signature ?? $opponent['signature']) === $opponent['signature']) {
                    $told[] = [
                        'campaign' => PlayedCampaign::of($campaign)->id,
                        'signature' => $opponent['signature'],
                        'journeys' => $opponent[$position]['combos']['deck']['journeys'],
                    ];
                }
            }
        }
        self::assertNotSame([], $told);

        return $told;
    }

    /**
     * @param array<string, mixed> $answer
     * @param list<list<string>>   $pools  of its steps
     *
     * @return array<string, mixed>
     */
    private static function plan(array $answer, array $pools): array
    {
        foreach ($answer['plans'] as $plan) {
            if ($pools === array_column($plan['steps'], 'pool')) {
                return $plan;
            }
        }
        self::fail('No such plan: '.json_encode($pools));
    }

    /** @param array{campaign: string, signature: string, journeys: array<string, mixed>} $of */
    private static function matchup(array $of): DeckMatchup
    {
        $journeys = ['named' => 20] + $of['journeys'];
        $games = $journeys['none']['games'];
        $wins = $journeys['none']['wins'];
        foreach ($journeys['rows'] as $row) {
            if (1 === \count($row['steps'])) {
                $games += $row['games'];
                $wins += $row['wins'];
            }
        }

        return new DeckMatchup(
            $of['campaign'],
            (int) hexdec(substr($of['campaign'], 0, 6)),
            1,
            'deck',
            'yyr_river',
            [$of['signature']],
            $of['signature'],
            CampaignCombos::POSITIONS[0],
            $games,
            $wins,
            ['behaviours' => ['own' => 'mcts', 'rival' => 'mcts'], 'variants' => [], 'search' => null],
            ['eddies' => 1],
            [],
            [],
            [],
            $journeys,
            'the same names',
        );
    }
}
