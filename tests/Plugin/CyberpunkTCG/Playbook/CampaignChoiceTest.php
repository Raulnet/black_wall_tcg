<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Core\Simulation\Entity\SimulationCampaign;
use App\Plugin\CyberpunkTCG\Playbook\CampaignChoice;
use App\Plugin\CyberpunkTCG\Playbook\DiscardedPlays;
use App\Plugin\CyberpunkTCG\Playbook\PlayedCampaign;
use App\Plugin\CyberpunkTCG\Playbook\PlayLibrary;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisGains;
use PHPUnit\Framework\TestCase;

/**
 * **Which campaigns a playbook is derived from** (cyberpunk E18/2.7, ADR 0977,
 * `document/playbook/README.md#choix-campagnes`): the rule alone, then on short campaigns of both passes. The command that
 * says it is held by `CyberpunkPlaybookDeriveCommandTest`.
 */
final class CampaignChoiceTest extends TestCase
{
    private const string OTHER = 'hanako_control_bbg';

    private const string RIPPER = 'sketchy-ripper zetatech-faceplate';

    /** The campaigns ADR 0977 was decided on: ten lists, two played again twice, the second time by the second pass. */
    public function testTheTenListsOfTheSeriesReadWhatWasDecided(): void
    {
        $replayed = ['hanako_control_bbg', 'yyr_river'];
        $lists = ['bbg_meta_2026', 'gig_control_ggy', 'hanako_control_bbg', 'ideal_blue_mono_bbb', 'ola_rrg',
            'ola_rrg_jackie', 'ola_rry', 'relic_smasher_yyy', 'yyr', 'yyr_river'];
        $campaigns = array_map(
            static fn (int $rank): PlayedCampaign => self::one(21 + $rank, $lists[$rank], 31),
            array_keys($lists),
        );
        $first = [...$campaigns, self::one(31, 'yyr_river', 32), self::one(32, 'hanako_control_bbg', 32)];
        $all = [...$first, self::one(33, 'yyr_river', 1001, true), self::one(34, 'hanako_control_bbg', 1001, true)];

        self::assertSame([33], self::read('yyr_river', $all));
        self::assertSame([34], self::read('hanako_control_bbg', $all));
        foreach (array_diff($lists, $replayed) as $list) {
            self::assertSame(range(21, 30), self::read($list, $all), $list);
        }
        foreach ($lists as $list) {
            self::assertSame(range(21, 32), self::read($list, $first), $list.', without a second pass');
        }
    }

    public function testAReplayedListIsReadFromItsSecondPassAloneWithEverySum(): void
    {
        $second = ShortCampaign::replayed();
        $playbook = ShortCampaign::playbook([...self::firstPass(), $second]);

        self::assertSame([PlayedCampaign::of($second)->id], self::cited($playbook));
        self::assertSame(
            ShortCampaign::playbook([$second])['matchups'],
            $playbook['matchups'],
        );
        $weighed = 0;
        foreach (self::weights($playbook) as $weight) {
            self::assertSame([], array_diff(SynthesisGains::keys(), array_keys($weight)));
            ++$weighed;
        }
        self::assertGreaterThan(5, $weighed);
    }

    /** It read *yyr_river* as an opponent, and still does: neither at its other seed, nor in its second pass. */
    public function testAnotherListReadsWhatItReadBefore(): void
    {
        $series = [ShortCampaign::played(), ShortCampaign::faced()];
        $before = ShortCampaign::playbook($series, self::OTHER);
        $after = ShortCampaign::playbook([...self::firstPass(), ShortCampaign::replayed()], self::OTHER);

        self::assertCount(2, self::cited($before));
        self::assertSame($before['matchups'], $after['matchups']);
        foreach (['plays', 'starts'] as $key) {
            $then = self::byName($before[$key]);
            self::assertNotSame([], $then);
            self::assertSame($then, array_intersect_key(self::byName($after[$key]), $then));
        }
        self::assertCount(3, self::cited(ShortCampaign::playbook(self::firstPass(), self::OTHER)));
    }

    /** No play leaves the book: the library reads the campaigns no playbook does. */
    public function testTheLibraryReadsEveryCampaign(): void
    {
        $campaigns = [...self::firstPass(), ShortCampaign::replayed()];
        $library = (new PlayLibrary())->of($campaigns, DiscardedPlays::none());
        $names = static fn (array $of): array => array_map(ComboLinks::name(...), $of['plays']);

        self::assertCount(4, $library['campaigns']);
        self::assertSame([], array_diff(
            $names((new PlayLibrary())->of(self::firstPass(), DiscardedPlays::none())),
            $names($library),
        ));
    }

