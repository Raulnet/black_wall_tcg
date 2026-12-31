<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **The example of the journeys of a seat, at `3.6`** (cyberpunk E18/1.1, `document/playbook/README.md#parcours`):
 * `journeys-example.json` is held to the schema of a synthesis, to the tracked library its named plays come from, and
 * to the facts of its three games, from which {@see JourneysOfGames} derives it again. What the engine counts of
 * them is held by {@see JourneysPlayedTest}.
 */
final class JourneysExampleTest extends TestCase
{
    private const string PLUGIN = __DIR__.'/../../../../src/Plugin/CyberpunkTCG/';

    private const string TRACKED = __DIR__.'/../../../../native/cyberpunk/tests/';

    public function testTheSchemaTakesASynthesisThatCarriesIt(): void
    {
        self::assertSame([], CyberpunkJsonSchema::unsupportedKeywords(self::schema('CampaignSynthesis')));
        self::assertSame([], self::refusals(self::example()['deck']));
    }

    /** What was written before it holds still: the key is optional, and `3.5` is still a format. */
    #[DataProvider('older')]
    public function testASynthesisWithoutItIsStillTaken(string $vector): void
    {
        $synthesis = self::json(self::TRACKED.$vector)['synthesis'];

        self::assertNotSame('3.6', $synthesis['format']);
        self::assertSame([], self::faults($synthesis));
    }

    /** @return iterable<string, array{string}> */
    public static function older(): iterable
    {
        $names = ['', 'combos-', 'starts-', 'counters-', 'rival-plays-', 'named-plays-', 'units-', 'search-'];
        foreach ($names as $name) {
            yield 'campaign-'.$name.'vector' => ['campaign-'.$name.'vector.json'];
        }
    }

    /** @param callable(array<string, mixed>): array<string, mixed> $break */
    #[DataProvider('broken')]
    public function testTheSchemaRefusesAnotherForm(callable $break): void
    {
        self::assertNotSame([], self::refusals($break(self::example()['deck'])));
    }

    /** @return iterable<string, array{callable(array<string, mixed>): array<string, mixed>}> */
    public static function broken(): iterable
    {
        $row = static fn (callable $change): array => [static function (array $journeys) use ($change): array {
            $change($journeys['rows'][0]);

            return $journeys;
        }];

        yield 'a journey without a step' => $row(static function (array &$row): void {
            $row['steps'] = [];
        });
        yield 'a journey no game played' => $row(static function (array &$row): void {
            $row['games'] = 0;
        });
        yield 'a step without its intention' => $row(static function (array &$row): void {
            unset($row['steps'][0]['intention']);
        });
        yield 'a step that is a play' => $row(static function (array &$row): void {
            $row['steps'][0]['links'] = [];
        });
        yield 'a card twice in a pool' => $row(static function (array &$row): void {
            $row['steps'][0]['pool'][] = $row['steps'][0]['pool'][0];
        });
        yield 'a fourth issue' => $row(static function (array &$row): void {
            $row['break'] = $row['gameOver'];
        });
        yield 'an issue that is missing' => $row(static function (array &$row): void {
            unset($row['interrupted']);
        });
        yield 'no count of the games without a journey' => [static function (array $journeys): array {
            unset($journeys['none']);

            return $journeys;
        }];
    }

    /** The validator follows no reference to another file: what the synthesis copies of the index stays the same. */
    public function testItsCopiesAreThoseOfTheIndexOfThePlays(): void
    {
        foreach (['Pool', 'Intention'] as $copied) {
            self::assertSame(
                self::schema('PlayIndex')['$defs'][$copied],
                self::schema('CampaignSynthesis')['$defs'][$copied],
            );
        }
    }

