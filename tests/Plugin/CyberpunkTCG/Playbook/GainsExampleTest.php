<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Playbook\ChainLabel;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **What a chain brings in, at `3.8` of a synthesis and `2.3` of a playbook** (cyberpunk E18/1.6,
 * `document/engine/combos.md#gains`, `document/playbook/README.md#etiquette`): `gains-example.json` is held to both
 * schemas, to the facts of its two real games, and to the two documents. Its sums, and the label a human reads, are
 * computed again here. What the engine counts of them is held by {@see GainsPlayedTest}.
 */
final class GainsExampleTest extends TestCase
{
    private const string PLUGIN = __DIR__.'/../../../../src/Plugin/CyberpunkTCG/';

    private const string TRACKED = __DIR__.'/../../../../native/cyberpunk/tests/';

    private const array RIVAL = ['deck' => 'opponent', 'opponent' => 'deck'];

    /** The eight sums, in their order: the reading each is made of, and whether it is the rival's. */
    private const array GAINS = [
        'eddiesGained' => ['eddies', false], 'rivalEddiesGained' => ['eddies', true],
        'cardsGained' => ['cards', false], 'rivalCardsGained' => ['cards', true],
        'gigsGained' => ['gigs', false], 'rivalGigsGained' => ['gigs', true],
        'powerGained' => ['power', false], 'rivalPowerGained' => ['power', true],
    ];

    public function testBothSchemasTakeThem(): void
    {
        foreach (['CampaignSynthesis' => self::synthesis(), 'Playbook' => self::playbook()] as $name => $document) {
            self::assertSame([], CyberpunkJsonSchema::unsupportedKeywords(self::schema($name)));
            self::assertSame([], self::faults($document, $name));
        }
    }

    /** Eight keys more on a chain and on its weight, in the same order, none required (ADR 0911). */
    public function testTheyOnlyAdd(): void
    {
        $synthesis = self::schema('CampaignSynthesis');
        $playbook = self::schema('Playbook');
        self::assertContains('3.8', $synthesis['properties']['format']['enum']);
        self::assertContains('2.3', $playbook['properties']['format']['enum']);
        foreach ([$synthesis['$defs']['Chain'], $playbook['$defs']['PlayAnswer']['anyOf'][1]] as $line) {
            $keys = array_keys($line['properties']);
            $first = array_search('eddiesGained', $keys, true);
            self::assertIsInt($first);
            self::assertSame(array_keys(self::GAINS), \array_slice($keys, $first, 8));
            self::assertSame([], array_intersect(array_keys(self::GAINS), $line['required']));
        }
    }

    /** The ten playbooks of the book, the examples and the syntheses written before: taken as they are. */
    public function testWhatWasWrittenBeforeIsStillTaken(): void
    {
        $books = glob(self::PLUGIN.'Resources/Decks/*.playbook.json') ?: [];
        self::assertCount(10, $books);
        foreach ([...$books, self::PLUGIN.'document/playbook/playbook-example.json'] as $file) {
            self::assertSame([], self::faults(self::json($file), 'Playbook'), $file);
        }
        $book = self::json(self::PLUGIN.'document/playbook/playbook-example.json');
        foreach (['2.1' => 'plans', '2.2' => 'hands'] as $format => $of) {
            $example = self::json(self::PLUGIN.'document/playbook/'.$of.'-example.json');
            $added = array_intersect_key($example, ['plans' => 0, 'hands' => 0]);
            self::assertSame([], self::faults(['format' => $format] + $book + $added, 'Playbook'), $of);
        }
        foreach (['combos', 'starts', 'counters', 'rival-plays', 'named-plays', 'units'] as $vector) {
            $synthesis = self::json(self::TRACKED.'campaign-'.$vector.'-vector.json')['synthesis'];
            self::assertSame([], self::faults($synthesis, 'CampaignSynthesis'), $vector);
        }
    }

    /** @param \Closure(array<string, mixed>): void $break the first chain of the synthesis, or the first weight of the playbook */
    #[DataProvider('broken')]
    public function testTheSchemasRefuseAnotherForm(\Closure $break): void
    {
        $synthesis = self::synthesis();
        $break($synthesis['opponents'][0]['first']['combos']['deck']['chains']['suites'][0]);
        self::assertNotSame([], self::faults($synthesis, 'CampaignSynthesis'));

        $playbook = self::playbook();
        $break($playbook['plays'][0]['matchups'][0]['first']);
        self::assertNotSame([], self::faults($playbook, 'Playbook'));
    }

