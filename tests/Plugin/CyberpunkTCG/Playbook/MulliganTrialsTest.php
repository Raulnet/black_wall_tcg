<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Playbook\AskedHand;
use App\Plugin\CyberpunkTCG\Playbook\Mulligan;
use App\Plugin\CyberpunkTCG\Playbook\Trial\DealtHands;
use App\Plugin\CyberpunkTCG\Playbook\Trial\HandTrial;
use App\Plugin\CyberpunkTCG\Playbook\Trial\HandValue;
use App\Plugin\CyberpunkTCG\Playbook\Trial\MulliganTrials;
use App\Plugin\CyberpunkTCG\Playbook\Trial\TrialCounts;
use App\Plugin\CyberpunkTCG\Playbook\Trial\TrialTables;
use PHPUnit\Framework\TestCase;

/**
 * The answer to a mulligan confronted with the games (cyberpunk E18/3.3, `document/playbook/README.md#confronter`), on
 * the hands of the example, then on a real short campaign ({@see ShortCampaign::dealing()}), whose counts are made
 * again here from its synthesis.
 *
 * @phpstan-import-type Dealt from DealtHands
 */
final class MulliganTrialsTest extends TestCase
{
    private const string PLUGIN = __DIR__.'/../../../../src/Plugin/CyberpunkTCG/';

    /** The two hands of the example the weights answer the other way round, with the games given to each here. */
    public function testAHandOfTheExampleAgreesAndAnotherDoesNot(): void
    {
        $asked = array_column(self::json('document/playbook/hands-example.json')['asked'], null, 'case');
        // Worth 49.40 and −37.74 for a redraw at 5.21: keep one, change the other. Both won more when kept.
        $trials = new MulliganTrials(self::example(), new DealtHands(['bbg' => ['second' => [
            self::dealt($asked['ultimate']['hand'], [4, 3], [4, 1]),
            self::dealt($asked['to change']['hand'], [4, 3], [4, 2]),
        ]]]));
        [$agreed, $disagreed] = $trials->at('bbg', 'second');

        self::assertSame([Mulligan::KEEP, 49.4, 5.21], array_values($agreed->given));
        self::assertSame([Mulligan::KEEP, 50], [$agreed->measured(), $agreed->gap()]);
        self::assertSame(HandTrial::AGREED, $agreed->verdict($agreed->given));
        self::assertSame([Mulligan::CHANGE, -37.74, 5.21], array_values($disagreed->given));
        self::assertSame([Mulligan::KEEP, 25], [$disagreed->measured(), $disagreed->gap()]);
        self::assertSame(HandTrial::DISAGREED, $disagreed->verdict($disagreed->given));
        self::assertSame([false, true], [$agreed->repeats(), $disagreed->repeats()]);

        self::assertSame(
            ['hands' => 2, 'games' => 16, 'unmeasured' => 0, 'unsettled' => 0, 'settled' => 2, 'agreed' => 1,
                'keptWrongly' => 0, 'changedWrongly' => 1, 'keepWins' => 2],
            TrialCounts::agreement([$agreed, $disagreed], MulliganTrials::GIVEN),
        );
    }

    /** As many wins on both sides, or a side never played: no answer is right or wrong. */
    public function testAMeasureMaySayNothing(): void
    {
        $hand = self::json('document/playbook/hands-example.json')['asked'][0]['hand'];
        foreach ([[[4, 2], [2, 1], 0], [[4, 3], [0, 0], null]] as [$kept, $changed, $gap]) {
            $dealt = new DealtHands(['bbg' => ['second' => [self::dealt($hand, $kept, $changed)]]]);
            $trial = (new MulliganTrials(self::example(), $dealt))->at('bbg', 'second')[0];
            self::assertSame([HandTrial::UNSETTLED, $gap], [$trial->measured(), $trial->gap()]);
            self::assertSame(HandTrial::UNSETTLED, $trial->verdict($trial->given));
            $count = TrialCounts::agreement([$trial], MulliganTrials::GIVEN);
            self::assertSame([1, 0], [$count['unsettled'], $count['settled']]);
        }
    }

