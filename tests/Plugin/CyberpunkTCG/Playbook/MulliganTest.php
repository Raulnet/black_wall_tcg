<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Playbook\AskedHand;
use App\Plugin\CyberpunkTCG\Playbook\Mulligan;
use App\Plugin\CyberpunkTCG\Playbook\PlayIndex;
use App\Plugin\CyberpunkTCG\Playbook\PlayPools;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * {@see Mulligan} on the playbook of the example of the opening hand (cyberpunk E18/2.3,
 * `document/playbook/README.md#main-reponse`): its five answers, then the edges of the contract, one at a time.
 *
 * @phpstan-import-type Index from PlayIndex
 */
final class MulliganTest extends TestCase
{
    private const string PLUGIN = __DIR__.'/../../../../src/Plugin/CyberpunkTCG/';

    private const string RIVER = 'river-ward-detective-on-the-hunt';

    /** No plan of the example is opened or approached by it. */
    private const array NOTHING = [
        'cyberpsychosis', 'mandibular-upgrade', 'mantis-blades', 'mantis-blades', 'secondhand-bombus', 'sketchy-ripper',
    ];

    public function testTheFiveHandsOfTheExampleHaveTheirAnswer(): void
    {
        $mulligan = new Mulligan(self::book());
        $asked = self::json('document/playbook/hands-example.json')['asked'];
        self::assertCount(5, $asked);
        foreach ($asked as $one) {
            self::assertSame($one['answer'], $mulligan->answer(new AskedHand(
                $one['signature'],
                $one['position'],
                $one['hand'],
                $one['board'],
                $one['faceDown'],
                $one['turn'],
            )), $one['case']);
        }
    }

    /** What the hand and the board complete or approach there is what the index says of the same cards. */
    public function testItReadsAPoolAsTheIndexDoes(): void
    {
        $book = self::book();
        /** @var Index $index */
        $index = self::json('Resources/Plays/index.json');
        $pools = new PlayPools($index);
        $plans = $book['plans']['matchups'][0]['second']['plans'];
        foreach (self::json('document/playbook/hands-example.json')['asked'] as $one) {
            $answer = self::ask($book, $one['hand']);
            $of = $pools->of(array_values([...$one['hand'], ...$one['board']]));
            $complete = array_column($of['complete'], 'cards');
            foreach ($plans as $rank => $plan) {
                self::assertSame(
                    \in_array($plan['steps'][0]['pool'], $complete, true),
                    \in_array($rank, array_column($answer['opened'], 'plan'), true),
                );
            }
            $approached = array_column($of['approached'], 'missing');
            foreach ($answer['beliefs'] as $belief) {
                $at = array_search($belief['pool'], array_column($of['approached'], 'cards'), true);
                self::assertIsInt($at);
                self::assertSame($approached[$at], $belief['missing']);
            }
        }
    }

    public function testAMissingWeightIsNeverZero(): void
    {
        $book = self::book();
        $hand = [...\array_slice(self::NOTHING, 0, 5), 'zetatech-faceplate'];
        $measured = self::ask($book, $hand);
        self::weigh($book, 'sketchy-ripper', null);

        // The hand does not hold it: it keeps its value, the redraw has none.
        $answer = self::ask($book, $hand);
        self::assertSame('unmeasured', $answer['decision']);
        self::assertSame($measured['value'], $answer['value']);
        self::assertNull($answer['redraw']);
        self::assertSame(['sketchy-ripper'], $answer['unweighed']);
        self::assertNull(self::ask($book, self::NOTHING)['value']);
        // Its plans and its chances are given all the same.
        self::assertNotSame([], $answer['opened']);
        self::assertSame($measured['opened'], $answer['opened']);
        self::assertSame($measured['beliefs'], $answer['beliefs']);

        self::weigh($book, 'sketchy-ripper', 0);
        self::assertNotSame('unmeasured', self::ask($book, self::NOTHING)['decision']);
    }

    public function testASecondCopyCountsForNothing(): void
    {
        $three = \array_slice(self::NOTHING, 0, 3);
        $once = self::ask(self::book(), [...$three, 'heywood-ripperdoc', 'secondhand-bombus', 'sketchy-ripper']);
        $twice = self::ask(self::book(), [...$three, 'heywood-ripperdoc', 'mantis-blades', 'sketchy-ripper']);
        // Mantis Blades 2.08, Mandibular Upgrade 0, Cyberpsychosis −4.96, Sketchy Ripper 5.88, Heywood −17.65,
        // then Bombus 2.48 or a second Mantis Blades.
        self::assertSame(-12.17, $once['value']);
        self::assertSame(-14.65, $twice['value']);
    }

    public function testAtTheSameValueTheHandIsKept(): void
    {
        $book = self::book();
        self::weigh($book, null, 0);
        $answer = self::ask($book, self::NOTHING);
        self::assertSame([0, 0, 'keep'], [$answer['value'], $answer['redraw'], $answer['decision']]);

        // 3 copies among 40: 0.10 × 0.394332 is written 0.04.
        self::weigh($book, 'zetatech-faceplate', 0.1);
        $answer = self::ask($book, self::NOTHING);
        self::assertSame([0, 0.04, 'mulligan'], [$answer['value'], $answer['redraw'], $answer['decision']]);
    }