    /** @return iterable<string, array{\Closure}> */
    public static function broken(): iterable
    {
        yield 'a sum without the part of the games won' => [static function (array &$line): void {
            unset($line['gigsGained']['inWins']);
        }];
        yield 'an average' => [static function (array &$line): void {
            $line['rivalPowerGained']['total'] = 1.5;
        }];
        yield 'a number alone' => [static function (array &$line): void {
            $line['cardsGained'] = 4;
        }];
        yield 'a ninth sum' => [static function (array &$line): void {
            $line['rivalGained'] = ['total' => 0, 'inWins' => 0];
        }];
        yield 'the label' => [static function (array &$line): void {
            $line['label'] = ['brings' => [], 'costs' => []];
        }];
    }

    /** `combos.md#gains-ou`: neither the issue of a start, nor a counter of one card. */
    public function testNothingElseCarriesThem(): void
    {
        foreach (['CampaignSynthesis' => ['Chain'], 'Playbook' => ['PlayAnswer']] as $name => $carriers) {
            foreach (self::schema($name)['$defs'] as $of => $definition) {
                $said = str_contains(json_encode($definition, \JSON_THROW_ON_ERROR), 'Gained":{"description":"Depuis la '
                    .('Playbook' === $name ? '2.3' : '3.8'));
                self::assertSame(\in_array($of, $carriers, true), $said, $name.' '.$of);
            }
            self::assertStringNotContainsString('"label"', self::text(self::PLUGIN.'Resources/Schema/'.$name.'.schema.json'));
        }
    }

    /** Written by hand, held to the table they are copied from, and to what the engine read of the same two games. */
    public function testItsReadingsAreThoseOfTheGames(): void
    {
        $example = self::example();
        $leads = array_column(self::json(self::PLUGIN.'document/engine/chains-example.json')['games'], null, 'rank');
        $table = self::section('engine/combos.md', 'avances', 'exemple-units');
        $vector = self::json(self::TRACKED.'campaign-units-vector.json');
        $noted = array_column($vector['games'], null, 'rank');
        $read = $vector['synthesis']['opponents'][0]['values'][0];
        $counts = ['deck' => [], 'opponent' => []];
        foreach ($example['games'] as $game) {
            self::assertSame($leads[$game['rank']]['winner'], $game['winner']);
            foreach (self::RIVAL as $seat => $_) {
                $played = $leads[$game['rank']][$seat]['turns'];
                self::assertSame(array_column($played, 'lead'), array_map(self::points(...), $game[$seat]));
                self::assertSame(array_column($noted[$game['rank']][$seat], 'attackPower'), array_column($game[$seat], 'power'));
                foreach ($game[$seat] as $at => $turn) {
                    $cell = \sprintf('%d (%s)', self::points($turn), implode(', ', $turn));
                    self::assertStringContainsString('| '.str_replace('-', '−', $cell).' |', $table);
                    foreach (self::raw($turn, $at + 1, 'deck' === $seat) as $key => $count) {
                        $counts[$seat][$at][$key][] = $count;
                    }
                }
            }
        }
        foreach ($counts as $seat => $turns) {
            self::assertCount(\count($turns), $read[$seat]['ownTurnEnd']);
            foreach ($turns as $at => $turn) {
                foreach ($turn as $key => $of) {
                    $squares = array_sum(array_map(static fn (int $count): int => $count * $count, $of));
                    $said = ['sum' => array_sum($of), 'squares' => $squares];
                    self::assertSame($read[$seat]['ownTurnEnd'][$at][$key], $said, $seat.' '.$at.' '.$key);
                }
            }
        }
    }

