<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignSynthesis;
use App\Plugin\CyberpunkTCG\Simulation\NamedPlays;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisRows;
use App\Tests\Plugin\CyberpunkTCG\Simulation\CampaignProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;

/**
 * **What the engine counted after a BREAK** (cyberpunk E18/2.2, `document/playbook/README.md#suite-break`):
 * `campaign-after-vector.json`, that of the four games of `after-a-break-example.json`, on the journeys and on every start
 * of a chain, then the campaign of the first two, which the guard reads.
 */
final class AfterABreakPlayedTest extends TestCase
{
    private const string DOCUMENT = __DIR__.'/../../../../src/Plugin/CyberpunkTCG/document/';

    private const string TRACKED = __DIR__.'/../../../../native/cyberpunk/tests/';

    public function testTheEngineTellsTheExample(): void
    {
        $example = self::json(self::DOCUMENT.'playbook/after-a-break-example.json');
        $named = self::json(self::TRACKED.'campaign-after-plays.json');
        self::assertSame($example['plays'], $named['plays']);
        self::assertSame($example['built'], $named['built']);

        $told = self::vector()['deck'];
        self::assertEquals($example['deck'], $told['journeys']);
        $starts = array_column(array_map(
            static fn (array $start): array => [self::suite($start), self::issue($start)],
            $told['starts'],
        ), 1, 0);
        foreach ($example['starts'] as $start) {
            self::assertEquals($start['interrupted'], $starts[self::suite($start)], implode(' ', $start['cards']));
        }
    }

    /** Every journey and every start of the four games, on both seats: more than what the example tells. */
    public function testItSaysWhatTheFactsOfItsGamesSay(): void
    {
        $example = self::json(self::DOCUMENT.'playbook/after-a-break-example.json');
        $games = [...self::games($example['ranks']), ['game' => $example['built'], 'acts' => []]];
        $broken = 0;
        foreach (['deck', 'opponent'] as $seat) {
            ['journeys' => $journeys, 'starts' => $starts] = self::vector()[$seat];
            $broken += self::assertSequels($example['plays'], $seat, $games, $journeys, $starts);
        }
        self::assertGreaterThan(5, $broken);
    }

    public function testItsCampaignSaysWhatTheFactsOfItsGamesSay(): void
    {
        $vector = self::vector();
        // The engine wrote the keys of a link in the order of the bytes.
        $link = static fn (array $of): array => ['from' => $of['from'], 'to' => $of['to'], 'form' => $of['form']];
        $plays = array_map(
            static fn (array $play): array => ['links' => array_map($link, $play['links'])] + $play,
            NamedPlays::all($vector['configuration']),
        );
        $broken = 0;
        foreach (['deck', 'opponent'] as $seat) {
            $of = $vector['synthesis']['opponents'][0]['first']['combos'][$seat];
            $broken += self::assertSequels($plays, $seat, self::games([0, 1]), $of['journeys'], $of['chains']['starts']);
        }
        self::assertGreaterThan(0, $broken);
    }

    public function testItsConfigurationAndItsSynthesisHold(): void
    {
        $vector = self::vector();

        self::assertSame('3.7', $vector['synthesis']['format']);
        self::assertSame([], CampaignProvider::on(new MockHttpClient())->violations($vector['configuration']));
        self::assertSame([], self::violations($vector));

        $vector['configuration']['synthesis'] = ['combos', 'after'];
        unset($vector['configuration']['plays']);
        $refused = CampaignProvider::on(new MockHttpClient())->violations($vector['configuration']);
        self::assertStringContainsString('`after` ne se demande qu\'avec `journeys`', implode(array_column($refused, 'message')));
    }

