<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Simulation;

use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignSynthesis;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisCombos;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisRows;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisUnits;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;

/**
 * **The number of Units and the possible steals of the example** (cyberpunk E17/2.10, `document/values/README.md#units`): read in
 * the traces by hand, turn by turn beside the plays of `chains-example.json` and act by act in `counters-example.json`. What a
 * chain gains is derived again here from those turns, and the engine is held to all of it: `campaign-units-vector.json`.
 */
final class UnitsExampleTest extends TestCase
{
    private const string DOCUMENT = __DIR__ . '/../../../../src/Plugin/CyberpunkTCG/document/engine/';

    private const string TRACKED = __DIR__ . '/../../../../native/cyberpunk/tests/';

    public function testItsSynthesisHolds(): void
    {
        self::assertSame([], CyberpunkJsonSchema::unsupportedKeywords(CyberpunkCampaignSynthesis::schema()));
        self::assertSame('3.5', self::vector()['synthesis']['format']);
        self::assertSame([], self::violations(self::vector()));
    }

    /** The thirty-three turns of the three games, the third included, that the campaign does not play. */
    public function testTheEngineReadsEachTurnOfTheExample(): void
    {
        $pick = static fn (array $turn): array => [$turn['attackUnits'], $turn['possibleSteals']];
        $read = 0;
        foreach (self::json(self::DOCUMENT . 'chains-example.json')['games'] as $at => $game) {
            $noted = self::vector()['games'][$at];
            self::assertSame($game['rank'], $noted['rank']);
            foreach (SynthesisCombos::SEATS as $seat) {
                $written = array_map($pick, $game[$seat]['turns']);
                self::assertSame($written, array_map($pick, $noted[$seat]), $game['rank'] . ', ' . $seat);
                $read += \count($written);
            }
        }
        self::assertSame(33, $read);
    }

    /**
     * Ten of power and twelve steal as much with two Units; four, with a Unit of power 0, steal one. The case Raulnet named, more
     * Units with less power and more steals, is in no turn of these games: `count/values_tests.rs` holds it.
     */
    public function testPowerAloneDoesNotSayTheSteals(): void
    {
        $games = array_column(self::vector()['games'], null, 'rank');

        self::assertSame(['attackPower' => 10, 'attackUnits' => 2, 'possibleSteals' => 2], self::sorted($games[0]['deck'][3]));
        self::assertSame(['attackPower' => 12, 'attackUnits' => 2, 'possibleSteals' => 2], self::sorted($games[1]['opponent'][3]));
        self::assertSame(['attackPower' => 4, 'attackUnits' => 2, 'possibleSteals' => 1], self::sorted($games[1]['deck'][4]));
        self::assertSame(['attackPower' => 22, 'attackUnits' => 3, 'possibleSteals' => 4], self::sorted($games[3]['deck'][5]));
    }

    /** `combos.md#units`: the window of the value, read on the turns of the example, for the games of the campaign. */
    #[TestWith(['deck', 9])]
    #[TestWith(['opponent', 0])]
    public function testAChainGainsThemOverTheWindowOfItsValue(string $seat, int $chains): void
    {
        $example = self::json(self::DOCUMENT . 'chains-example.json');
        $suites = self::vector()['synthesis']['opponents'][0]['first']['combos'][$seat]['chains']['suites'];
        $counted = array_map(self::gains(...), $suites);
        self::assertCount($chains, $counted);
        self::assertSame($example['units'][$seat]['suites'], $counted);

        $games = array_column($example['games'], null, 'rank');
        foreach ($suites as $at => $row) {
            // Each is played once a game, from the same turn to the same turn: its examples are all its games.
            self::assertCount($row['games'], $row['examples']);
            $start = intdiv($row['startTurn']['total'], $row['games']);
            $end = $start + intdiv($row['gap']['total'], $row['games']);
            $all = $won = array_fill_keys(SynthesisUnits::CHAIN, 0);
            foreach ($row['examples'] as $rank) {
                foreach (self::window($games[$rank], $start, $end) as $key => $gained) {
                    $all[$key] += $gained;
                    $won[$key] += $games[$rank]['winner'] === $seat ? $gained : 0;
                }
            }
            $derived = [];
            foreach (SynthesisUnits::CHAIN as $key) {
                $derived[$key] = ['total' => $all[$key], 'inWins' => $won[$key]];
            }
            self::assertSame($derived, $counted[$at], implode(' ', $row['cards']));
        }
    }