    public function testTwoSecondPassesOfAListAreAdded(): void
    {
        $two = [ShortCampaign::replayed(), ShortCampaign::replayed(seed: 2001)];
        $playbook = ShortCampaign::playbook([...self::firstPass(), ...$two]);
        $weight = ShortCampaign::answer($playbook, 'plays', self::RIPPER, 'rrg', 'first');

        self::assertCount(2, self::cited($playbook));
        self::assertSame(2, $weight['games'] ?? null);
        self::assertArrayHasKey('eddiesGained', $weight);
    }

    /** What must be the same is held between the campaigns that enter, and between them alone. */
    public function testTwoSecondPassesPlayedOtherwiseAreRefusedAndAFirstPassLeftAsideIsNot(): void
    {
        $settings = ['variants' => [['deckHand' => null, 'opponentHand' => null, 'first' => 'deck']]];
        $otherwise = ShortCampaign::replayed(seed: 2001, settings: $settings);
        self::assertCount(1, self::cited(ShortCampaign::playbook([ShortCampaign::played(), $otherwise])));

        $this->expectExceptionMessage('`variants` vaut');
        ShortCampaign::playbook([ShortCampaign::replayed(), $otherwise]);
    }

    /**
     * A second pass writes the line of every play it was named. One nobody played weighs zero where the library has it,
     * with its eight sums at zero, and does not enter the library by its name alone.
     */
    public function testANamedPlayNobodyPlayedWeighsZeroAndDoesNotEnterTheLibrary(): void
    {
        $none = array_fill_keys(['value', ...SynthesisGains::keys()], ['total' => 0, 'inWins' => 0]);
        $zero = static fn (array $row): array => ['games' => 0, 'wins' => 0, 'named' => true] + $none + $row;
        $second = ShortCampaign::replayed(static function (array $synthesis) use ($zero): array {
            $suites = &$synthesis['opponents'][0]['first']['combos']['deck']['chains']['suites'];
            foreach ($suites as $rank => $row) {
                if (explode(' ', self::RIPPER) === $row['cards']) {
                    $suites[$rank] = $zero($row);
                    $suites[] = $zero(['cards' => ['sketchy-ripper', 'mantis-blades']] + $row);
                }
            }

            return $synthesis;
        });
        $playbook = ShortCampaign::playbook([ShortCampaign::played(), $second]);
        $weight = ShortCampaign::answer($playbook, 'plays', self::RIPPER, 'bbg', 'first');

        self::assertSame('weighed', $weight['answer'] ?? null);
        self::assertSame(0, $weight['games']);
        self::assertSame($none, array_intersect_key($weight, $none));
        self::assertNull(ShortCampaign::answer($playbook, 'plays', 'sketchy-ripper mantis-blades', 'bbg', 'first'));
    }

    private static function one(int $number, string $deck, int $seed, bool $second = false): PlayedCampaign
    {
        return new PlayedCampaign($number, (string) $number, $deck, $seed, $second);
    }

    /**
     * @param list<PlayedCampaign> $campaigns
     *
     * @return list<int|null>
     */
    private static function read(string $list, array $campaigns): array
    {
        $choice = new CampaignChoice($campaigns);

        return array_values(array_map(
            static fn (PlayedCampaign $of): ?int => $of->number,
            array_filter($campaigns, static fn (PlayedCampaign $of): bool => $choice->enters($list, $of)),
        ));
    }

    /** @return list<SimulationCampaign> two lists at one seed, and one of them at another */
    private static function firstPass(): array
    {
        return [ShortCampaign::played(), ShortCampaign::faced(), ShortCampaign::played(seed: 13)];
    }

    /**
     * @param array<string, mixed> $playbook
     *
     * @return list<string> the campaigns of its matchups, once each
     */
    private static function cited(array $playbook): array
    {
        $ids = [];
        foreach ($playbook['matchups'] as $matchup) {
            foreach ([...$matchup['first']['campaigns'], ...$matchup['second']['campaigns']] as $campaign) {
                $ids[$campaign['id']] = $campaign['id'];
            }
        }

        return array_values($ids);
    }

    /**
     * @param array<string, mixed> $playbook
     *
     * @return iterable<array<string, mixed>> those of its chains
     */
    private static function weights(array $playbook): iterable
    {
        foreach ($playbook['plays'] as $play) {
            foreach ($play['matchups'] as $matchup) {
                foreach (['first', 'second'] as $position) {
                    if (\count($play['cards']) > 1 && 'weighed' === $matchup[$position]['answer']) {
                        yield $matchup[$position];
                    }
                }
            }
        }
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return array<string, array<string, mixed>>
     */
    private static function byName(array $rows): array
    {
        return array_combine(array_map(ComboLinks::name(...), $rows), $rows);
    }
}
