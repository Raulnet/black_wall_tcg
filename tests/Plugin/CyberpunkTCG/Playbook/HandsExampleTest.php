<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **The example of the opening hand of a list, at `2.2`** (cyberpunk E18/1.4, `document/playbook/README.md#main`):
 * `hands-example.json` is held to the schema of a playbook, and every number of it is computed again from the counts it
 * writes ({@see OpeningHands}). Its plans and its counts are written by hand.
 */
final class HandsExampleTest extends TestCase
{
    private const string PLUGIN = __DIR__.'/../../../../src/Plugin/CyberpunkTCG/';

    public function testTheSchemaTakesAPlaybookThatCarriesIt(): void
    {
        self::assertSame([], CyberpunkJsonSchema::unsupportedKeywords(self::schema()));
        self::assertSame([], self::faults(self::book()));
    }

    /** One key more, none required, and the guard of E17 still reads it. */
    public function testItOnlyAdds(): void
    {
        $schema = self::schema();
        self::assertSame(['2.0', '2.1', '2.2'], \array_slice($schema['properties']['format']['enum'], 0, 3));
        $added = \array_slice(array_keys($schema['properties']), \count($schema['required']), 2);
        self::assertSame(['plans', 'hands'], $added);
        self::assertNotContains('hands', $schema['required']);

        $library = self::json('document/playbook/playbook-example-library.json');
        self::assertSame([], ExampleCampaigns::faults(self::book(), $library));
    }

    /** The plan of a list that only calls its Legends: every hand holds what it needs. */
    public function testTheUltimateHandOfAPlanOfLegendsIsEmpty(): void
    {
        $book = self::book();
        $book['hands']['matchups'][0]['second']['ultimate'][0] = ['plan' => 0, 'cards' => [], 'chance' => 1];
        self::assertSame([], self::faults($book));
    }