    /** Whole pools of the tracked library, each play with the intention the index writes of it. */
    public function testItsNamedPlaysAreWholePoolsOfTheLibrary(): void
    {
        $example = self::example();
        $pools = array_unique(array_map(self::pool(...), $example['plays']), \SORT_REGULAR);
        $plays = [];
        foreach (self::json(self::PLUGIN.'Resources/Plays/library.json')['plays'] as $play) {
            if (\in_array(self::pool($play), $pools, true)) {
                $plays[] = ['cards' => $play['cards'], 'links' => $play['links']]
                    + ['intention' => array_intersect_key($play, ['categories' => 0, 'counters' => 0])];
            }
        }

        self::assertCount(7, $pools);
        self::assertSame($plays, $example['plays'], 'La bibliothèque a été redérivée : journeys-example.json et '
            .'`document/playbook/README.md#exemple-parcours` sont à refaire depuis elle.');
        self::assertSame([26, 26], [$example['deck']['named'], $example['opponent']['named']]);
    }

    public function testItIsWhatItsThreeGamesSay(): void
    {
        $example = self::example();
        $acts = array_column(self::json(self::PLUGIN.'document/engine/counters-example.json')['games'], null, 'rank');
        $games = array_filter(
            self::json(self::PLUGIN.'document/engine/chains-example.json')['games'],
            static fn (array $game): bool => \in_array($game['rank'], $example['ranks'], true),
        );
        self::assertCount(3, $games);

        foreach (['deck', 'opponent'] as $seat) {
            $told = new JourneysOfGames($example['plays'], $seat);
            foreach ($games as $game) {
                $told->add($game, $acts[$game['rank']][$seat]['acts']);
            }
            self::assertLessThanOrEqual($example['limit'], \count($told->rows()));
            self::assertEquals($example[$seat], [
                'named' => \count($example['plays']),
                'none' => $told->none(),
                'rows' => $told->rows(),
                'others' => [],
            ]);
        }
    }

    /** What the document says a reader may rely on, held on the example. */
    public function testItsCountsAddUp(): void
    {
        $rows = self::example()['deck']['rows'];
        $first = 0;
        foreach ($rows as $row) {
            $first += 1 === \count($row['steps']) ? $row['games'] : 0;
            self::assertSame($row['games'], array_sum(array_column($row['followed'], 'games'))
                + $row['interrupted']['games'] + $row['gameOver']['games']);
        }

        self::assertCount(7, $rows);
        self::assertSame(3, $first + self::example()['deck']['none']['games']);
        $lengths = array_map(static fn (array $row): int => \count($row['steps']), $rows);
        self::assertSame([1, 2, 3, 4, 5, 1, 2], $lengths);
        self::assertSame([[0, 3], 34], [$rows[5]['examples'], $rows[5]['value']['total']]);
    }

    /**
     * @param array<string, mixed> $play
     *
     * @return list<string>
     */
    private static function pool(array $play): array
    {
        $cards = array_values(array_unique($play['cards']));
        sort($cards, \SORT_STRING);

        return $cards;
    }

    /**
     * @param array<string, mixed> $journeys
     *
     * @return list<array<string, mixed>> what the schema refuses of a synthesis whose first position carries them
     */
    private static function refusals(array $journeys): array
    {
        $synthesis = self::json(self::TRACKED.'campaign-counters-vector.json')['synthesis'];
        $synthesis['format'] = '3.6';
        $synthesis['opponents'][0]['first']['combos']['deck']['journeys'] = $journeys;
        $synthesis['opponents'][0]['first']['combos']['opponent']['journeys'] = self::example()['opponent'];

        return self::faults($synthesis);
    }

    /**
     * @param array<string, mixed> $synthesis
     *
     * @return list<array<string, mixed>>
     */
    private static function faults(array $synthesis): array
    {
        return (new CyberpunkJsonSchemaValidator())->validate($synthesis, self::schema('CampaignSynthesis'));
    }

    /** @return array<string, mixed> */
    private static function example(): array
    {
        return self::json(self::PLUGIN.'document/playbook/journeys-example.json');
    }

    /** @return array<string, mixed> */
    private static function schema(string $name): array
    {
        return self::json(self::PLUGIN.'Resources/Schema/'.$name.'.schema.json');
    }

    /** @return array<string, mixed> */
    private static function json(string $file): array
    {
        return json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);
    }
}