    /** Each act of the example took one Unit and one steal; a card that acts several times in a game counts one of its plays. */
    #[TestWith(['deck', 2])]
    #[TestWith(['opponent', 3])]
    public function testACounterSaysTheUnitsAndTheStealsItTook(string $seat, int $lines): void
    {
        $games = array_replace_recursive(...array_map(
            static fn (string $file): array => array_column(self::json(self::DOCUMENT . $file)['games'], null, 'rank'),
            ['chains-example.json', 'counters-example.json'],
        ));
        $counted = self::vector()['synthesis']['opponents'][0]['first']['combos'][$seat]['counters']['lines'];
        self::assertCount($lines, $counted);
        foreach ($counted as $line) {
            self::assertCount($line['games'], $line['examples']);
            $removed = array_fill_keys(SynthesisUnits::COUNTER, ['total' => 0, 'inWins' => 0]);
            foreach ($line['examples'] as $rank) {
                $side = $games[$rank][$seat];
                $plays = array_merge(...array_column($side['turns'], 'plays'));
                $acts = array_filter($side['acts'], static fn (array $act): bool => $plays[$act['play']] === $line['card']);
                $took = array_unique(array_map(static fn (array $act): array => [$act['units'], $act['steals']], $acts), \SORT_REGULAR);
                self::assertCount(1, $took, 'the same from each of its plays: whichever is counted');
                foreach (array_combine(SynthesisUnits::COUNTER, array_values($took)[0]) as $key => $one) {
                    $removed[$key]['total'] += $one;
                    $removed[$key]['inWins'] += $games[$rank]['winner'] === $seat ? $one : 0;
                }
            }

            self::assertSame($removed, array_intersect_key($line, $removed), $line['card']);
        }
    }

    /** They stand beside the value: without them, the rows are those of a campaign that did not ask them, in the same order. */
    public function testTheyMoveNoValueNoChainAndNoCounter(): void
    {
        $with = self::vector()['synthesis']['opponents'][0]['first']['combos'];
        $chains = self::json(self::TRACKED . 'campaign-combos-vector.json')['synthesis'];
        $counters = self::json(self::TRACKED . 'campaign-counters-vector.json')['synthesis'];
        $strip = static fn (array $keys): \Closure
            => static fn (array $row): array => array_diff_key($row, array_flip($keys));

        foreach (SynthesisCombos::SEATS as $seat) {
            $written = $with[$seat]['chains'];
            $written['suites'] = array_map($strip(SynthesisUnits::CHAIN), $written['suites']);
            self::assertSame($chains['opponents'][0]['first']['combos'][$seat]['chains'], $written);
            $lines = array_map($strip(SynthesisUnits::COUNTER), $with[$seat]['counters']['lines']);
            self::assertSame($counters['opponents'][0]['first']['combos'][$seat]['counters']['lines'], $lines);
        }
    }

    public function testTheyAreWrittenWhenAskedAndOnlyThen(): void
    {
        $unasked = self::vector();
        $unasked['configuration']['synthesis'] = array_values(array_diff($unasked['configuration']['synthesis'], ['units']));
        $said = implode("\n", self::violations($unasked));
        self::assertStringContainsString('le format 3.5', $said);
        self::assertStringContainsString('.unitsGained compté sans être demandé', $said);
        self::assertStringContainsString('.possibleSteals compté sans être demandé', $said);
        self::assertStringContainsString('.stealsRemoved compté sans être demandé', $said);

        $missing = self::vector();
        unset($missing['synthesis']['opponents'][0]['first']['combos']['deck']['chains']['suites'][2]['rivalStealsGained']);
        self::assertCount(1, self::violations($missing));
        self::assertStringContainsString('.rivalStealsGained demandé, pas compté', self::violations($missing)[0]);

        $before = self::json(self::TRACKED . 'campaign-combos-vector.json');
        $before['configuration']['synthesis'][] = 'units';
        self::assertStringContainsString('le format 3.5', implode("\n", self::violations($before)));
    }

    /** @param \Closure(array<string, mixed>): array<string, mixed> $break changes the row of the opponent */
    #[DataProvider('broken')]
    public function testACountTheirPowerDoesNotAllowIsRefused(\Closure $break, string $said): void
    {
        $vector = self::vector();
        $opponent = &$vector['synthesis']['opponents'][0];
        $opponent = $break($opponent);

        self::assertStringContainsString($said, implode("\n", self::violations($vector)));
    }