    /** Each is a play of the library, played over the window it says, by facts the engine found. */
    public function testItsChainsAreFactsAndPlaysOfTheLibrary(): void
    {
        $games = array_column(self::json(self::PLUGIN.'document/engine/chains-example.json')['games'], null, 'rank');
        $name = static fn (array $play): string => json_encode([$play['cards'], $play['links']], \JSON_THROW_ON_ERROR);
        $library = array_map($name, self::json(self::PLUGIN.'Resources/Plays/library.json')['plays']);
        foreach (self::chains() as [$seat, $chain]) {
            self::assertContains($name($chain['row']), $library, 'La bibliothèque a été redérivée : gains-example.json est à refaire.');
            [$link] = $chain['row']['links'];
            foreach ($chain['windows'] as $window) {
                $plays = [];
                foreach ($games[$window['rank']][$seat]['turns'] as $at => $turn) {
                    foreach ($turn['plays'] as $card) {
                        $plays[] = [$card, $at + 1];
                    }
                }
                $wanted = [[$chain['row']['cards'][0], $window['start']], [$chain['row']['cards'][1], $window['end']]];
                $found = array_filter($games[$window['rank']][$seat]['links'], static fn (array $fact): bool
                    => $fact['form'] === $link['form'] && $fact['turn'] <= $window['end']
                    && [$plays[$fact['from']], $plays[$fact['to']]] === [$wanted[$link['from']], $wanted[$link['to']]]);
                self::assertNotSame([], $found, implode(' ', $chain['row']['cards']));
            }
        }
    }

    public function testItsSumsAreWhatItsGamesSayAndGiveTheValueBack(): void
    {
        $example = self::example();
        $games = array_column($example['games'], null, 'rank');
        foreach (self::chains() as [$seat, $chain]) {
            $row = $chain['row'];
            $sums = array_fill_keys(['value', ...array_keys(self::GAINS)], ['total' => 0, 'inWins' => 0]);
            $wins = 0;
            foreach ($chain['windows'] as $window) {
                $won = $games[$window['rank']]['winner'] === $seat;
                $wins += (int) $won;
                $gained = self::gained($games[$window['rank']], $seat, $window['start'], $window['end']);
                foreach (['value' => self::value($gained)] + $gained as $key => $count) {
                    ['total' => $total, 'inWins' => $inWins] = $sums[$key];
                    $sums[$key] = ['total' => $total + $count, 'inWins' => $inWins + ($won ? $count : 0)];
                }
            }
            self::assertSame(['games' => \count($chain['windows']), 'wins' => $wins] + $sums, \array_slice($row, 2));
            foreach (['total', 'inWins'] as $part) {
                $of = array_map(static fn (array $sum): int => $sum[$part], array_intersect_key($row, self::GAINS));
                self::assertSame($row['value'][$part], self::value($of), implode(' ', $row['cards']));
            }
        }
        self::assertSame(self::json(self::PLUGIN.'document/playbook/playbook-example.json')['points'], $example['points']);
    }

    /** The rows a campaign wrote of these games have this very value: the sums stand beside it. */
    public function testTheirValueIsTheOneTheEngineCounted(): void
    {
        $suites = self::json(self::TRACKED.'campaign-units-vector.json')['synthesis']['opponents'][0]['first']['combos']['deck']['chains']['suites'];
        $met = 0;
        foreach (self::chains() as [$seat, $chain]) {
            foreach ($suites as $suite) {
                if ('deck' === $seat && [$suite['cards'], $suite['links']] === [$chain['row']['cards'], $chain['row']['links']]) {
                    self::assertSame($suite['value'], $chain['row']['value']);
                    ++$met;
                }
            }
        }
        self::assertSame(2, $met);
    }

    /** `combos.md#gains-regle`: a turn the rival does not have, and raw gains no longer give the value. */
    public function testRawGainsWouldNotGiveTheValueBack(): void
    {
        $chain = self::example()['chains']['deck'][0];
        [$window] = $chain['windows'];
        $game = array_column(self::example()['games'], null, 'rank')[$window['rank']];
        foreach (['deck', 'opponent'] as $seat) {
            foreach ($game[$seat] as $at => $turn) {
                [$eddies, $cards, $gigs, $power] = array_values(self::raw($turn, $at + 1, 'deck' === $seat));
                $game[$seat][$at] = ['eddies' => $eddies, 'cards' => $cards, 'gigs' => $gigs, 'power' => $power];
            }
        }
        $raw = self::value(self::gained($game, 'deck', $window['start'], $window['end']));
        self::assertSame([-32, -17], [$chain['row']['value']['total'], $raw]);
        self::assertStringContainsString('feraient −17 ; la value est −32', self::text(self::PLUGIN.'document/engine/combos.md'));
    }