    public function testAFaceDownLegendIsThereAndNamed(): void
    {
        $hand = [...\array_slice(self::NOTHING, 0, 5), 'zetatech-faceplate'];
        $legends = self::book()['deck']['legends'];
        $mulligan = new Mulligan(self::book());
        $hidden = $mulligan->answer(new AskedHand('bbg', 'second', $hand, $legends, $legends));
        $shown = $mulligan->answer(new AskedHand('bbg', 'second', $hand, $legends, []));

        self::assertSame([0, 1, 2, 3], array_column($hidden['opened'], 'plan'));
        self::assertSame([self::RIVER], $hidden['opened'][0]['faceDown']);
        self::assertSame([], $shown['opened'][0]['faceDown']);
        // Turned up or not changes no value, no chance and no plan.
        self::assertSame(
            array_column($shown['opened'], 'missing', 'plan'),
            array_column($hidden['opened'], 'missing', 'plan'),
        );
        self::assertSame($shown['beliefs'], $hidden['beliefs']);
        self::assertSame([$shown['value'], $shown['functional']], [$hidden['value'], $hidden['functional']]);

        // Gone from the board, no draw brings it back: the plan is neither opened nor believed in.
        $without = $mulligan->answer(new AskedHand('bbg', 'second', $hand, [], []));
        self::assertSame([], $without['opened']);
        self::assertSame([], $without['beliefs']);
    }

    public function testAHandMayLeaveNoBelief(): void
    {
        $book = self::book();
        // River Ward is on the board: without the plans it starts, nothing is approached.
        $plans = &$book['plans']['matchups'][0]['second']['plans'];
        $plans = \array_slice($plans, 4);
        $answer = self::ask($book, self::NOTHING);
        self::assertSame([[], []], [$answer['opened'], $answer['beliefs']]);
        self::assertFalse($answer['functional']);
        self::assertNotSame('unmeasured', $answer['decision']);
    }

    /** One draw brings one card: two missing at turn 1 is a nil chance, at turn 2 it no longer is. */
    public function testABeliefEndsWhenItsChanceIsNil(): void
    {
        $book = self::book();
        $hand = [...\array_slice(self::NOTHING, 0, 5), 'adrenaline-converter'];
        self::assertSame([[0, 1, 2, 3]], array_column(self::ask($book, $hand)['beliefs'], 'plans'));

        $plan = &$book['plans']['matchups'][0]['second']['plans'][5];
        $plan['steps'][0]['startTurn']['total'] = 3 * $plan['games'] - 1;
        $belief = self::ask($book, $hand)['beliefs'][1];
        self::assertSame([[5], 2], [$belief['plans'], $belief['turn']]);
        self::assertSame(['6th-street-recruits', 'satori-sword-of-saburo'], $belief['missing']);
        // 2 copies × 3 copies among the C(34, 2) pairs.
        self::assertSame(round(6 / 561, 6), $belief['chance']);
    }

    /** The weights and the plans fall back on all the opponents each on its own, and the answer says so. */
    public function testAnUnwrittenPositionFallsBack(): void
    {
        $book = self::book();
        $known = self::ask($book, self::NOTHING);
        foreach (['zzz', null] as $signature) {
            $answer = self::ask($book, self::NOTHING, $signature);
            self::assertSame(['generalist', 'generalist'], [$answer['weights'], $answer['plans']]);
            self::assertSame($book['hands']['generalist']['second']['redraw'], $answer['redraw']);
        }

        $book['hands']['matchups'][0]['second'] = ['answer' => 'unwritten'];
        $answer = self::ask($book, self::NOTHING);
        self::assertSame(['generalist', 'bbg'], [$answer['weights'], $answer['plans']]);
        self::assertSame($known['beliefs'], $answer['beliefs']);

        // In first, the example has nothing at all: that is said too.
        $legends = $book['deck']['legends'];
        $none = (new Mulligan($book))->answer(new AskedHand('bbg', 'first', self::NOTHING, $legends, $legends));
        self::assertSame(array_column($book['hands']['cards'], 'card'), $none['unweighed']);
        self::assertSame(
            ['generalist', 'generalist', 'unmeasured', null, null, null, [], []],
            [
                $none['weights'], $none['plans'], $none['decision'], $none['value'], $none['redraw'],
                $none['functional'], $none['opened'], $none['beliefs'],
            ],
        );
    }

