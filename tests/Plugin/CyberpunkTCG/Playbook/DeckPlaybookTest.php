<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Core\Simulation\Entity\SimulationCampaign;
use App\Plugin\CyberpunkTCG\Playbook\DeckPlaybook;
use App\Plugin\CyberpunkTCG\Playbook\DiscardedPlays;
use App\Plugin\CyberpunkTCG\Playbook\PlayLibrary;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The playbook of a deck list, derived (cyberpunk E17/3.2, `document/playbook/README.md#playbook-derive`), from a real
 * short campaign and from what a test changes in it.
 */
final class DeckPlaybookTest extends TestCase
{
    private const string VIKTOR = 'viktor-vektor-sit-down-and-relax';

    private const string RIPPER = 'sketchy-ripper zetatech-faceplate';

    /** ADR 0928, point 8: the same play, a weight by signature faced. */
    public function testAPlayIsStrongAgainstOneSignatureAndWeakAgainstAnother(): void
    {
        $playbook = ShortCampaign::playbook([ShortCampaign::played()]);
        $strong = self::play($playbook, self::RIPPER, 'rrg', 'first');
        $weak = self::play($playbook, self::RIPPER, 'bbg', 'first');

        self::assertSame(['games' => 1, 'wins' => 1, 'value' => ['total' => 16, 'inWins' => 16]], self::weight($strong));
        self::assertSame(['games' => 1, 'wins' => 1, 'value' => ['total' => 7, 'inWins' => 7]], self::weight($weak));
        self::assertSame(2, $strong['unitsGained']['total']);
        self::assertSame(1, $weak['stealsGained']['total']);
    }

    /** ADR 0931: of the four games of this start, one held the line, one drifted, two broke. */
    public function testTheLineADriftAndABreakAreFoundInAShortCampaign(): void
    {
        $viktor = self::start(ShortCampaign::playbook([ShortCampaign::played()]), self::VIKTOR, 'bbg', 'first');
        $equipped = LibrarySyntheses::links('1>0:equipped');

        self::assertSame(['cards' => [self::VIKTOR, 'adrenaline-converter'], 'links' => $equipped], $viktor['line']);
        self::assertSame([4, 3], [$viktor['games'], $viktor['wins']]);
        ['held' => $held, 'drifts' => $drifts, 'break' => $break, 'gameOver' => $over] = $viktor['outcomes'];
        self::assertSame([1, 1], [$held['games'], $held['wins']]);
        self::assertSame(['games' => 1, 'total' => 5, 'inWins' => 5], $held['value']);
        self::assertSame([[
            'card' => 'mantis-blades', 'links' => $equipped, 'games' => 1, 'wins' => 1,
            'value' => ['total' => 0, 'inWins' => 0], 'counter' => ['games' => 1, 'none' => 1, 'cards' => []],
        ]], $drifts);
        self::assertSame([2, 1, 2], [$break['games'], $break['wins'], $break['counter']['games']]);
        self::assertContains(['card' => 'chrome-reverie', 'games' => 1], $break['counter']['cards']);
        self::assertSame(0, $over['games']);
    }

    public function testAPlayWithoutALineInAMatchupHasNoWeightThere(): void
    {
        $playbook = ShortCampaign::playbook([ShortCampaign::played()]);

        self::assertSame(['answer' => 'unwritten'], self::play($playbook, self::VIKTOR.' adrenaline-converter', 'rrg', 'second'));
        self::assertNull(self::play($playbook, 'alt-cunningham-soulkiller-architect trust-no-one', 'bbg', 'first'));
        self::assertSame(['bbg', 'rrg'], array_column($playbook['matchups'], 'signature'));
    }

