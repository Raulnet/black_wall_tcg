<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Simulation;

use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignSynthesis;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisCombos;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisRivalPlays;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisRows;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **What the rival played during each issue of a start** (cyberpunk E17/2.2, `document/engine/combos.md#contre`):
 * `rival-plays-example.json` carries, for each issue of `chain-starts-example.json`, the two plays it is read between and
 * what the rival did there. It is derived again here from the facts of `chains-example.json` and the acts of
 * `counters-example.json`, and is what the engine counts, `campaign-rival-plays-vector.json`.
 */
final class RivalPlaysExampleTest extends TestCase
{
    private const string DOCUMENT = __DIR__ . '/../../../../src/Plugin/CyberpunkTCG/document/engine/';

    private const string TRACKED = __DIR__ . '/../../../../native/cyberpunk/tests/';

    /** No start of the opponent, no reaction in these games: the engine declares these cases (`campaign/combos/tests.rs`). */
    public function testTheContreIsWhatTheRivalPlayedInTheInterval(): void
    {
        $read = 0;
        foreach (self::example()['deck'] as $start) {
            foreach ($start['issues'] as $issue) {
                ++$read;
                self::assertEquals(
                    self::contre($issue['read']),
                    $issue['counter'],
                    implode('/', $start['cards']),
                );
            }
        }

        self::assertSame(7, $read);
    }

    /** Every issue of the example, and an issue without any game says zero, not nothing. */
    public function testTheEngineCountsTheContreOfTheExample(): void
    {
        $counted = self::vector()['synthesis']['opponents'][0]['first']['combos'];
        self::assertSame([], $counted['opponent']['chains']['starts']);
        $starts = $counted['deck']['chains']['starts'];
        $example = self::example()['deck'];
        self::assertCount(\count($example), $starts);

        foreach ($example as $rank => $expected) {
            $start = $starts[$rank];
            self::assertSame([$expected['cards'], $expected['links']], [$start['cards'], $start['links']]);
            $found = $ended = ['interrupted' => ['none' => 0, 'cards' => []], 'gameOver' => ['none' => 0, 'cards' => []]];
            $followed = [];
            foreach ($expected['issues'] as $issue) {
                if ('followed' === $issue['issue']) {
                    $followed[] = [$issue['card'], $issue['links'], $issue['counter']];
                } else {
                    $ended[$issue['issue']] = $issue['counter'];
                }
            }
            foreach (array_keys($ended) as $key) {
                $found[$key] = $start[$key]['counter'];
            }

            self::assertSame($ended, $found);
            self::assertSame($followed, array_map(
                static fn (array $branch): array => [$branch['card'], $branch['links'], $branch['counter']],
                $start['followed'],
            ));
        }
    }

    /** Asking it adds its keys and the format to the issues and the counters, and moves nothing else. */
    public function testItIsTheSynthesisOfTheIssuesAndOfTheCounters(): void
    {
        $with = self::vector()['synthesis'];
        $issues = self::json(self::TRACKED . 'campaign-starts-vector.json')['synthesis'];
        $counters = self::json(self::TRACKED . 'campaign-counters-vector.json')['synthesis'];
        self::assertSame(['3.3', '3.1', '3.2'], [$with['format'], $issues['format'], $counters['format']]);
        $with['format'] = $counters['format'] = $issues['format'];

        foreach (['first', 'second'] as $position) {
            foreach (SynthesisCombos::SEATS as $seat) {
                $of = static fn (array $synthesis): array => $synthesis['opponents'][0][$position]['combos'][$seat];
                self::assertSame($of($counters)['counters'], $of($with)['counters']);
                self::assertSame(
                    $of($issues)['chains']['starts'],
                    array_map(self::withoutIt(...), $of($with)['chains']['starts']),
                );
                foreach ([&$with, &$issues, &$counters] as &$synthesis) {
                    unset(
                        $synthesis['opponents'][0][$position]['combos'][$seat]['counters'],
                        $synthesis['opponents'][0][$position]['combos'][$seat]['chains']['starts'],
                        $synthesis['opponents'][0][$position]['combos']['countersLimit'],
                    );
                }
                unset($synthesis);
            }
        }

        self::assertSame($issues, $with);
        self::assertSame($counters, $with);
    }

    public function testItsSynthesisHolds(): void
    {
        self::assertSame([], self::violations(self::vector()));
    }

    /** What a comparison reads of it: each card, and each of its counters, under its name. */
    public function testEveryCountHasItsPath(): void
    {
        $counts = SynthesisRows::counts(self::vector()['synthesis']);
        $at = 'opponents[bbg].first.combos.deck.chains.starts[river-ward-detective-on-the-hunt/]'
            . '.followed[zetatech-faceplate//1>0:equipped].counter.';

        self::assertSame(0, $counts[$at . 'none'] ?? null, implode("\n", array_keys($counts)));
        self::assertSame(1, $counts[$at . 'cards[chrome-reverie].games'] ?? null);
        self::assertSame(6, $counts[$at . 'cards[chrome-reverie].counters[control/tempo].reduced[tempo].total'] ?? null);
    }

    /** @param \Closure(array<string, mixed>): array<string, mixed> $break changes the first contre with cards */
    #[DataProvider('broken')]
    public function testABrokenCountIsRefused(\Closure $break, string $said): void
    {
        $vector = self::vector();
        $counter = &$vector['synthesis']['opponents'][0]['first']['combos']['deck']['chains']['starts'][0]['followed'][1];
        self::assertSame('chrome-reverie', $counter['counter']['cards'][1]['card']);
        $counter['counter'] = $break($counter['counter']);

        self::assertStringContainsString($said, implode("\n", self::violations($vector)));
    }