    /** Two campaigns are compared count by count: each of these has a path, that names its row. */
    public function testEachCountHasItsPath(): void
    {
        $paths = array_keys(SynthesisRows::counts(self::vector()['synthesis']));
        $after = array_filter($paths, static fn (string $path): bool => str_contains($path, '.interrupted.after.'));

        foreach (['.notOpened.games', '.opened[', '.rejoined[', '.gaps[1].games', '.bridge.cards[', '.afterOpened.wins'] as $part) {
            self::assertNotSame([], array_filter($after, static fn (string $path): bool => str_contains($path, $part)), $part);
        }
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
        // The first journey of the deck: one of the two games opened a new plan and joined the old one again.
        $after = static fn (\Closure $change): \Closure => static function (array $vector) use ($change): array {
            $change($vector['synthesis']['opponents'][0]['first']['combos']['deck']['journeys']['rows'][0]['interrupted']);

            return $vector;
        };

        yield 'not asked' => [static function (array $vector): array {
            array_pop($vector['configuration']['synthesis']);

            return $vector;
        }, 'compté sans être demandé'];
        yield 'another format' => [static function (array $vector): array {
            $vector['synthesis']['format'] = '3.6';

            return $vector;
        }, 'le format 3.7'];
        yield 'missing on a journey' => [$after(static function (array &$issue): void {
            unset($issue['after']);
        }), 'interrupted.after demandé, pas compté'];
        yield 'missing on a start' => [static function (array $vector): array {
            foreach ($vector['synthesis']['opponents'][0]['first']['combos']['deck']['chains']['starts'] as &$start) {
                unset($start['interrupted']['after']);
            }

            return $vector;
        }, 'interrupted.after demandé, pas compté'];
        yield 'a game that opened nothing is lost' => [$after(static function (array &$issue): void {
            $issue['after']['notOpened'] = ['games' => 0, 'wins' => 0];
        }), 'opened avec les parties sans lui, pas toutes les parties interrompues'];
        yield 'a return is lost' => [$after(static function (array &$issue): void {
            $issue['after']['rejoined'] = [];
        }), 'rejoined avec les parties sans lui, pas toutes les parties interrompues'];
        yield 'a gap is lost' => [$after(static function (array &$issue): void {
            $issue['after']['opened'][0]['gaps'][0]['games'] = 2;
        }), 'ses écarts ne font pas'];
        yield 'a new plan nothing names' => [$after(static function (array &$issue): void {
            $issue['after']['opened'][0]['intention'] = null;
        }), 'un pas qu\'aucun play nommé ne fait'];
        yield 'another new plan than the next step' => [$after(static function (array &$issue): void {
            $issue['after']['opened'][0]['pool'] = ['meredith-stout-stone-cold-corpo', 'zetatech-faceplate'];
        }), 'la ligne plus longue d\'un pas'];
        yield 'a return that does not say its card' => [$after(static function (array &$issue): void {
            unset($issue['after']['rejoined'][0]['card']);
        }), '`card` ne s\'écrit qu\'avec `left`'];
        yield 'an empty bridge with its cards' => [$after(static function (array &$issue): void {
            $issue['after']['rejoined'][0]['bridge']['none'] = 1;
        }), 'des cartes ou des parties que le retour n\'a pas'];
        yield 'a new plan before a return nothing was played before' => [$after(static function (array &$issue): void {
            $issue['after']['rejoined'][0]['bridge'] = ['none' => 1, 'cards' => []];
        }), 'plus que les parties où il a joué avant ce retour'];
        yield 'a value won without a win' => [$after(static function (array &$issue): void {
            $issue['after']['rejoined'][0]['value']['inWins'] = 5;
        }), 'une value de victoires sans victoire'];
        yield 'left before start' => [$after(static function (array &$issue): void {
            $left = $issue['after']['rejoined'][0];
            $issue['after']['rejoined'][] = ['from' => 'start'] + array_diff_key($left, ['card' => 0]);
        }), 'ne suit pas la précédente'];
        yield 'cards of a bridge out of order' => [$after(static function (array &$issue): void {
            $cards = &$issue['after']['rejoined'][0]['bridge']['cards'];
            $cards = array_reverse($cards);
        }), 'ne suit pas la précédente'];
    }

    /**
     * @param list<array<string, mixed>>                                                $plays
     * @param list<array{game: array<string, mixed>, acts: array<array<string, mixed>>}> $games
     * @param array<string, mixed>                                                      $journeys what the engine counted
     * @param list<array<string, mixed>>                                                $starts
     *
     * @return int how many of these rows have an interrupted game
     */
    private static function assertSequels(array $plays, string $seat, array $games, array $journeys, array $starts): int
    {
        $told = new JourneysOfGames($plays, $seat);
        $after = [];
        foreach ($games as ['game' => $game, 'acts' => $acts]) {
            $acts = $acts[$seat]['acts'] ?? [];
            $told->add($game, $acts);
            $steps = array_column($told->steps($game, $acts), 'step');
            for ($length = 1; $length <= \count($steps); ++$length) {
                $after[self::named(\array_slice($steps, 0, $length))] ??= new AfterABreak($told, $seat);
                $after[self::named(\array_slice($steps, 0, $length))]->addJourney($game, $acts, $length);
            }
        }
        self::assertEquals(array_map(
            static fn (array $row): array => ['interrupted' => $after[self::named($row['steps'])]->interrupted()] + $row,
            $told->rows(),
        ), $journeys['rows']);

        $broken = \count(array_filter(array_column(array_column($journeys['rows'], 'interrupted'), 'games')));
        foreach ($starts as $start) {
            $sequel = new AfterABreak($told, $seat);
            $links = array_map(
                static fn (array $of): array => ['from' => $of['from'], 'to' => $of['to'], 'form' => $of['form']],
                $start['links'],
            );
            foreach ($games as ['game' => $game, 'acts' => $acts]) {
                $sequel->addStart($game, $acts[$seat]['acts'] ?? [], ['links' => $links] + $start);
            }
            self::assertEquals(self::issue($start), $sequel->interrupted(), $seat.' '.self::suite($start));
            $broken += $start['interrupted']['games'] > 0 ? 1 : 0;
        }

        return $broken;
    }

    /**
     * @param list<int> $ranks
     *
     * @return list<array{game: array<string, mixed>, acts: array<array<string, mixed>>}>
     */
    private static function games(array $ranks): array
    {
        $acts = array_column(self::json(self::DOCUMENT.'engine/counters-example.json')['games'], null, 'rank');
        $games = [];
        foreach (self::json(self::DOCUMENT.'engine/chains-example.json')['games'] as $game) {
            if (\in_array($game['rank'], $ranks, true)) {
                $games[] = ['game' => $game, 'acts' => $acts[$game['rank']]];
            }
        }
        self::assertCount(\count($ranks), $games);

        return $games;
    }

    /** @param list<array<string, mixed>> $steps */
    private static function named(array $steps): string
    {
        return implode(' > ', array_map(JourneysOfGames::name(...), $steps));
    }

    /** @param array<string, mixed> $row its cards and its links */
    private static function suite(array $row): string
    {
        return implode(' ', $row['cards']).' '.implode(' ', array_map(
            static fn (array $link): string => $link['from'].$link['form'].$link['to'],
            $row['links'],
        ));
    }

    /**
     * @param array<string, mixed> $start
     *
     * @return array<string, mixed> its interrupted games, without what the rival played
     */
    private static function issue(array $start): array
    {
        return array_diff_key($start['interrupted'], ['counter' => 0]);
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
        return self::json(self::TRACKED.'campaign-after-vector.json');
    }

    /** @return array<string, mixed> */
    private static function json(string $file): array
    {
        return json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);
    }
}