    public function testTheSameCampaignsGiveTheSamePlaybookToTheByte(): void
    {
        $campaigns = [ShortCampaign::played(), ShortCampaign::played(seed: 13)];
        $shuffled = array_map(
            static fn (SimulationCampaign $campaign): SimulationCampaign => $campaign->setSynthesis(
                self::reversed($campaign->getSynthesis() ?? []),
            ),
            [ShortCampaign::played(), ShortCampaign::played(seed: 13)],
        );

        $text = DeckPlaybook::text(ShortCampaign::playbook($campaigns));
        self::assertSame($text, DeckPlaybook::text(ShortCampaign::playbook($campaigns)));
        // A base may give the keys back in another order.
        self::assertSame($text, DeckPlaybook::text(ShortCampaign::playbook($shuffled)));
    }

    /** An opponent alone under its signature is weighed too, at the other position, against the studied deck. */
    public function testTheOpponentHasItsPlaybookOfTheSameGames(): void
    {
        $playbook = ShortCampaign::playbook([ShortCampaign::played()], 'hanako_control_bbg');

        self::assertSame('bbg', $playbook['deck']['signature']);
        [$matchup] = $playbook['matchups'];
        self::assertSame('yyr', $matchup['signature']);
        self::assertSame([2, 0], [$matchup['first']['campaigns'][0]['games'], $matchup['first']['campaigns'][0]['wins']]);
        self::assertSame([4, 1], [$matchup['second']['campaigns'][0]['games'], $matchup['second']['campaigns'][0]['wins']]);
        foreach ($playbook['plays'] as $play) {
            self::assertNotContains(self::VIKTOR, $play['cards']);
        }
    }

    public function testAnOpponentBesideAnotherListIsNotWeighed(): void
    {
        $beside = ShortCampaign::played(static function (array $synthesis): array {
            $synthesis['opponents'][0]['lists'] = ['bbg_meta_2026', 'hanako_control_bbg'];

            return $synthesis;
        });

        $this->expectExceptionMessage('Aucune campagne de la bibliothèque n\'a joué `hanako_control_bbg`.');
        ShortCampaign::playbook([$beside], 'hanako_control_bbg');
    }

    public function testTwoCampaignsAreAddedAndNamed(): void
    {
        $two = [ShortCampaign::played(), ShortCampaign::played(seed: 13)];
        $playbook = ShortCampaign::playbook($two);
        $ids = array_column((new PlayLibrary())->of($two, DiscardedPlays::none())['campaigns'], 'id');

        $play = self::play($playbook, self::RIPPER, 'rrg', 'first');
        self::assertSame(['games' => 2, 'wins' => 2, 'value' => ['total' => 32, 'inWins' => 32]], self::weight($play));
        self::assertSame($ids, $play['campaigns']);
        $viktor = self::start($playbook, self::VIKTOR, 'bbg', 'first');
        self::assertSame([8, 2, 4], [
            $viktor['games'], $viktor['outcomes']['drifts'][0]['games'], $viktor['outcomes']['break']['games'],
        ]);
        self::assertContains(['card' => 'chrome-reverie', 'games' => 2], $viktor['outcomes']['break']['counter']['cards']);
    }

    /** The sum is of those that wrote the line, and says so: the other did not see a zero. */
    public function testOnlyTheCampaignsThatWroteTheLineAreAdded(): void
    {
        $without = ShortCampaign::played(self::without(self::RIPPER), 13);
        $playbook = ShortCampaign::playbook([ShortCampaign::played(), $without]);
        $play = self::play($playbook, self::RIPPER, 'rrg', 'first');

        self::assertSame([$playbook['matchups'][1]['first']['campaigns'][0]['id']], $play['campaigns']);
        self::assertSame(1, $play['games']);
        self::assertCount(2, $playbook['matchups'][1]['first']['campaigns']);
    }

    /** What a start became is counted where the chain that continues it was cut: only its value is unknown there. */
    public function testTheValueOfAHeldLineSaysOfHowManyGamesItIs(): void
    {
        $without = ShortCampaign::played(self::without(self::VIKTOR.' adrenaline-converter'), 13);
        $playbook = ShortCampaign::playbook([ShortCampaign::played(), $without]);
        $held = self::start($playbook, self::VIKTOR, 'bbg', 'first')['outcomes']['held'];

        self::assertSame(2, $held['games']);
        self::assertSame(['games' => 1, 'total' => 5, 'inWins' => 5], $held['value']);
    }