    /** @return iterable<string, array{\Closure, string}> */
    public static function broken(): iterable
    {
        $turn = static fn (string $key, int $sum): \Closure => static function (array $opponent) use ($key, $sum): array {
            $ends = &$opponent['values'][0]['deck']['ownTurnEnd'];
            $ends[3][$key] = ['sum' => $sum, 'squares' => $sum * $sum];

            return $opponent;
        };
        $line = static fn (array $change): \Closure => static fn (array $opponent): array => array_replace_recursive(
            $opponent,
            ['first' => ['combos' => ['deck' => ['counters' => ['lines' => [$change]]]]]],
        );

        yield 'more steals than its Units make' => [$turn('possibleSteals', 9), 'ces Units et cette Power ne font pas'];
        yield 'power without a steal' => [$turn('possibleSteals', 0), 'ces Units et cette Power ne font pas'];
        yield 'squares nothing makes' => [
            static function (array $opponent): array {
                $opponent['values'][0]['deck']['ownTurnEnd'][3]['attackUnits']['squares'] = 1;

                return $opponent;
            },
            'aucun relevé entier',
        ];
        yield 'more steals removed than power taken' => [
            $line(['stealsRemoved' => ['total' => 7]]),
            'plus de vols retirés que de Power prise',
        ];
        yield 'more in the wins than in all' => [$line(['unitsRemoved' => ['inWins' => 2]]), 'plus dans les victoires'];
    }

    /** @param list<string> $parts */
    #[TestWith([['values', 'units'], true])]
    #[TestWith([['units', 'combos'], true])]
    #[TestWith([['measures', 'units'], false])]
    public function testTheyAreAskedWithTheValuesOrTheChains(array $parts, bool $valid): void
    {
        $configuration = ['synthesis' => $parts] + self::vector()['configuration'];
        $refused = CampaignProvider::on(new MockHttpClient())->violations($configuration);

        self::assertSame($valid ? [] : ['$.synthesis'], array_column($refused, 'path'));
    }

    /** ADR 0911: a minor version, what was written before is valid. */
    #[TestWith(['campaign-combos-vector.json', '3.0'])]
    #[TestWith(['campaign-counters-vector.json', '3.2'])]
    #[TestWith(['campaign-rival-plays-vector.json', '3.3'])]
    #[TestWith(['campaign-named-plays-vector.json', '3.4'])]
    public function testASynthesisWrittenBeforeIsStillValid(string $file, string $format): void
    {
        $before = self::json(self::TRACKED . $file);

        self::assertSame($format, $before['synthesis']['format']);
        self::assertSame([], self::violations($before));
    }

    /** What a comparison of two campaigns reads. */
    public function testEveryCountHasItsPath(): void
    {
        $paths = array_keys(SynthesisRows::counts(self::vector()['synthesis']));

        foreach (['possibleSteals.sum', 'stealsGained.total', 'unitsRemoved.inWins'] as $end) {
            self::assertNotSame([], array_filter($paths, static fn (string $path): bool => str_ends_with($path, $end)), $end);
        }
    }

    /**
     * Of the studied deck, which plays first in the example: the rival's turn read is the one of the same number.
     *
     * @param array<string, mixed> $game
     *
     * @return array<string, int>
     */
    private static function window(array $game, int $start, int $end): array
    {
        $gained = static function (string $side, string $key) use ($game, $start, $end): int {
            $turns = array_column($game[$side]['turns'], $key);
            $at = static fn (int $turn): int => $turn < 1 ? 0 : $turns[min($turn, \count($turns)) - 1];

            return $at($end) - $at($start - 1);
        };

        return [
            'unitsGained' => $gained('deck', 'attackUnits'),
            'rivalUnitsGained' => $gained('opponent', 'attackUnits'),
            'stealsGained' => $gained('deck', 'possibleSteals'),
            'rivalStealsGained' => $gained('opponent', 'possibleSteals'),
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, array{total: int, inWins: int}>
     */
    private static function gains(array $row): array
    {
        return array_intersect_key($row, array_flip(SynthesisUnits::CHAIN));
    }

    /**
     * @param array<string, int> $turn
     *
     * @return array<string, int>
     */
    private static function sorted(array $turn): array
    {
        ksort($turn);

        return $turn;
    }

    /**
     * @param array<string, mixed> $vector
     *
     * @return list<string>
     */
    private static function violations(array $vector): array
    {
        $guard = new CyberpunkCampaignSynthesis(new CyberpunkJsonSchemaValidator());

        return array_map(
            static fn (array $fault): string => $fault['path'] . ' ' . $fault['message'],
            $guard->violations($vector['synthesis'], $vector['configuration']),
        );
    }

    /** @return array<string, mixed> */
    private static function vector(): array
    {
        return self::json(self::TRACKED . 'campaign-units-vector.json');
    }

    /** @return array<string, mixed> */
    private static function json(string $file): array
    {
        return json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);
    }
}