    /** Against `rrg` the example has a card without a weight: the computation has no answer, whatever the games say. */
    public function testAnUnmeasuredAnswerIsCountedApart(): void
    {
        $hand = self::json('document/playbook/hands-example.json')['asked'][0]['hand'];
        $dealt = new DealtHands(['rrg' => ['second' => [self::dealt($hand, [4, 3], [4, 1])]]]);
        $trials = new MulliganTrials(self::example(), $dealt);
        $at = $trials->at('rrg', 'second');

        self::assertSame(Mulligan::UNMEASURED, $at[0]->verdict($at[0]->given));
        self::assertSame(1, TrialCounts::agreement($at, MulliganTrials::GIVEN)['unmeasured']);
        self::assertSame([], $trials->values('rrg', 'second', $at, MulliganTrials::GIVEN));
    }

    /** Every hand of the real campaign, its games added up here, its answer asked of the playbook. */
    public function testEveryHandOfAShortCampaignIsReadFromItsGames(): void
    {
        $campaign = ShortCampaign::dealing();
        $playbook = ShortCampaign::playbook([$campaign]);
        $trials = new MulliganTrials($playbook, DealtHands::of($playbook, [$campaign]));
        $mulligan = new Mulligan($playbook);
        $legends = $playbook['deck']['legends'];
        $agreed = $settled = 0;
        foreach (self::games('first') as $name => [$kept, $changed]) {
            $hand = explode(' ', $name);
            $trial = self::only($trials->at(null, 'first'), $hand);
            self::assertSame([$kept, $changed], [array_values($trial->kept), array_values($trial->changed)]);
            $answer = $mulligan->answer(new AskedHand(null, 'first', $hand, $legends, $legends));
            self::assertSame([$answer['decision'], $answer['value'], $answer['redraw']], array_values($trial->given));
            $gap = $kept[1] / $kept[0] - $changed[1] / $changed[0];
            if (0.0 !== (float) $gap) {
                ++$settled;
                $agreed += ($gap > 0) === ('keep' === $answer['decision']) ? 1 : 0;
            }
        }
        $count = TrialCounts::agreement($trials->at(null, 'first'), MulliganTrials::GIVEN);
        self::assertSame([$settled, $agreed], [$count['settled'], $count['agreed']]);
        // It has both an agreement and a disagreement, and no hand was changed when playing second.
        self::assertSame([31, 20, 15], [$count['hands'], $settled, $agreed]);
        self::assertSame(0, TrialCounts::agreement($trials->at(null, 'second'), MulliganTrials::GIVEN)['settled']);
        self::assertSame([], $trials->values(null, 'second', $trials->at(null, 'second'), MulliganTrials::GIVEN));
    }

    /** Its weights without a hand are those of the campaign where nobody kept that hand. */
    public function testAHandIsAnsweredWithoutItsOwnGames(): void
    {
        $campaign = ShortCampaign::dealing();
        $playbook = ShortCampaign::playbook([$campaign]);
        $trials = (new MulliganTrials($playbook, DealtHands::of($playbook, [$campaign])))->at('bbg', 'first');
        $moved = 0;
        foreach (\array_slice($trials, 0, 4) as $trial) {
            $kept = static fn (array $row): bool => $row['hand'] !== $trial->hand;
            $without = ShortCampaign::playbook([ShortCampaign::dealing(static function (array $of) use ($kept): array {
                $rows = &$of['opponents'][0]['first']['openingHand']['hands'];
                $rows = array_values(array_filter($rows, $kept));

                return $of;
            })]);
            $legends = $playbook['deck']['legends'];
            $answer = (new Mulligan($without))->answer(new AskedHand('bbg', 'first', $trial->hand, $legends, $legends));
            self::assertSame(
                [$answer['decision'], $answer['value'], $answer['redraw']],
                array_values($trial->without),
            );
            $moved += $trial->without === $trial->given ? 0 : 1;
        }
        self::assertSame(4, $moved);
    }