    /**
     * A plan of seven pieces: its ultimate hand is that of the weights beside it, not of those of the answer, unless
     * none is written there.
     */
    public function testTheUltimateHandIsTheOneWrittenBesideThePlan(): void
    {
        $book = self::book();
        $hand = [
            '6th-street-recruits', 'dexter-deshawn-one-last-chance', 'live-with-the-aftermath',
            'meredith-stout-stone-cold-corpo', 'satori-sword-of-saburo', 'zetatech-faceplate',
        ];
        $book['plans']['generalist']['second']['plans'][3]['steps'][3]['pool'][] = 'sketchy-ripper';
        $book['plans']['matchups'][0]['second']['plans'][3]['steps'][3]['pool'][] = 'sketchy-ripper';
        self::weigh($book, 'sketchy-ripper', -50);
        foreach ($book['hands']['generalist']['second']['cards'] as &$card) {
            $card['weight'] = 'sketchy-ripper' === $card['card'] ? 50 : $card['weight'];
        }
        unset($card);

        self::assertTrue(self::ask($book, $hand)['opened'][3]['ultimate']);
        // Against `rrg` the plans are those of all the opponents, and so is their ultimate hand; the weights are its
        // own, where Sketchy Ripper has none.
        $answer = self::ask($book, $hand, 'rrg');
        self::assertSame(['rrg', 'generalist'], [$answer['weights'], $answer['plans']]);
        self::assertFalse($answer['opened'][3]['ultimate']);

        $book['hands']['matchups'][0]['second'] = ['answer' => 'unwritten'];
        $answer = self::ask($book, $hand);
        self::assertSame(['generalist', 'bbg'], [$answer['weights'], $answer['plans']]);
        self::assertFalse($answer['opened'][3]['ultimate']);
    }

    /** @param array<string, mixed> $asked */
    #[DataProvider('refused')]
    public function testAnotherHandIsRefused(array $asked, string $named): void
    {
        $legends = self::book()['deck']['legends'];
        $asked += [
            'signature' => 'bbg', 'position' => 'second', 'hand' => self::NOTHING, 'board' => $legends,
            'faceDown' => $legends, 'turn' => 0,
        ];
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($named);
        (new Mulligan(self::book()))->answer(new AskedHand(...$asked));
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function refused(): iterable
    {
        yield 'five cards' => [['hand' => \array_slice(self::NOTHING, 1)], '5 cartes en main au lieu de 6'];
        yield 'a card of another list' => [
            ['hand' => [...\array_slice(self::NOTHING, 1), 'kiroshi-optics']],
            'kiroshi-optics : 1 en main, 0 dans le main deck',
        ];
        yield 'more copies than the list has' => [
            ['hand' => [...\array_slice(self::NOTHING, 1), 'sketchy-ripper']],
            'sketchy-ripper : 2 en main, 1 dans le main deck',
        ];
        yield 'a Legend in the hand' => [
            ['hand' => [...\array_slice(self::NOTHING, 1), self::RIVER]],
            self::RIVER.' : 1 en main, 0 dans le main deck',
        ];
        yield 'a card of the main deck on the board' => [
            ['board' => ['zetatech-faceplate'], 'faceDown' => []],
            'zetatech-faceplate : sur le board, et n\'est pas une Legend de la liste',
        ];
        yield 'a face-down Legend that is not there' => [
            ['board' => [], 'faceDown' => [self::RIVER]],
            self::RIVER.' : face cachée, et n\'est pas sur le board',
        ];
        yield 'a later turn' => [['turn' => 3], 'tour 3'];
        yield 'a third position' => [['position' => 'third'], 'position « third »'];
    }

    public function testAPlaybookWithoutHandsIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Mulligan(self::json('document/playbook/playbook-example.json'));
    }

    public function testAPlanWhoseFirstStepIsNotWrittenAloneIsRefused(): void
    {
        $book = self::book();
        $plans = &$book['plans']['matchups'][0]['second']['plans'];
        $plans = \array_slice($plans, 1);
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('rang 0');
        self::ask($book, self::NOTHING);
    }

    /**
     * @param array<string, mixed> $book
     * @param list<string>         $hand
     *
     * @return array<string, mixed> in second, the three Legends face down
     */
    private static function ask(array $book, array $hand, ?string $signature = 'bbg'): array
    {
        $legends = $book['deck']['legends'];

        return (new Mulligan($book))->answer(new AskedHand($signature, 'second', $hand, $legends, $legends));
    }

    /** @param array<string, mixed> $book the weight of a card against `bbg`, or of all of them */
    private static function weigh(array &$book, ?string $card, int|float|null $weight): void
    {
        foreach ($book['hands']['matchups'][0]['second']['cards'] as &$line) {
            if (null === $card || $card === $line['card']) {
                $line['weight'] = $weight;
            }
        }
    }

    /** @return array<string, mixed> */
    private static function book(): array
    {
        $example = self::json('document/playbook/hands-example.json');

        return self::json('document/playbook/playbook-example.json')
            + ['plans' => $example['plans'], 'hands' => $example['hands']];
    }

    /** @return array<string, mixed> */
    private static function json(string $file): array
    {
        return json_decode((string) file_get_contents(self::PLUGIN.$file), true, 512, \JSON_THROW_ON_ERROR);
    }
}