    /** The ten playbooks of the book, the example of E17, and that of the game plans: taken as they are. */
    public function testAPlaybookWithoutAHandIsStillTaken(): void
    {
        $files = glob(self::PLUGIN.'Resources/Decks/*.playbook.json') ?: [];
        self::assertCount(10, $files);
        foreach ([...$files, self::PLUGIN.'document/playbook/playbook-example.json'] as $file) {
            $book = json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);
            self::assertSame([], self::faults($book), $file);
        }
        $book = self::json('document/playbook/playbook-example.json');
        $plans = self::json('document/playbook/plans-example.json')['plans'];
        self::assertSame([], self::faults(['format' => '2.1', 'plans' => $plans] + $book));
    }

    /** @param \Closure(array<string, mixed>): void $break */
    #[DataProvider('broken')]
    public function testTheSchemaRefusesAnotherForm(\Closure $break): void
    {
        $hands = self::example()['hands'];
        $break($hands);
        self::assertNotSame([], self::faults(['hands' => $hands] + self::book()));
    }

    /** @return iterable<string, array{\Closure}> */
    public static function broken(): iterable
    {
        yield 'an unwritten position with a number' => [static function (array &$hands): void {
            $hands['matchups'][0]['first']['redraw'] = 0;
        }];
        yield 'no hand of all the opponents' => [static function (array &$hands): void {
            unset($hands['generalist']);
        }];
        yield 'a weight that is not said' => [static function (array &$hands): void {
            unset($hands['matchups'][0]['second']['cards'][0]['weight']);
        }];
        yield 'a weight without its games' => [static function (array &$hands): void {
            unset($hands['matchups'][0]['second']['cards'][0]['games']);
        }];
        yield 'an answer to the mulligan' => [static function (array &$hands): void {
            $hands['matchups'][0]['second']['decision'] = 'keep';
        }];
        yield 'a label on a card' => [static function (array &$hands): void {
            $hands['matchups'][0]['second']['cards'][0]['label'] = 'slow';
        }];
        yield 'an ultimate hand of seven cards' => [static function (array &$hands): void {
            $hands['matchups'][0]['second']['ultimate'][3]['cards'][] = 'mantis-blades';
        }];
        yield 'a chance above one' => [static function (array &$hands): void {
            $hands['functional']['second']['chance'] = 39;
        }];
        yield 'a card without its Sell Tag, had or not' => [static function (array &$hands): void {
            unset($hands['cards'][0]['sellTag']);
        }];
    }

    /** Its list is the one that is tracked, and the Sell Tag the printed one. */
    public function testItsCardsAreThoseOfTheList(): void
    {
        $printed = array_column(array_column(self::json('../../../native/cyberpunk/data/cards.json')['cards'], 'printed'), null, 'slug');
        $list = [];
        preg_match_all('/^(\d) (.+)$/m', explode('// Sideboard', self::text('Resources/Decks/yyr_river.txt'))[0], $lines, \PREG_SET_ORDER);
        $names = [];
        foreach ($printed as $slug => $card) {
            $names[$card['name'].(null === $card['subname'] ? '' : ': '.$card['subname'])] = $slug;
        }
        foreach ($lines as [, $copies, $name]) {
            self::assertArrayHasKey($name, $names);
            if ('Legend' !== $printed[$names[$name]]['card_type']) {
                $list[$names[$name]] = ['card' => $names[$name], 'copies' => (int) $copies, 'sellTag' => $printed[$names[$name]]['is_eddiable']];
            }
        }
        ksort($list, \SORT_STRING);
        self::assertSame(40, array_sum(array_column($list, 'copies')));
        self::assertSame(array_values($list), self::example()['hands']['cards']);
    }

    /** Written by hand, they hold what a derived plan would: the sums, the order, the starts, the line. */
    public function testItsPlansHoldTogether(): void
    {
        $plans = self::example()['plans'];
        $answer = $plans['matchups'][0]['second'];
        $unsigned = $plans['generalist']['second'];
        foreach ($unsigned['plans'] as $rank => $plan) {
            self::assertSame(['bbg'], $plan['signatures']);
            unset($unsigned['plans'][$rank]['signatures']);
        }
        self::assertSame($answer, $unsigned);

        $names = array_map(static fn (array $plan): string => PlansOfJourneys::name($plan['steps']), $answer['plans']);
        $values = array_column(array_column($answer['plans'], 'value'), 'total');
        $sorted = $values;
        rsort($sorted);
        self::assertSame($sorted, $values);
        $games = $answer['none'];
        foreach ($answer['plans'] as $plan) {
            $outcomes = $plan['outcomes'];
            $longer = [];
            foreach ($answer['plans'] as $rank => $other) {
                if (\count($other['steps']) > \count($plan['steps'])
                    && str_starts_with($names[$rank], PlansOfJourneys::name($plan['steps']).' > ')) {
                    $longer[] = $names[$rank];
                }
            }
            self::assertSame($longer[0] ?? null, null === $plan['line'] ? null : PlansOfJourneys::name($plan['line']));
            foreach (['games', 'wins'] as $count) {
                self::assertSame($plan[$count], array_sum(array_column(
                    [$outcomes['held'] ?? ['games' => 0, 'wins' => 0], $outcomes['break'], $outcomes['gameOver']],
                    $count,
                )));
                $games[$count] += 1 === \count($plan['steps']) ? $plan[$count] : 0;
            }
            if (\count($plan['steps']) > 1) {
                self::assertContains(PlansOfJourneys::name(\array_slice($plan['steps'], 0, -1)), $names);
            }
        }
        self::assertSame(['games' => $answer['games'], 'wins' => $answer['wins']], $games);
    }

    public function testEveryNumberOfItsHandsIsComputedAgain(): void
    {
        ['hands' => $hands, 'plans' => $plans] = self::example();
        $deck = self::deck();
        $pools = array_map(static function (array $play): array {
            $pool = array_values(array_unique($play['cards']));
            sort($pool, \SORT_STRING);

            return $pool;
        }, self::book()['plays']);
        $asked = [
            [$hands['matchups'][0]['second'], $plans['matchups'][0]['second']['plans']],
            [$hands['matchups'][1]['second'], []],
            [$hands['generalist']['second'], $plans['generalist']['second']['plans']],
        ];
        foreach ($asked as [$answer, $of]) {
            self::assertSame(array_column($hands['cards'], 'card'), array_column($answer['cards'], 'card'));
            $weights = [];
            foreach ($answer['cards'] as $card) {
                $weights[$card['card']] = OpeningHands::weight($card, $answer['kept']);
                self::assertSame($weights[$card['card']], $card['weight'], $card['card']);
                $in = array_filter($of, static fn (array $plan): bool
                    => \in_array($card['card'], array_merge(...array_column($plan['steps'], 'pool')), true));
                self::assertSame(array_keys($in), $card['plans'], $card['card']);
                $steps = array_merge(...array_map(static fn (array $plan): array => array_column($plan['steps'], 'pool'), $of));
                self::assertSame([] !== array_filter($pools, static fn (array $pool): bool
                    => \in_array($card['card'], $pool, true) && !\in_array($pool, $steps, true)), $card['otherPlay'], $card['card']);
            }
            self::assertSame($deck->redraw($weights), $answer['redraw']);
            $ultimate = [];
            foreach ($of as $rank => $plan) {
                $ultimate[] = ['plan' => $rank] + $deck->ultimate($plan, $weights);
            }
            self::assertSame($ultimate, $answer['ultimate']);
        }
        self::assertSame(['answer' => 'unwritten'], $hands['matchups'][0]['first']);
        // All the opponents are the sum of the two, card by card.
        foreach ($hands['generalist']['second']['cards'] as $rank => $card) {
            foreach (['hands', 'games', 'wins'] as $count) {
                self::assertSame($asked[0][0]['cards'][$rank][$count] + $asked[1][0]['cards'][$rank][$count], $card[$count]);
            }
        }
        $first = $plans['generalist']['second']['plans'][0]['steps'][0]['pool'];
        self::assertSame(['first' => null, 'second' => [
            'pool' => $first,
            'chance' => $deck->opening(array_values(array_diff($first, self::book()['deck']['legends']))),
        ]], $hands['functional']);
    }

    public function testEveryAnswerIsComputedAgain(): void
    {
        ['hands' => $hands, 'plans' => $plans, 'asked' => $asked] = self::example();
        self::assertCount(5, $asked);
        foreach ($asked as $one) {
            self::assertSame(self::book()['deck']['legends'], $one['board']);
            $at = array_search($one['signature'], array_column($hands['matchups'], 'signature'), true);
            $weights = $hands['matchups'][$at][$one['position']];
            $of = $plans['matchups'][$at][$one['position']];
            // Each of the two falls back on all the opponents when its position is unwritten, and says so.
            $from = 'weighed' === $of['answer'];
            $of = $from ? $of : $plans['generalist'][$one['position']];
            $ultimate = $from ? $weights['ultimate'] : $hands['generalist'][$one['position']]['ultimate'];
            self::assertSame(
                ['weights' => $one['signature'], 'plans' => $from ? $one['signature'] : 'generalist']
                    + self::deck()->answer($one, $of['plans'], $ultimate, $weights, $hands['functional'][$one['position']]),
                $one['answer'],
                $one['case'],
            );
        }
    }

    /** The tables of the document (`#exemple-main`), one by one. */
    public function testItsCasesAreThoseOfTheDocument(): void
    {
        ['asked' => $asked, 'plans' => $plans] = self::example();
        $answers = array_column($asked, 'answer');
        self::assertSame(
            [['keep', 49.4], ['keep', 25.5], ['mulligan', -37.74], ['keep', 11.21], ['unmeasured', 60.42]],
            array_map(static fn (array $answer): array => [$answer['decision'], $answer['value']], $answers),
        );
        self::assertSame([5.21, 5.21, 5.21, 5.21, null], array_column($answers, 'redraw'));
        self::assertSame([5, 5, 4, 0, 5], array_map(static fn (array $answer): int => \count($answer['opened']), $answers));
        self::assertSame([1, 0, 0, 2, 1], array_map(static fn (array $answer): int => \count($answer['beliefs']), $answers));
        self::assertSame([true, true, true, false, true], array_column($answers, 'functional'));
        // Of the plan of six pieces, the second hand misses one.
        self::assertTrue($answers[0]['opened'][3]['ultimate']);
        self::assertFalse($answers[1]['opened'][3]['ultimate']);
        self::assertSame(
            [['card' => 'satori-sword-of-saburo', 'turn' => 7, 'chance' => 0.511197]],
            $answers[1]['opened'][3]['missing'],
        );
        self::assertSame([0.088235, 0.24883], array_column($answers[3]['beliefs'], 'chance'));

        // Six by plan, three by first step, two with a chance.
        $all = self::deck()->beliefs(
            $asked[3],
            $plans['matchups'][0]['second']['plans'],
            array_values([...$asked[3]['hand'], ...$asked[3]['board']]),
        );
        self::assertSame([4, 1, 1], array_map(\count(...), array_column($all, 'plans')));
        self::assertSame([0.088235, 0.24883, 0], array_column($all, 'chance'));

        // What the document prints of it.
        $text = self::text('document/playbook/README.md');
        foreach (['+49,40', '+25,50', '−37,74', '+11,21', '+60,42', '5,21', '51,1 %', '8,8 %', '24,9 %', '39,4 %'] as $printed) {
            self::assertStringContainsString($printed, $text);
        }
    }

    private static function deck(): OpeningHands
    {
        return new OpeningHands(array_column(self::example()['hands']['cards'], 'copies', 'card'));
    }

    /** @return array<string, mixed> the playbook of the example of E17, with these plans and these hands */
    private static function book(): array
    {
        $example = self::example();

        return ['format' => '2.2'] + self::json('document/playbook/playbook-example.json')
            + ['plans' => $example['plans'], 'hands' => $example['hands']];
    }

    /**
     * @param array<string, mixed> $book
     *
     * @return list<array<string, string>>
     */
    private static function faults(array $book): array
    {
        return (new CyberpunkJsonSchemaValidator())->validate($book, self::schema());
    }

    /** @return array<string, mixed> */
    private static function example(): array
    {
        return self::json('document/playbook/hands-example.json');
    }

    /** @return array<string, mixed> */
    private static function schema(): array
    {
        return self::json('Resources/Schema/Playbook.schema.json');
    }

    /** @return array<string, mixed> */
    private static function json(string $file): array
    {
        return json_decode(self::text($file), true, 512, \JSON_THROW_ON_ERROR);
    }

    private static function text(string $file): string
    {
        return (string) file_get_contents(self::PLUGIN.$file);
    }
}