    /** ADR 0949: what followed first, less the games where the line came afterwards, the part of the rival's turn too. */
    public function testADriftLeavesOutTheGamesWhereTheLineCameAfterwards(): void
    {
        $playbook = ShortCampaign::playbook([ShortCampaign::played(self::viktor(static function (array $start): array {
            [$line, $mantis] = $start['followed'];
            $turn = static fn (int $games, int $value): array => ['games' => $games, 'wins' => 0,
                'value' => ['total' => $value, 'inWins' => 0]];
            $mantis = ['games' => 3, 'wins' => 2, 'value' => ['total' => 11, 'inWins' => 4], 'rivalTurn' => $turn(2, 9)] + $mantis;
            $mantis['then'] = [['card' => $line['card'], 'links' => $line['links'], 'games' => 1, 'wins' => 1,
                'value' => ['total' => 3, 'inWins' => 3], 'rivalTurn' => $turn(1, 4)]];
            // The same card, linked otherwise: another branch, so a DRIFT of its own.
            $played = ['links' => LibrarySyntheses::links('0>1:played'), 'games' => 1, 'wins' => 0] + $line;

            return ['games' => 7, 'wins' => 4, 'followed' => [$line, $played, $mantis]] + $start;
        }))]);
        $outcomes = self::start($playbook, self::VIKTOR, 'bbg', 'first')['outcomes'];

        self::assertSame([2, 2], [$outcomes['held']['games'], $outcomes['held']['wins']]);
        self::assertSame(['adrenaline-converter', 'mantis-blades'], array_column($outcomes['drifts'], 'card'));
        $mantis = $outcomes['drifts'][1];
        self::assertSame(['games' => 2, 'wins' => 1, 'value' => ['total' => 8, 'inWins' => 1]], self::weight($mantis));
        self::assertSame(['games' => 1, 'wins' => 0, 'value' => ['total' => 5, 'inWins' => 0]], $mantis['rivalTurn']);
        // Its reply is the one of the whole branch.
        self::assertSame(3, $mantis['counter']['games']);
    }

    public function testACounterOfOneCardIsWeighedFormByForm(): void
    {
        $line = static fn (string $form, int $taken): array => [
            'card' => 'secondhand-bombus', 'form' => $form, 'reduced' => [['target' => 'power', 'total' => $taken, 'inWins' => 0]],
            'games' => 1, 'wins' => 0, 'taken' => ['total' => $taken, 'inWins' => 0], 'value' => ['total' => -5, 'inWins' => 0],
            'unitsRemoved' => ['total' => 1, 'inWins' => 0], 'stealsRemoved' => ['total' => 2, 'inWins' => 0],
        ];
        $with = static fn (array $lines): \Closure => static function (array $synthesis) use ($lines): array {
            $synthesis['opponents'][0]['first']['combos']['deck']['counters']['lines'] = $lines;

            return $synthesis;
        };
        $playbook = ShortCampaign::playbook([
            ShortCampaign::played($with([$line('attack', 4), $line('defend', 6)])),
            ShortCampaign::played($with([$line('defend', 3)]), 13),
        ]);
        $answer = self::play($playbook, 'secondhand-bombus', 'bbg', 'first');

        self::assertArrayNotHasKey('games', $answer);
        self::assertSame(['attack', 'defend'], array_column($answer['counters'], 'form'));
        self::assertSame([1, 2], array_column($answer['counters'], 'games'));
        self::assertSame([['target' => 'power', 'total' => 9, 'inWins' => 0]], $answer['counters'][1]['reduced']);
        self::assertSame([4, 9], array_column(array_column($answer['counters'], 'taken'), 'total'));
        self::assertSame([2, 4], array_column(array_column($answer['counters'], 'stealsRemoved'), 'total'));
        self::assertCount(1, $answer['counters'][0]['campaigns']);
        self::assertCount(2, $answer['counters'][1]['campaigns']);
        self::assertNotContains(['secondhand-bombus'], array_column($playbook['starts'], 'cards'));
    }