    public function testItsLabelsAreThoseOfTheRule(): void
    {
        foreach (self::chains() as [, $chain]) {
            $label = self::label($chain['row']);
            self::assertSame($label, $chain['label'], implode(' ', $chain['row']['cards']));
            self::assertSame($label, ChainLabel::of($chain['row'], self::example()['points']));
            $points = array_map(static fn (array $list): int => array_sum(array_column($list, 'points')), $label);
            self::assertSame($chain['row']['value']['total'], $points['brings'] - $points['costs']);
        }
        // The sixteen words, those no chain of the example has included.
        foreach ([3, -3] as $total) {
            $row = array_fill_keys(array_keys(self::GAINS), ['total' => $total]);
            self::assertSame(self::label($row), ChainLabel::of($row, self::example()['points']));
        }
        self::assertSame(['brings' => [], 'costs' => []], self::label(array_fill_keys(array_keys(self::GAINS), ['total' => 0])));
    }

    /** The table of the sums and that of the labels, as the documents print them. */
    public function testTheDocumentsSayTheSame(): void
    {
        $table = self::section('engine/combos.md', 'exemple-gains', 'derives');
        foreach (self::chains() as [, $chain]) {
            $totals = array_map(static fn (string $key): int => $chain['row'][$key]['total'], array_keys(self::GAINS));
            $cells = array_map(static fn (array $pair): string => implode(' / ', $pair), array_chunk($totals, 2));
            $line = '| '.implode(' | ', [...$cells, $chain['row']['value']['total']]).' |';
            self::assertStringContainsString(str_replace('-', '−', $line), $table);
        }

        $labels = self::section('playbook/README.md', 'exemple-etiquette', 'pese-counter');
        foreach ([2, 4] as $at) {
            $chain = self::example()['chains']['deck'][$at];
            $lists = array_map(static fn (array $list): string => implode(', ', array_map(
                static fn (array $entry): string => \sprintf('%s (%d)', $entry['says'], $entry['points']),
                $list,
            )), $chain['label']);
            $line = '| '.str_replace('-', '−', (string) $chain['row']['value']['total']).' | '.implode(' | ', $lists).' |';
            self::assertStringContainsString($line, $labels);
        }
        self::assertCount(16, array_unique(array_merge(...array_map(array_values(...), array_values(self::words())))));
    }

    /**
     * `playbook/README.md#etiquette-regle`.
     *
     * @param array<string, mixed> $row
     *
     * @return array{brings: list<array<string, mixed>>, costs: list<array<string, mixed>>}
     */
    private static function label(array $row): array
    {
        $label = ['brings' => [], 'costs' => []];
        foreach (self::words() as $key => $words) {
            $total = $row[$key]['total'];
            if (0 !== $total) {
                [$list, $says] = explode(' : ', $words[$total > 0 ? 'more' : 'less']);
                $label['apporte' === $list ? 'brings' : 'costs'][] = [
                    'gain' => $key,
                    'points' => abs($total) * self::example()['points'][self::GAINS[$key][0]],
                    'says' => $says,
                ];
            }
        }
        foreach ($label as &$list) {
            // Stable: at equal points, the order of the table.
            usort($list, static fn (array $one, array $other): int => $other['points'] <=> $one['points']);
        }

        return $label;
    }

    /** @return array<string, array{more: string, less: string}> the sixteen words, read from the document, in its order */
    private static function words(): array
    {
        $table = self::section('playbook/README.md', 'etiquette', 'etiquette-regle');
        preg_match_all('/^\| `(\w+Gained)` \| (.+?) \| (.+?) \|$/m', $table, $rows, \PREG_SET_ORDER);
        $words = [];
        foreach ($rows as [, $key, $more, $less]) {
            $words[$key] = ['more' => $more, 'less' => $less];
        }
        self::assertSame(array_keys(self::GAINS), array_keys($words));

        return $words;
    }

    /**
     * `combos.md#moments`: the seat from before its first turn to its last; the rival over as many turns of its own, its
     * last one repeated when the game has no other.
     *
     * @param array<string, mixed> $game
     *
     * @return array<string, int>
     */
    private static function gained(array $game, string $seat, int $start, int $end): array
    {
        $at = static fn (string $side, int $turn, string $key): int
            => $turn < 1 ? 0 : $game[$side][min($turn, \count($game[$side])) - 1][$key];
        $gained = [];
        foreach (self::GAINS as $key => [$of, $rival]) {
            $side = $rival ? self::RIVAL[$seat] : $seat;
            // The studied deck plays first: the rival of the second player is read a turn of its own later.
            $later = $rival && 'opponent' === $seat ? 1 : 0;
            $gained[$key] = $at($side, $end + $later, $of) - $at($side, $start - 1 + $later, $of);
        }

        return $gained;
    }