    /** Predicted: the sum less the redraw. Measured: its wins less those of every changed hand. */
    public function testTheValueOfAHandIsConfrontedByNumberOfPieces(): void
    {
        $campaign = ShortCampaign::dealing();
        $playbook = ShortCampaign::playbook([$campaign]);
        $trials = new MulliganTrials($playbook, DealtHands::of($playbook, [$campaign]));
        $at = $trials->at(null, 'first');
        $changed = array_column(self::games('first'), 1);
        $rate = array_sum(array_column($changed, 1)) / array_sum(array_column($changed, 0));
        $values = $trials->values(null, 'first', $at, MulliganTrials::GIVEN);
        self::assertCount(\count($at), $values);
        foreach ($at as $rank => $trial) {
            $predicted = round($trial->given['value'] - $trial->given['redraw'], 2);
            self::assertSame($predicted, (float) $values[$rank]->predicted);
            self::assertEqualsWithDelta(
                100 * ($trial->kept['wins'] / $trial->kept['games'] - $rate),
                $values[$rank]->measured,
                0.005,
            );
            self::assertSame($trial->pieces, $values[$rank]->pieces);
        }
        $received = $trials->values(null, 'first', $at, MulliganTrials::RECEIVED);
        self::assertSame(64, array_sum(array_map(static fn (HandValue $value): int => $value->games, $received)));

        $gaps = TrialCounts::gaps($values);
        self::assertNull($gaps[\count($gaps) - 1]['pieces']);
        self::assertSame(31, array_sum(array_column(\array_slice($gaps, 0, -1), 'hands')));
    }

    public function testTheGapIsAMeanOfTheHands(): void
    {
        self::assertSame([], TrialCounts::gaps([]));
        self::assertSame(
            [
                ['pieces' => 0, 'hands' => 1, 'games' => 2, 'bias' => -10, 'error' => 10, 'none' => 5],
                ['pieces' => 2, 'hands' => 2, 'games' => 8, 'bias' => 1, 'error' => 3, 'none' => 7],
                ['pieces' => null, 'hands' => 3, 'games' => 10, 'bias' => -2.67, 'error' => 5.33, 'none' => 6.33],
            ],
            TrialCounts::gaps([
                new HandValue(2, false, 4, 10, 6),
                new HandValue(0, false, 2, -5, 5),
                new HandValue(2, true, 4, -10, -8),
            ]),
        );
    }

    /** Two pieces of two plans are not two pieces of one, a second copy is no second piece, a Legend is in no hand. */
    public function testThePiecesHeldAreThoseOfOnePlan(): void
    {
        $playbook = self::example();
        $plan = $playbook['plans']['matchups'][0]['second']['plans'][0];
        $playbook['plans']['matchups'][0]['second']['plans'] = [
            ['steps' => [
                ['pool' => ['river-ward-detective-on-the-hunt', 'zetatech-faceplate']] + $plan['steps'][0],
            ]] + $plan,
            ['steps' => [
                ['pool' => ['mandibular-upgrade', 'mantis-blades']] + $plan['steps'][0],
            ]] + $plan,
        ];
        foreach ([
            0 => ['cyberpsychosis', 'cyberpsychosis', 'dexter-deshawn-one-last-chance', 'heywood-ripperdoc',
                'secondhand-bombus', 'sketchy-ripper'],
            1 => ['cyberpsychosis', 'cyberpsychosis', 'heywood-ripperdoc', 'mandibular-upgrade', 'mandibular-upgrade',
                'zetatech-faceplate'],
            2 => ['cyberpsychosis', 'cyberpsychosis', 'heywood-ripperdoc', 'mandibular-upgrade', 'mantis-blades',
                'zetatech-faceplate'],
        ] as $pieces => $hand) {
            $dealt = new DealtHands(['bbg' => ['second' => [self::dealt($hand, [4, 2], [4, 1])]]]);
            self::assertSame($pieces, (new MulliganTrials($playbook, $dealt))->at('bbg', 'second')[0]->pieces);
        }
    }