    /** @return iterable<string, array{\Closure, string}> */
    public static function broken(): iterable
    {
        $with = static fn (array $change): \Closure => static fn (array $counter): array => array_replace_recursive(
            $counter,
            $change,
        );
        $mark = static fn (array $change): \Closure => $with(['cards' => [1 => ['counters' => [$change]]]]);

        yield 'more games without a card than the issue has' => [$with(['none' => 2]), 'ne font pas les parties de l\'issue'];
        yield 'a game counted twice' => [$with(['none' => 1]), 'jouée dans plus de parties que celles où'];
        yield 'an issue without a card that is not said so' => [
            static fn (): array => ['none' => 0, 'cards' => []],
            'ne font pas les parties de l\'issue',
        ];
        yield 'a card in more games than the issue' => [$with(['cards' => [['games' => 2]]]), 'jouée dans plus de parties'];
        yield 'two cards swapped' => [
            static function (array $counter): array {
                [$counter['cards'][0], $counter['cards'][1]] = [$counter['cards'][1], $counter['cards'][0]];

                return $counter;
            },
            'ne suit pas la précédente',
        ];
        yield 'a mark in more games than its card' => [$mark(['games' => 2]), 'plus de parties que sa carte'];
        yield 'a mark that took less than one a game' => [$mark(['games' => 7]), 'moins d\'un par partie'];
        yield 'a cause' => [$with(['cause' => 'chrome-reverie']), 'aucune branche de anyOf'];
        yield 'wins for a card of the rival' => [$with(['cards' => [['wins' => 1]]]), 'aucune branche de anyOf'];
    }

    public function testItIsWrittenWhenAskedAndOnlyThen(): void
    {
        $asked = self::vector();
        unset($asked['synthesis']['opponents'][0]['first']['combos']['deck']['chains']['starts'][2]['gameOver']['counter']);
        self::assertStringContainsString('le contre d\'une issue demandé, pas compté', implode("\n", self::violations($asked)));

        $asked = self::vector();
        $asked['synthesis']['format'] = '3.2';
        self::assertStringContainsString('le format 3.3', implode("\n", self::violations($asked)));

        $unasked = self::vector();
        $unasked['configuration']['synthesis'] = array_values(array_diff(
            $unasked['configuration']['synthesis'],
            [SynthesisRivalPlays::PART],
        ));
        $said = implode("\n", self::violations($unasked));
        self::assertStringContainsString('le format 3.3', $said);
        self::assertStringContainsString('le contre d\'une issue compté sans être demandé', $said);
    }

    /**
     * What the opponent played, once by name, after the play `after` of the deck and before its play `next`, or before the end
     * of the third turn after the first card. It plays second and never in reaction here: its turn `t` comes after the turn
     * `t` of the deck, once all the plays of it are made.
     *
     * @param array{rank: int, after: int, next: int|null} $read
     *
     * @return array{none: int, cards: list<array<string, mixed>>}
     */
    private static function contre(array $read): array
    {
        $game = self::json(self::DOCUMENT . 'chains-example.json')['games'][$read['rank']];
        $acts = self::json(self::DOCUMENT . 'counters-example.json')['games'][$read['rank']]['opponent']['acts'];
        // The first turn of the deck has the first card of every start read here.
        $last = 1 + 3;
        // How many plays the deck had made once its turn was over.
        $made = [0];
        foreach ($game['deck']['turns'] as $turn) {
            $made[] = end($made) + \count($turn['plays']);
        }
        $within = static fn (int $plays, int $turn): bool => $plays > $read['after']
            && (null === $read['next'] || $plays <= $read['next']) && $turn <= $last;
        $cards = [];
        $rank = 0;
        foreach ($game['opponent']['turns'] as $at => $turn) {
            foreach ($turn['plays'] as $card) {
                if ($within($made[$at + 1], $at + 2)) {
                    $cards[$card]['ranks'][] = $rank;
                }
                ++$rank;
            }
        }
        ksort($cards, \SORT_STRING);
        $rows = [];
        foreach ($cards as $card => ['ranks' => $ranks]) {
            $row = ['card' => $card, 'games' => 1];
            foreach ($acts as $act) {
                // The only act made during a turn of the deck holds a Unit back as it opens, before any play of that turn.
                $turn = $act['rivalTurn'] ?? $act['turn'] + 1;
                if (\in_array($act['play'], $ranks, true) && $within($made[$turn - 1], $turn)) {
                    $row['counters'][] = ['form' => $act['form'], 'games' => 1, 'reduced' => array_map(
                        static fn (array $one): array => ['target' => $one['target'], 'total' => $one['amount']],
                        $act['reduced'],
                    )];
                }
            }
            $rows[] = $row;
        }

        return ['none' => [] === $rows ? 1 : 0, 'cards' => $rows];
    }

    /**
     * @param array<string, mixed> $start
     *
     * @return array<string, mixed>
     */
    private static function withoutIt(array $start): array
    {
        foreach (array_keys($start['followed']) as $rank) {
            unset($start['followed'][$rank]['counter']);
        }
        unset($start['interrupted']['counter'], $start['gameOver']['counter']);

        return $start;
    }

    /**
     * @param array{configuration: array<string, mixed>, synthesis: array<string, mixed>} $vector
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

    /** @return array{configuration: array<string, mixed>, synthesis: array<string, mixed>} */
    private static function vector(): array
    {
        /** @var array{configuration: array<string, mixed>, synthesis: array<string, mixed>} $vector */
        $vector = self::json(self::TRACKED . 'campaign-rival-plays-vector.json');

        return $vector;
    }

    /** @return array<string, list<array<string, mixed>>> */
    private static function example(): array
    {
        return self::json(self::DOCUMENT . 'rival-plays-example.json');
    }

    /** @return array<string, mixed> */
    private static function json(string $file): array
    {
        return json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);
    }
}