    /** @param array<string, int> $gained the eight sums */
    private static function value(array $gained): int
    {
        $value = 0;
        foreach (self::GAINS as $key => [$of, $rival]) {
            $value += ($rival ? -1 : 1) * self::example()['points'][$of] * $gained[$key];
        }

        return $value;
    }

    /** @param array<string, int> $turn */
    private static function points(array $turn): int
    {
        return 5 * ($turn['eddies'] + $turn['cards'] + $turn['gigs']) + $turn['power'];
    }

    /**
     * What the engine reads, the part of the rule put back (`combos.md#chiffrer`).
     *
     * @param array<string, int> $turn
     *
     * @return array<string, int>
     */
    private static function raw(array $turn, int $at, bool $first): array
    {
        return [
            'eddies' => $turn['eddies'] + ($first && 1 === $at ? 2 : 3 + $at),
            'cardsReceived' => $turn['cards'] + 6 + $at,
            'gigs' => $turn['gigs'] + min($at, 6),
            'attackPower' => $turn['power'],
        ];
    }

    /** @return array<string, mixed> the synthesis of the two games, its chains being those of the example */
    private static function synthesis(): array
    {
        $synthesis = self::json(self::TRACKED.'campaign-units-vector.json')['synthesis'];
        $synthesis['format'] = '3.8';
        foreach (self::example()['chains'] as $seat => $chains) {
            $suites = &$synthesis['opponents'][0]['first']['combos'][$seat]['chains']['suites'];
            $other = $synthesis['opponents'][0]['first']['combos']['deck']['chains']['suites'][0];
            // What this contract does not touch, the turns and the ways, is that of another row.
            $suites = array_map(static fn (array $chain): array => $chain['row'] + $other, $chains);
            unset($suites);
        }

        return $synthesis;
    }

    /** @return array<string, mixed> the playbook of the example of E17, its first weights being those of the example */
    private static function playbook(): array
    {
        $book = ['format' => '2.3'] + self::json(self::PLUGIN.'document/playbook/playbook-example.json');
        foreach (self::example()['chains']['deck'] as $at => ['row' => $row]) {
            $book['plays'][$at] = array_intersect_key($row, ['cards' => 0, 'links' => 0]) + $book['plays'][$at];
            $book['plays'][$at]['matchups'][0]['first'] = [
                'answer' => 'weighed',
                'campaigns' => [$book['matchups'][0]['first']['campaigns'][0]['id']],
            ] + \array_slice($row, 2);
        }

        return $book;
    }

    /** @return list<array{string, array<string, mixed>}> each with its seat */
    private static function chains(): array
    {
        $chains = [];
        foreach (self::example()['chains'] as $seat => $of) {
            foreach ($of as $chain) {
                $chains[] = [$seat, $chain];
            }
        }
        self::assertCount(7, $chains);

        return $chains;
    }

    /** What a document says from one anchor to another. */
    private static function section(string $file, string $from, string $to): string
    {
        $text = self::text(self::PLUGIN.'document/'.$file);
        $start = strpos($text, '<a id="'.$from.'"></a>');
        $end = strpos($text, '<a id="'.$to.'"></a>');
        self::assertIsInt($start);
        self::assertIsInt($end);

        return substr($text, $start, $end - $start);
    }

    /**
     * @param array<string, mixed> $document
     *
     * @return list<array<string, mixed>>
     */
    private static function faults(array $document, string $schema): array
    {
        return (new CyberpunkJsonSchemaValidator())->validate($document, self::schema($schema));
    }

    /** @return array<string, mixed> */
    private static function example(): array
    {
        return self::json(self::PLUGIN.'document/engine/gains-example.json');
    }

    /** @return array<string, mixed> */
    private static function schema(string $name): array
    {
        return self::json(self::PLUGIN.'Resources/Schema/'.$name.'.schema.json');
    }

    /** @return array<string, mixed> */
    private static function json(string $file): array
    {
        return json_decode(self::text($file), true, 512, \JSON_THROW_ON_ERROR);
    }

    private static function text(string $file): string
    {
        return (string) file_get_contents($file);
    }
}