    /** Added over campaigns of which one did not count them, the Units would say less than was played. */
    public function testTheUnitsAreLeftOutWhenACampaignDidNotCountThem(): void
    {
        $uncounted = ShortCampaign::played(self::suites(static fn (array $row): array => array_diff_key($row, [
            'unitsGained' => 0, 'rivalUnitsGained' => 0, 'stealsGained' => 0, 'rivalStealsGained' => 0,
        ])), 13);
        $play = self::play(ShortCampaign::playbook([ShortCampaign::played(), $uncounted]), self::RIPPER, 'rrg', 'first');

        self::assertSame(2, $play['games']);
        self::assertArrayNotHasKey('unitsGained', $play);
    }

    /** `#memes-parties`: two seeds from the same one replay the games of the shorter campaign. */
    public function testTheSameGamesCountOnce(): void
    {
        $longer = ShortCampaign::played(settings: ['seeds' => 4]);
        $playbook = ShortCampaign::playbook([ShortCampaign::played(), $longer, ShortCampaign::played(seed: 13)]);
        $library = (new PlayLibrary())->of([$longer, ShortCampaign::played(seed: 13)], DiscardedPlays::none());
        $ids = array_column($library['campaigns'], 'id');

        self::assertSame($ids, array_column($playbook['matchups'][0]['first']['campaigns'], 'id'));
        self::assertSame(2, self::play($playbook, self::RIPPER, 'rrg', 'first')['games']);
    }

    /** ADR 0932: the discarded play leaves the plays and the lines, not the starts. */
    public function testAPlayDiscardedForThisListIsNoLongerALine(): void
    {
        $aside = ['cards' => [self::VIKTOR, 'adrenaline-converter'], 'links' => LibrarySyntheses::links('1>0:equipped')];
        $playbook = ShortCampaign::playbook(
            [ShortCampaign::played()],
            discarded: [$aside + ['reason' => 'pour le test']],
        );

        self::assertSame([$aside + ['reason' => 'pour le test']], $playbook['discarded']);
        self::assertNull(self::play($playbook, self::VIKTOR.' adrenaline-converter', 'bbg', 'first'));
        self::assertNotSame($aside, self::start($playbook, self::VIKTOR, 'bbg', 'first')['line']);
    }

    public function testAPlayTheListHasNotCannotBeDiscardedForIt(): void
    {
        $this->expectExceptionMessageMatches('/`hanako_control_bbg` a accès : `viktor-vektor.*adrenaline-converter/');
        ShortCampaign::playbook([ShortCampaign::played()], 'hanako_control_bbg', [[
            'cards' => [self::VIKTOR, 'adrenaline-converter'],
            'links' => LibrarySyntheses::links('1>0:equipped'),
            'reason' => 'pour le test',
        ]]);
    }

    /** Facing itself, both seats are the same games: only the studied one is read. */
    public function testAListFacingItselfIsReadFromTheStudiedSeat(): void
    {
        $mirror = ShortCampaign::played(static function (array $synthesis): array {
            $synthesis['opponents'][0]['lists'] = [ShortCampaign::STUDIED];

            return $synthesis;
        });

        self::assertSame(4, ShortCampaign::playbook([$mirror])['matchups'][0]['first']['campaigns'][0]['games']);
    }

