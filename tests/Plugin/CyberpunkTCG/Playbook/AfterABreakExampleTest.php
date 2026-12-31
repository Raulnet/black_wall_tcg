<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **The example of what follows a BREAK, at `3.7`** (cyberpunk E18/1.2, `document/playbook/README.md#suite-break`):
 * `after-a-break-example.json` is held to the schema of a synthesis, to the tracked library, and to the facts of its
 * three real games and of the one written by hand, from which {@see AfterABreak} derives it again.
 * {@see AfterABreakPlayedTest} holds the engine to it.
 */
final class AfterABreakExampleTest extends TestCase
{
    private const string PLUGIN = __DIR__.'/../../../../src/Plugin/CyberpunkTCG/';

    private const string TRACKED = __DIR__.'/../../../../native/cyberpunk/tests/';

    public function testTheSchemaTakesASynthesisThatCarriesIt(): void
    {
        self::assertSame([], CyberpunkJsonSchema::unsupportedKeywords(self::schema()));
        self::assertSame([], self::refusals(self::example()));
    }

    /** What was written before it holds still: without `after`, `3.6` and what came before are taken as they were. */
    public function testASynthesisWithoutItIsStillTaken(): void
    {
        $synthesis = self::json(self::TRACKED.'campaign-counters-vector.json')['synthesis'];
        $synthesis['format'] = '3.6';
        $journeys = self::json(self::PLUGIN.'document/playbook/journeys-example.json')['deck'];
        $synthesis['opponents'][0]['first']['combos']['deck']['journeys'] = $journeys;
        self::assertSame([], self::faults($synthesis));

        $starts = self::json(self::TRACKED.'campaign-rival-plays-vector.json')['synthesis'];
        self::assertSame('3.3', $starts['format']);
        self::assertSame([], self::faults($starts));
    }

    /** @param callable(array<string, mixed>): array<string, mixed> $break */
    #[DataProvider('broken')]
    public function testTheSchemaRefusesAnotherForm(callable $break): void
    {
        self::assertNotSame([], self::refusals($break(self::example())));
    }

    /** @return iterable<string, array{callable(array<string, mixed>): array<string, mixed>}> */
    public static function broken(): iterable
    {
        $after = static fn (callable $change): array => [static function (array $example) use ($change): array {
            $change($example['deck']['rows'][0]['interrupted']['after']);

            return $example;
        }];

        yield 'one of the two facts alone' => $after(static function (array &$after): void {
            unset($after['rejoined']);
        });
        yield 'no count of the games that opened nothing' => $after(static function (array &$after): void {
            unset($after['notOpened']);
        });
        yield 'a third way back' => $after(static function (array &$after): void {
            $after['rejoined'][0]['from'] = 'middle';
        });
        yield 'a return at the turn of the BREAK' => $after(static function (array &$after): void {
            $after['rejoined'][0]['gaps'][0]['turns'] = 0;
        });
        yield 'a return without its bridge' => $after(static function (array &$after): void {
            unset($after['rejoined'][0]['bridge']);
        });
        yield 'a new plan without its intention' => $after(static function (array &$after): void {
            unset($after['opened'][0]['intention']);
        });
        yield 'a new plan no game opened' => $after(static function (array &$after): void {
            $after['opened'][0]['games'] = 0;
        });
        yield 'a game that is over, and what followed it' => [static function (array $example): array {
            $example['deck']['rows'][0]['gameOver']['after'] = $example['deck']['rows'][0]['interrupted']['after'];

            return $example;
        }];
        yield 'the same on a start' => [static function (array $example): array {
            unset($example['starts'][0]['interrupted']['after']['notRejoined']);

            return $example;
        }];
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

        self::assertCount(3, $pools);
        self::assertSame($plays, $example['plays'], 'La bibliothèque a été redérivée : after-a-break-example.json '
            .'et `document/playbook/README.md#exemple-suite` sont à refaire depuis elle.');
        self::assertSame(15, $example['deck']['named']);
    }

    public function testItIsWhatItsGamesSay(): void
    {
        $example = self::example();
        $told = new JourneysOfGames($example['plays'], 'deck');
        $after = [];
        foreach (self::games() as ['game' => $game, 'acts' => $acts]) {
            $told->add($game, $acts);
            $steps = array_column($told->steps($game, $acts), 'step');
            foreach (array_keys($steps) as $last) {
                $after[self::named(\array_slice($steps, 0, $last + 1))] ??= new AfterABreak($told, 'deck');
                $after[self::named(\array_slice($steps, 0, $last + 1))]->addJourney($game, $acts, $last + 1);
            }
        }
        $rows = array_map(
            static fn (array $row): array
                => ['interrupted' => $after[self::named($row['steps'])]->interrupted()] + $row,
            $told->rows(),
        );
        self::assertEquals($example['deck'], [
            'named' => \count($example['plays']),
            'none' => $told->none(),
            'rows' => $rows,
            'others' => [],
        ]);

        foreach ($example['starts'] as $start) {
            $sequel = new AfterABreak($told, 'deck');
            foreach (self::games() as ['game' => $game, 'acts' => $acts]) {
                $sequel->addStart($game, $acts, $start);
            }
            self::assertEquals($start['interrupted'], $sequel->interrupted(), implode(' ', $start['cards']));
        }
    }

