<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Playbook\DeckPlaybook;
use App\Plugin\CyberpunkTCG\Playbook\PlaybookGuard;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **The example of the game plans of a list, at `2.1`** (cyberpunk E18/1.3, `document/playbook/README.md#plan`):
 * `plans-example.json` is held to the schema of a playbook, to the facts of its games, from which {@see PlansOfJourneys}
 * derives its plans again, and to the short campaign its start comes from. Nothing derives them before E18/3.1.
 */
final class PlansExampleTest extends TestCase
{
    private const string PLUGIN = __DIR__.'/../../../../src/Plugin/CyberpunkTCG/';

    public function testTheSchemaTakesAPlaybookThatCarriesIt(): void
    {
        self::assertSame([], CyberpunkJsonSchema::unsupportedKeywords(self::schema('Playbook')));
        self::assertSame([], self::faults(self::book()));
    }

    /** What the document says of the version: added at the end, no key required, and the guard of E17 still reads it. */
    public function testItOnlyAdds(): void
    {
        $schema = self::schema('Playbook');
        // What a later version adds comes after.
        self::assertSame(['2.0', '2.1'], \array_slice($schema['properties']['format']['enum'], 0, 2));
        $names = array_keys($schema['properties']);
        self::assertSame([...$schema['required'], 'plans'], \array_slice($names, 0, \count($schema['required']) + 1));
        self::assertNotContains('heldDrifts', $schema['$defs']['Outcomes']['required']);

        $book = self::book();
        $book['fingerprint'] = DeckPlaybook::fingerprint($book);
        $library = self::json('document/playbook/playbook-example-library.json');
        self::assertSame([], iterator_to_array(PlaybookGuard::violations($book, $library)));
    }