    public function testTheSameCampaignTwiceCountsOnceAndAnotherListIsLeft(): void
    {
        $campaign = ShortCampaign::dealing();
        $playbook = ShortCampaign::playbook([$campaign]);

        $given = [ShortCampaign::faced(), $campaign, ShortCampaign::played(), ShortCampaign::dealing()];
        self::assertEquals(DealtHands::of($playbook, [$campaign]), DealtHands::of($playbook, $given));
    }

    public function testACampaignThatIsNotThereIsNamed(): void
    {
        $playbook = ShortCampaign::playbook([ShortCampaign::dealing()]);
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($playbook['hands']['generalist']['first']['campaigns'][0]
            ?? $playbook['hands']['matchups'][0]['first']['campaigns'][0]);
        DealtHands::of($playbook, []);
    }

    public function testAPlaybookOfOtherHandsIsRefused(): void
    {
        $campaign = ShortCampaign::dealing();
        $playbook = ShortCampaign::playbook([$campaign]);
        --$playbook['hands']['matchups'][1]['second']['kept']['wins'];
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('(rrg, second)');
        DealtHands::of($playbook, [$campaign]);
    }

    /** Twice the same bytes, and a hand that disagrees is named. */
    public function testItsTablesAreTheSameTwice(): void
    {
        $read = static function (): string {
            $campaign = ShortCampaign::dealing();
            $playbook = ShortCampaign::playbook([$campaign]);
            $tables = new TrialTables($playbook, new MulliganTrials($playbook, DealtHands::of($playbook, [$campaign])));

            return json_encode([
                $tables->agreement(), $tables->agreement('bbg'), $tables->repeats(),
                $tables->gaps(), $tables->gaps('rrg'),
                $tables->hands(null, 'first'), $tables->hands('bbg', 'second'), $tables->played(null, 'first'),
            ], \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE);
        };
        $once = $read();
        self::assertSame($once, $read());
        // Those of the first position: no hand was changed in the second, so none disagrees there.
        self::assertSame(5, substr_count($once, '. DÉSACCORD : '));
    }

    /**
     * The games and wins of each hand that was kept, then those where it was changed, read from the synthesis.
     *
     * @return array<string, array{array{int, int}, array{int, int}}>
     */
    private static function games(string $position): array
    {
        $hands = [];
        foreach (ShortCampaign::dealing()->getSynthesis()['opponents'] ?? [] as $opponent) {
            foreach ($opponent[$position]['openingHand']['hands'] as $row) {
                $of = &$hands[implode(' ', $row['hand'])];
                $of ??= [[0, 0], [0, 0]];
                foreach (['kept', 'mulliganed'] as $at => $fate) {
                    $of[$at][0] += $row[$fate]['games'];
                    $of[$at][1] += $row[$fate]['wins'];
                }
                unset($of);
            }
        }

        return array_filter($hands, static fn (array $of): bool => 0 !== $of[0][0]);
    }

    /**
     * @param list<HandTrial> $trials
     * @param list<string>    $hand
     */
    private static function only(array $trials, array $hand): HandTrial
    {
        $found = array_values(array_filter($trials, static fn (HandTrial $trial): bool => $hand === $trial->hand));
        self::assertCount(1, $found);

        return $found[0];
    }

    /**
     * @param list<string>    $hand
     * @param array{int, int} $kept
     * @param array{int, int} $changed
     *
     * @return Dealt
     */
    private static function dealt(array $hand, array $kept, array $changed): array
    {
        return [
            'hand' => $hand,
            'kept' => ['games' => $kept[0], 'wins' => $kept[1]],
            'mulliganed' => ['games' => $changed[0], 'wins' => $changed[1]],
            'received' => ['games' => 0, 'wins' => 0],
        ];
    }

    /** @return array<string, mixed> the playbook of the example, with the plans and the hands of the example */
    private static function example(): array
    {
        $example = self::json('document/playbook/hands-example.json');

        return ['plans' => $example['plans'], 'hands' => $example['hands']]
            + self::json('document/playbook/playbook-example.json');
    }

    /** @return array<string, mixed> */
    private static function json(string $file): array
    {
        return json_decode((string) file_get_contents(self::PLUGIN.$file), true, 512, \JSON_THROW_ON_ERROR);
    }
}
