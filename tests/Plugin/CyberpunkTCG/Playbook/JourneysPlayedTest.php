<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignSynthesis;
use App\Plugin\CyberpunkTCG\Simulation\NamedPlays;
use App\Tests\Plugin\CyberpunkTCG\Simulation\CampaignProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;

/**
 * **The journeys the engine counted** (cyberpunk E18/2.1, `document/playbook/README.md#parcours`):
 * `campaign-journeys-vector.json`, those of the three games read by hand in `journeys-example.json`, then the campaign of the
 * first two, which names the same plays, some with their line and the others for the journeys alone.
 */
final class JourneysPlayedTest extends TestCase
{
    private const string DOCUMENT = __DIR__.'/../../../../src/Plugin/CyberpunkTCG/document/';

    private const string TRACKED = __DIR__.'/../../../../native/cyberpunk/tests/';

    public function testTheEngineTellsTheExample(): void
    {
        $example = self::json(self::DOCUMENT.'playbook/journeys-example.json');
        $vector = self::vector();

        self::assertSame($example['plays'], self::json(self::TRACKED.'campaign-journeys-plays.json')['plays']);
        self::assertEquals($example['deck'], $vector['deck']);
        self::assertEquals($example['opponent'], $vector['opponent']);
    }

    /** The two games of the campaign, whatever key named each play. */
    public function testItsCampaignSaysWhatTheFactsOfItsGamesSay(): void
    {
        $vector = self::vector();
        // The engine wrote the keys of a link in the order of the bytes.
        $link = static fn (array $of): array => ['from' => $of['from'], 'to' => $of['to'], 'form' => $of['form']];
        $plays = array_map(
            static fn (array $play): array => ['links' => array_map($link, $play['links'])] + $play,
            NamedPlays::all($vector['configuration']),
        );
        self::assertGreaterThan(1, \count($vector['configuration'][NamedPlays::KEY]));
        self::assertGreaterThan(1, \count($vector['configuration'][NamedPlays::JOURNEY_KEY]));
        $acts = array_column(self::json(self::DOCUMENT.'engine/counters-example.json')['games'], null, 'rank');
        foreach (['deck', 'opponent'] as $seat) {
            $told = new JourneysOfGames($plays, $seat);
            foreach (self::json(self::DOCUMENT.'engine/chains-example.json')['games'] as $game) {
                if ($game['counted']) {
                    $told->add($game, $acts[$game['rank']][$seat]['acts']);
                }
            }
            $counted = $vector['synthesis']['opponents'][0]['first']['combos'][$seat]['journeys'];

            self::assertEquals(
                ['named' => 35, 'none' => $told->none(), 'rows' => $told->rows(), 'others' => []],
                $counted,
            );
        }
    }

    public function testItsConfigurationAndItsSynthesisHold(): void
    {
        $vector = self::vector();

        self::assertSame('3.6', $vector['synthesis']['format']);
        self::assertSame([], CampaignProvider::on(new MockHttpClient())->violations($vector['configuration']));
        self::assertSame([], self::violations($vector));
    }

    /** @param \Closure(array<string, mixed>): array<string, mixed> $break changes the vector */
    #[DataProvider('broken')]
    public function testABrokenSynthesisIsRefused(\Closure $break, string $said): void
    {
        self::assertStringContainsString($said, implode("\n", self::violations($break(self::vector()))));
    }

    /** @return iterable<string, array{\Closure, string}> */
    public static function broken(): iterable
    {
        $journeys = static fn (\Closure $of): \Closure => static function (array $vector) use ($of): array {
            $told = &$vector['synthesis']['opponents'][0]['first']['combos']['deck']['journeys'];
            $told = $of($told);

            return $vector;
        };
        $row = static fn (int $rank, array $change): \Closure => $journeys(static function (array $told) use ($rank, $change): array {
            $told['rows'][$rank] = $change + $told['rows'][$rank];

            return $told;
        });

        yield 'not asked' => [static function (array $vector): array {
            $vector['configuration']['synthesis'] = ['combos', 'counters'];

            return $vector;
        }, 'compté sans être demandé'];
        yield 'another format' => [static function (array $vector): array {
            $vector['synthesis']['format'] = '3.4';

            return $vector;
        }, 'le format 3.6'];
        yield 'missing on one seat' => [static function (array $vector): array {
            unset($vector['synthesis']['opponents'][0]['first']['combos']['opponent']['journeys']);

            return $vector;
        }, 'opponent.journeys demandé, pas compté'];
        yield 'another number of plays' => [
            $journeys(static fn (array $told): array => ['named' => 34] + $told),
            '34, la configuration en nomme 35',
        ];
        yield 'a step nothing names' => [$journeys(static function (array $told): array {
            $told['rows'][0]['steps'][0]['intention'] = null;

            return $told;
        }), 'un pas qu\'aucun play nommé ne fait'];
        yield 'a start is missing' => [$journeys(static function (array $told): array {
            unset($told['rows'][1]);

            return ['rows' => array_values($told['rows'])] + $told;
        }), 'son début manque'];
        yield 'a game is lost' => [
            $journeys(static fn (array $told): array => ['none' => ['games' => 1, 'wins' => 0]] + $told),
            'la position en a',
        ];
        yield 'an issue is lost' => [$row(0, ['followed' => []]), 'ses issues ne font pas'];
        yield 'an example too many' => [$row(0, ['examples' => [0, 1]]), 'pas ses trois premiers rangs'];
        yield 'rows out of order' => [
            $journeys(static fn (array $told): array => ['rows' => array_reverse($told['rows'])] + $told),
            'ne suit pas la précédente',
        ];
        yield 'one put aside while a place is left' => [
            $journeys(static fn (array $told): array => [
                'others' => [['length' => 2, 'distinct' => 1, 'plays' => 1, 'value' => 0]],
            ] + $told),
            'alors qu\'il reste des places',
        ];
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
            static fn (array $fault): string => $fault['path'].' '.$fault['message'],
            $guard->violations($vector['synthesis'], $vector['configuration']),
        );
    }

    /** @return array<string, mixed> */
    private static function vector(): array
    {
        return self::json(self::TRACKED.'campaign-journeys-vector.json');
    }

    /** @return array<string, mixed> */
    private static function json(string $file): array
    {
        return json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);
    }
}