    /** @param list<SimulationCampaign> $campaigns */
    #[DataProvider('refused')]
    public function testWhatDoesNotAddUpIsRefusedAndNamed(string $said, array $campaigns): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches($said);
        ShortCampaign::playbook($campaigns);
    }

    /** @return iterable<string, array{string, list<SimulationCampaign>}> */
    public static function refused(): iterable
    {
        yield 'another budget' => ['/^Contre `bbg`, sous `first`, .* : `search` vaut .*5.*, puis .*50/', [
            ShortCampaign::played(), ShortCampaign::played(seed: 13, playouts: 50),
        ]];
        yield 'other variants' => ['/`variants` vaut/', [ShortCampaign::played(), ShortCampaign::played(
            seed: 13,
            settings: ['variants' => [['deckHand' => null, 'opponentHand' => null, 'first' => 'deck']]],
        )]];
        yield 'another scale' => ['/à l\'échelle .*"gigs":6.*, les précédentes à .*"gigs":5/', [
            ShortCampaign::played(),
            ShortCampaign::played(static function (array $synthesis): array {
                $synthesis['opponents'][0]['first']['combos']['points']['gigs'] = 6;

                return $synthesis;
            }, 13),
        ]];
        yield 'no reply counted' => ['/n\'a pas compté le contre/', [
            ShortCampaign::played(settings: ['synthesis' => ['combos', 'starts', 'counters']]),
        ]];
    }

    public function testTheCampaignsAreThoseOfTheLibrary(): void
    {
        [$one, $two] = [ShortCampaign::played(), ShortCampaign::played(seed: 13)];
        foreach ([
            'La bibliothèque cite des campagnes qui ne sont pas données' => [[$one], [$one, $two]],
            'La bibliothèque ne cite pas la campagne' => [[$one, $two], [$one]],
        ] as $said => [$given, $cited]) {
            try {
                ShortCampaign::derive($given, (new PlayLibrary())->of($cited, DiscardedPlays::none()));
                self::fail($said);
            } catch (\InvalidArgumentException $refused) {
                self::assertStringContainsString($said, $refused->getMessage());
            }
        }
    }

    /** @param array<string, mixed> $playbook */
    private static function play(array $playbook, string $cards, string $signature, string $position): mixed
    {
        return ShortCampaign::answer($playbook, 'plays', $cards, $signature, $position);
    }

    /** @param array<string, mixed> $playbook */
    private static function start(array $playbook, string $cards, string $signature, string $position): mixed
    {
        return ShortCampaign::answer($playbook, 'starts', $cards, $signature, $position);
    }

    /**
     * @param array<string, mixed> $of
     *
     * @return array<string, mixed>
     */
    private static function weight(array $of): array
    {
        return ['games' => $of['games'], 'wins' => $of['wins'], 'value' => $of['value']];
    }

    /** The campaign that did not keep this chain: what it became is still counted. */
    private static function without(string $cards): \Closure
    {
        return self::suites(static fn (array $row): ?array => explode(' ', $cards) === $row['cards'] ? null : $row);
    }

    /** @param \Closure(array<string, mixed>): (array<string, mixed>|null) $change of a chain of the studied deck */
    private static function suites(\Closure $change): \Closure
    {
        return static function (array $synthesis) use ($change): array {
            foreach ($synthesis['opponents'] as $rank => $opponent) {
                foreach (['first', 'second'] as $position) {
                    $suites = $opponent[$position]['combos']['deck']['chains']['suites'];
                    $synthesis['opponents'][$rank][$position]['combos']['deck']['chains']['suites']
                        = array_values(array_filter(array_map($change, $suites)));
                }
            }

            return $synthesis;
        };
    }

    /** @param \Closure(array<string, mixed>): array<string, mixed> $change of the start of Viktor Vektor, first against `bbg` */
    private static function viktor(\Closure $change): \Closure
    {
        return static function (array $synthesis) use ($change): array {
            $starts = &$synthesis['opponents'][0]['first']['combos']['deck']['chains']['starts'];
            foreach ($starts as $rank => $start) {
                $starts[$rank] = [self::VIKTOR] === $start['cards'] ? $change($start) : $start;
            }

            return $synthesis;
        };
    }

    /**
     * @param array<mixed> $of
     *
     * @return array<mixed> its objects with their keys the other way round, its lists as they are
     */
    private static function reversed(array $of): array
    {
        $of = array_map(static fn (mixed $value): mixed => \is_array($value) ? self::reversed($value) : $value, $of);

        return array_is_list($of) ? $of : array_reverse($of, true);
    }
}