    /** What the document says a reader may rely on, held on the example. */
    public function testItsCountsAddUp(): void
    {
        $example = self::example();
        $issues = array_column([...$example['deck']['rows'], ...$example['starts']], 'interrupted');
        foreach ($issues as $issue) {
            self::assertSame($issue['games'] > 0, isset($issue['after']));
            if (!isset($issue['after'])) {
                continue;
            }
            foreach (['opened' => 'notOpened', 'rejoined' => 'notRejoined'] as $did => $not) {
                foreach (['games', 'wins'] as $count) {
                    $rows = $issue['after'][$did];
                    self::assertSame(
                        $issue[$count],
                        array_sum(array_column($rows, $count)) + $issue['after'][$not][$count],
                    );
                    foreach ($rows as $row) {
                        self::assertSame($row[$count], array_sum(array_column($row['gaps'], $count)));
                    }
                }
            }
        }

        // The new plan of a journey is its next step: the games of the longer row that `followed` does not count.
        [$start, $longer] = $example['deck']['rows'];
        self::assertSame($longer['steps'][1]['pool'], $start['interrupted']['after']['opened'][0]['pool']);
        self::assertNotContains($longer['steps'][1]['pool'], array_column($start['followed'], 'pool'));
        self::assertSame($longer['games'], $start['interrupted']['after']['opened'][0]['games']);
    }

    /** The three cases of the contract, and the turn where both facts happen: what `#exemple-suite` tells. */
    public function testItsCasesAreThoseOfTheDocument(): void
    {
        $after = self::example()['deck']['rows'][0]['interrupted']['after'];
        self::assertSame([['turns' => 1, 'games' => 1, 'wins' => 0]], $after['opened'][0]['gaps']);
        self::assertSame(['start', 'left'], array_column($after['rejoined'], 'from'));
        [$again, $left] = $after['rejoined'];
        self::assertSame([['turns' => 2, 'games' => 1, 'wins' => 1]], $again['gaps']);
        self::assertSame('mantis-blades', $left['card']);
        self::assertSame($after['opened'][0]['gaps'], $left['gaps']);
        self::assertSame([1, 0], [$left['afterOpened']['games'], $again['afterOpened']['games']]);
        self::assertSame([-32, -23, 12], array_map(
            static fn (array $row): int => $row['value']['total'],
            [$after['opened'][0], $left, $again],
        ));
        self::assertSame(['games' => 1, 'wins' => 1], $after['notRejoined']);
    }

    /** @return list<array{game: array<string, mixed>, acts: list<array<string, mixed>>}> the real ones first */
    private static function games(): array
    {
        $example = self::example();
        $acts = array_column(self::json(self::PLUGIN.'document/engine/counters-example.json')['games'], null, 'rank');
        $games = [];
        foreach (self::json(self::PLUGIN.'document/engine/chains-example.json')['games'] as $game) {
            if (\in_array($game['rank'], $example['ranks'], true)) {
                $games[] = ['game' => $game, 'acts' => $acts[$game['rank']]['deck']['acts']];
            }
        }
        self::assertCount(3, $games);

        return [...$games, ['game' => $example['built'], 'acts' => []]];
    }

    /** @param list<array<string, mixed>> $steps */
    private static function named(array $steps): string
    {
        return implode(' > ', array_map(JourneysOfGames::name(...), $steps));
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
     * @param array<string, mixed> $example
     *
     * @return list<array<string, mixed>> what the schema refuses of a synthesis whose first position carries it
     */
    private static function refusals(array $example): array
    {
        $synthesis = self::json(self::TRACKED.'campaign-starts-vector.json')['synthesis'];
        $synthesis['format'] = '3.7';
        $seat = &$synthesis['opponents'][0]['first']['combos']['deck'];
        $seat['journeys'] = $example['deck'];
        // The example carries the interrupted games of these starts alone.
        $seat['chains']['starts'] = array_map(static fn (array $start): array => $start + [
            'games' => $start['interrupted']['games'],
            'wins' => $start['interrupted']['wins'],
            'followed' => [],
            'gameOver' => ['games' => 0, 'wins' => 0],
        ], $example['starts']);

        return self::faults($synthesis);
    }

    /**
     * @param array<string, mixed> $synthesis
     *
     * @return list<array<string, mixed>>
     */
    private static function faults(array $synthesis): array
    {
        return (new CyberpunkJsonSchemaValidator())->validate($synthesis, self::schema());
    }

    /** @return array<string, mixed> */
    private static function example(): array
    {
        return self::json(self::PLUGIN.'document/playbook/after-a-break-example.json');
    }

    /** @return array<string, mixed> */
    private static function schema(): array
    {
        return self::json(self::PLUGIN.'Resources/Schema/CampaignSynthesis.schema.json');
    }

    /** @return array<string, mixed> */
    private static function json(string $file): array
    {
        return json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);
    }
}