    /** The ten playbooks of the book, and the example of E17: none has a plan, and each is taken as it is. */
    public function testAPlaybookWithoutAPlanIsStillTaken(): void
    {
        $files = glob(self::PLUGIN.'Resources/Decks/*.playbook.json') ?: [];
        self::assertCount(10, $files);
        foreach ([...$files, self::PLUGIN.'document/playbook/playbook-example.json'] as $file) {
            $book = json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);
            if (!isset($book['plans'])) {
                self::assertSame([], self::faults($book), $file);
            }
        }
        $book = self::json('document/playbook/playbook-example.json');
        self::assertSame(['2.0', false], [$book['format'], isset($book['plans'])]);
    }

    /** @param \Closure(array<string, mixed>): array<string, mixed> $break */
    #[DataProvider('broken')]
    public function testTheSchemaRefusesAnotherForm(\Closure $break): void
    {
        self::assertNotSame([], self::faults($break(self::book())));
    }

    /** @return iterable<string, array{\Closure}> */
    public static function broken(): iterable
    {
        $plan = static fn (callable $change): array => [static function (array $book) use ($change): array {
            $change($book['plans']['matchups'][0]['first']['plans'][0]);

            return $book;
        }];

        yield 'an unwritten position with a number' => [static function (array $book): array {
            $book['plans']['generalist']['second']['games'] = 0;

            return $book;
        }];
        yield 'no generalist plan' => [static function (array $book): array {
            unset($book['plans']['generalist']);

            return $book;
        }];
        yield 'a plan without a step' => $plan(static function (array &$plan): void {
            $plan['steps'] = [];
        });
        yield 'a plan without its provenance' => $plan(static function (array &$plan): void {
            $plan['campaigns'] = [];
        });
        yield 'a plan no game played' => $plan(static function (array &$plan): void {
            $plan['games'] = 0;
        });
        yield 'a step without the turn it starts at' => $plan(static function (array &$plan): void {
            unset($plan['steps'][0]['startTurn']);
        });
        yield 'a step that is a play' => $plan(static function (array &$plan): void {
            $plan['steps'][0]['links'] = [];
        });
        yield 'a line of a single step' => $plan(static function (array &$plan): void {
            $plan['line'] = [$plan['line'][0]];
        });
        yield 'a DRIFT of no game' => $plan(static function (array &$plan): void {
            $plan['outcomes']['drifts'][] = $plan['line'][1] + $plan['outcomes']['held'];
            $plan['outcomes']['drifts'][0]['games'] = 0;
        });
        yield 'one of the two facts after a BREAK alone' => $plan(static function (array &$plan): void {
            unset($plan['outcomes']['break']['after']['rejoined']);
        });
        yield 'a game that is over, and what followed it' => $plan(static function (array &$plan): void {
            $plan['outcomes']['gameOver']['after'] = $plan['outcomes']['break']['after'];
        });
        yield 'a held DRIFT without what the rival played' => [static function (array $book): array {
            foreach ($book['starts'] as $rank => $start) {
                foreach ($start['matchups'] as $at => $answers) {
                    if (isset($answers['second']['outcomes']['heldDrifts'][0])) {
                        unset($book['starts'][$rank]['matchups'][$at]['second']['outcomes']['heldDrifts'][0]['counter']);
                    }
                }
            }

            return $book;
        }];
    }

    /** The validator follows no reference to another file: what the playbook copies stays the same. */
    public function testItsCopiesAreThoseOfTheirSources(): void
    {
        [$playbook, $synthesis] = [self::schema('Playbook')['$defs'], self::schema('CampaignSynthesis')['$defs']];
        foreach (['Pool', 'Intention'] as $copied) {
            self::assertSame(self::schema('PlayIndex')['$defs'][$copied], $playbook[$copied]);
        }
        // What follows a BREAK is the one of a synthesis, and a mark no synthesis can know.
        foreach (['After', 'OpenedStep', 'Rejoined', 'BreakGap', 'Bridge', 'BridgeCard'] as $copied) {
            self::assertSame($synthesis[$copied]['required'], $playbook[$copied]['required'], $copied);
            self::assertSame(
                array_keys($synthesis[$copied]['properties']),
                array_values(array_diff(array_keys($playbook[$copied]['properties']), ['onLine'])),
                $copied,
            );
        }
    }

    public function testItsPlansAreWhatItsGamesSay(): void
    {
        $plans = self::example()['plans'];
        $told = self::told();
        $unwritten = ['answer' => 'unwritten'];

        self::assertSame(\count(self::named()), $plans['named']);
        self::assertSame(['bbg', 'rrg'], array_column($plans['matchups'], 'signature'));
        foreach ($plans['matchups'] as $matchup) {
            $of = array_values(array_filter(
                $told,
                static fn (array $one): bool => $matchup['signature'] === $one['signature'],
            ));
            self::assertNotSame([], $of);
            self::assertEquals(PlansOfJourneys::of($of), $matchup['first'], $matchup['signature']);
            self::assertSame($unwritten, $matchup['second']);
        }
        self::assertNotSame([], $told);
        self::assertEquals(PlansOfJourneys::of($told, true), $plans['generalist']['first']);
        self::assertSame($unwritten, $plans['generalist']['second']);
    }

    /** What the document says a reader may rely on, held on the example. */
    public function testItsCountsAddUp(): void
    {
        $plans = self::example()['plans'];
        foreach ([...array_column($plans['matchups'], 'first'), $plans['generalist']['first']] as $answer) {
            $names = array_map(static fn (array $plan): string => PlansOfJourneys::name($plan['steps']), $answer['plans']);
            $alone = array_filter($answer['plans'], static fn (array $plan): bool => 1 === \count($plan['steps']));
            self::assertSame($answer['games'], $answer['none']['games'] + array_sum(array_column($alone, 'games')));
            $values = array_column(array_column($answer['plans'], 'value'), 'total');
            $sorted = $values;
            rsort($sorted);
            self::assertSame($sorted, $values);
            foreach ($answer['plans'] as $plan) {
                $outcomes = $plan['outcomes'];
                $issues = [...$outcomes['drifts'], $outcomes['break'], $outcomes['gameOver']];
                $issues[] = $outcomes['held'] ?? ['games' => 0, 'wins' => 0];
                foreach (['games', 'wins'] as $count) {
                    self::assertSame($plan[$count], array_sum(array_column($issues, $count)));
                }
                self::assertSame(null === $plan['line'], null === $outcomes['held']);
                if (null !== $plan['line']) {
                    self::assertContains(PlansOfJourneys::name($plan['line']), $names);
                }
                // The start of a plan is a plan too: its own DRIFTs are read there.
                if (\count($plan['steps']) > 1) {
                    self::assertContains(PlansOfJourneys::name(\array_slice($plan['steps'], 0, -1)), $names);
                }
            }
        }
    }

    /** The cases of the table of the document (`#exemple-plan`), one by one. */
    public function testItsCasesAreThoseOfTheDocument(): void
    {
        $plans = self::example()['plans'];
        [$bbg, $rrg, $all] = [...array_column($plans['matchups'], 'first'), $plans['generalist']['first']];
        $second = static fn (array $plan): array => $plan['line'][1]['pool'];
        $meredith = ['meredith-stout-stone-cold-corpo', 'zetatech-faceplate'];
        $dexter = ['dexter-deshawn-one-last-chance', 'live-with-the-aftermath'];

        self::assertSame([[57, 19, -9], [0, -5], [57, 19, -14]], array_map(static fn (array $answer): array
            => array_column(array_column($answer['plans'], 'value'), 'total'), [$bbg, $rrg, $all]));
        self::assertSame([4, 2, 6], [$bbg['games'], $rrg['games'], $all['games']]);
        // The line changes with the opponent.
        self::assertSame([$meredith, $dexter, $meredith], array_map($second, array_column(array_map(
            static fn (array $answer): array => [$answer['plans'][0]],
            [$bbg, $rrg, $all],
        ), 0)));
        // What the line is against `rrg` is a DRIFT of the generalist plan.
        self::assertSame([], $bbg['plans'][0]['outcomes']['drifts']);
        self::assertSame([$dexter], array_column($all['plans'][0]['outcomes']['drifts'], 'pool'));
        // The same late step is a new plan against one, a return on the line against the other.
        $opened = static fn (array $answer): array => $answer['plans'][0]['outcomes']['break']['after']['opened'][0];
        self::assertSame([$dexter, $dexter], [$opened($bbg)['pool'], $opened($rrg)['pool']]);
        self::assertSame([false, true], [isset($opened($bbg)['onLine']), isset($opened($rrg)['onLine'])]);
        // Three games of four broke it against `bbg`: one opened a plan, two rejoined the old one.
        $after = $bbg['plans'][0]['outcomes']['break']['after'];
        self::assertSame([3, 2, 1], [
            $bbg['plans'][0]['outcomes']['break']['games'],
            $after['notOpened']['games'],
            $after['notRejoined']['games'],
        ]);
        self::assertSame(['start', 'left'], array_column($after['rejoined'], 'from'));
        self::assertSame(['bbg', 'rrg'], $all['plans'][0]['signatures']);
        self::assertSame(['bbg'], $all['plans'][1]['signatures']);
    }

    /**
     * The start whose DRIFT the line always followed, from the short campaign of E17: what E17 writes of it, and the key it
     * lacks. With it, every game of the start has what the rival played.
     */
    public function testTheHeldDriftIsTheOneE17LosesTheReplyOf(): void
    {
        $example = self::example()['start'];
        $answer = $example['answer'];
        $written = ShortCampaign::answer(
            self::json('document/playbook/playbook-example.json'),
            'starts',
            $example['cards'][0],
            $example['signature'],
            $example['position'],
        );
        $held = $answer['outcomes']['heldDrifts'];
        unset($answer['outcomes']['heldDrifts']);
        self::assertNotNull($written);
        self::assertSame($written, $answer);

        $replies = static fn (array $outcomes): int => array_sum(array_column(array_column([
            $outcomes['held'], ...$outcomes['drifts'], $outcomes['break'], $outcomes['gameOver'],
        ], 'counter'), 'games'));
        self::assertSame([2, 1, 1], [$answer['games'], $replies($answer['outcomes']), \count($held)]);
        self::assertSame($answer['games'], $replies($answer['outcomes']) + $held[0]['counter']['games']);

        $followed = [];
        $campaign = json_decode((string) file_get_contents(__DIR__.'/short-campaign.json'), true, 512, \JSON_THROW_ON_ERROR);
        foreach ($campaign['synthesis']['opponents'] as $opponent) {
            foreach ($opponent[$example['position']]['combos']['deck']['chains']['starts'] as $start) {
                if ($example['signature'] === $opponent['signature'] && $example['cards'] === $start['cards']) {
                    $followed = array_column($start['followed'], null, 'card')[$held[0]['card']];
                }
            }
        }
        self::assertNotSame([], $followed);
        // The card of the line came afterwards in all of its games.
        $line = $answer['line']['cards'][1];
        self::assertContains($followed['games'], array_column(array_filter(
            $followed['then'],
            static fn (array $then): bool => $line === $then['card'],
        ), 'games'));
        self::assertEquals([
            'links' => $followed['links'],
            'counter' => ['games' => $followed['games']] + $followed['counter'],
        ] + array_intersect_key($followed, ['card' => 0, 'games' => 0, 'wins' => 0, 'value' => 0]), $held[0]);
    }

    /** @return list<array{campaign: string, signature: string, journeys: array<string, mixed>}> */
    private static function told(): array
    {
        $games = self::games();
        $told = [];
        foreach (self::example()['campaigns'] as $campaign) {
            foreach ($campaign['games'] as $signature => $ranks) {
                $told[] = [
                    'campaign' => $campaign['id'],
                    'signature' => $signature,
                    'journeys' => self::journeys(array_map(static fn (int $rank): array => $games[$rank], $ranks)),
                ];
            }
        }

        return $told;
    }

    /**
     * @param array<array{game: array<string, mixed>, acts: list<array<string, mixed>>}> $games
     *
     * @return array<string, mixed> as a synthesis at `3.7` writes them
     */
    private static function journeys(array $games): array
    {
        $told = new JourneysOfGames(self::named(), 'deck');
        $after = [];
        foreach ($games as ['game' => $game, 'acts' => $acts]) {
            $told->add($game, $acts);
            $steps = array_column($told->steps($game, $acts), 'step');
            foreach (array_keys($steps) as $last) {
                $name = PlansOfJourneys::name(\array_slice($steps, 0, $last + 1));
                $after[$name] ??= new AfterABreak($told, 'deck');
                $after[$name]->addJourney($game, $acts, $last + 1);
            }
        }

        return ['none' => $told->none(), 'others' => [], 'rows' => array_map(static fn (array $row): array
            => ['interrupted' => $after[PlansOfJourneys::name($row['steps'])]->interrupted()] + $row, $told->rows())];
    }

    /** @return array<int, array{game: array<string, mixed>, acts: list<array<string, mixed>>}> by rank */
    private static function games(): array
    {
        $acts = array_column(self::json('document/engine/counters-example.json')['games'], null, 'rank');
        $games = [];
        foreach (self::json('document/engine/chains-example.json')['games'] as $game) {
            $games[$game['rank']] = ['game' => $game, 'acts' => $acts[$game['rank']]['deck']['acts'] ?? []];
        }
        $built = [self::json('document/playbook/after-a-break-example.json')['built'], ...self::example()['built']];
        foreach ($built as $game) {
            $games[$game['rank']] = ['game' => $game, 'acts' => []];
        }

        return $games;
    }

    /** @return list<array<string, mixed>> the plays named, those of the example of what follows a BREAK */
    private static function named(): array
    {
        return self::json('document/playbook/after-a-break-example.json')['plays'];
    }

    /** @return array<string, mixed> the playbook of the example of E17, with these plans and this start */
    private static function book(): array
    {
        $book = self::json('document/playbook/playbook-example.json');
        $example = self::example();
        $book['format'] = '2.1';
        $book['plans'] = $example['plans'];
        $placed = 0;
        foreach ($book['starts'] as $rank => $start) {
            foreach ($start['matchups'] as $at => $answers) {
                if ($example['start']['cards'] === $start['cards'] && $example['start']['signature'] === $answers['signature']) {
                    $book['starts'][$rank]['matchups'][$at][$example['start']['position']] = $example['start']['answer'];
                    ++$placed;
                }
            }
        }
        self::assertSame(1, $placed);

        return $book;
    }

    /**
     * @param array<string, mixed> $book
     *
     * @return list<array<string, string>>
     */
    private static function faults(array $book): array
    {
        return (new CyberpunkJsonSchemaValidator())->validate($book, self::schema('Playbook'));
    }

    /** @return array<string, mixed> */
    private static function example(): array
    {
        return self::json('document/playbook/plans-example.json');
    }

    /** @return array<string, mixed> */
    private static function schema(string $name): array
    {
        return self::json('Resources/Schema/'.$name.'.schema.json');
    }

    /** @return array<string, mixed> */
    private static function json(string $file): array
    {
        return json_decode((string) file_get_contents(self::PLUGIN.$file), true, 512, \JSON_THROW_ON_ERROR);
    }
}
