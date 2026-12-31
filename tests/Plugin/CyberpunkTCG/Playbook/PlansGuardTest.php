<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Playbook\DeckPlaybook;
use App\Plugin\CyberpunkTCG\Playbook\DiscardedPlays;
use App\Plugin\CyberpunkTCG\Playbook\PlaybookGuard;
use App\Plugin\CyberpunkTCG\Playbook\PlayLibrary;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What the schema cannot say of the plans of a playbook (cyberpunk E18/3.1, `document/playbook/README.md#plan-garde`):
 * each count, order or mark touched by hand is named, and by its own path.
 */
final class PlansGuardTest extends TestCase
{
    public function testTheDerivedOneIsTaken(): void
    {
        self::assertSame([], self::faults(static function (array &$playbook): void {
        }));
    }

    /** @param \Closure(array<string, mixed>): void $break */
    #[DataProvider('broken')]
    public function testAPlanTouchedByHandIsNamed(\Closure $break, string $path): void
    {
        $faults = self::faults($break);
        self::assertArrayHasKey($path, $faults, json_encode($faults, \JSON_THROW_ON_ERROR));
    }

    /** @return iterable<string, array{\Closure, string}> */
    public static function broken(): iterable
    {
        $at = '$.plans.matchups[0].first';
        $answer = static fn (callable $change): \Closure => static function (array &$playbook) use ($change): void {
            $change($playbook['plans']['matchups'][0]['first']);
        };
        // The third plan of `bbg`, first: *River Ward + Zetatech, then Live With the Aftermath*; the fourth, its start.
        $plan = static fn (int $rank, callable $change): \Closure => $answer(
            static function (array &$of) use ($rank, $change): void {
                $change($of['plans'][$rank]);
            },
        );

        yield 'a signature the list did not face' => [static function (array &$playbook): void {
            $playbook['plans']['matchups'][0]['signature'] = 'zzz';
        }, '$.plans.matchups'];
        yield 'a campaign it did not play' => [$answer(static function (array &$of): void {
            $of['campaigns'] = ['000000000001'];
        }), $at.'.campaigns'];
        yield 'games no campaign played' => [$answer(static function (array &$of): void {
            ++$of['games'];
        }), $at.'.games'];
        yield 'journeys cut, out of order' => [$answer(static function (array &$of): void {
            $of['others'] = array_reverse($of['others']);
        }), $at.'.others'];
        yield 'two plans exchanged' => [$answer(static function (array &$of): void {
            [$of['plans'][0], $of['plans'][1]] = [$of['plans'][1], $of['plans'][0]];
        }), $at.'.plans[1]'];
        yield 'a plan without its start' => [$answer(static function (array &$of): void {
            unset($of['plans'][3]);
            $of['plans'] = array_values($of['plans']);
        }), $at.'.plans[2].steps'];
        yield 'a line that is not the first of the longer plans' => [$plan(3, static function (array &$of): void {
            $of['line'][1]['pool'] = ['mantis-blades'];
        }), $at.'.plans[3].line'];
        yield 'a line held by a plan that has none' => [$plan(2, static function (array &$of): void {
            $of['outcomes']['held'] = ['games' => 0, 'wins' => 0, 'value' => ['total' => 0, 'inWins' => 0]];
        }), $at.'.plans[2].outcomes.held'];
        yield 'issues that are not its games' => [$plan(0, static function (array &$of): void {
            ++$of['outcomes']['break']['games'];
        }), $at.'.plans[0].outcomes'];
        yield 'a DRIFT that is the line' => [$plan(3, static function (array &$of): void {
            $of['outcomes']['drifts'] = [['games' => 0] + $of['line'][1] + $of['outcomes']['held']];
        }), $at.'.plans[3].outcomes.drifts[0]'];
        yield 'a plan opened after a BREAK, not marked as the line' => [$plan(3, static function (array &$of): void {
            unset($of['outcomes']['break']['after']['opened'][0]['onLine']);
        }), $at.'.plans[3].outcomes.break.after.opened[0].onLine'];
        yield 'BREAKs that did not all open or not' => [$plan(3, static function (array &$of): void {
            ++$of['outcomes']['break']['after']['notOpened']['games'];
        }), $at.'.plans[3].outcomes.break.after.opened'];
        yield 'an example too few' => [$plan(0, static function (array &$of): void {
            array_pop($of['examples']);
        }), $at.'.plans[0].examples'];
        yield 'the opponents of a plan against one' => [$plan(0, static function (array &$of): void {
            $of['signatures'] = ['bbg'];
        }), $at.'.plans[0].signatures'];
        yield 'a generalist plan that is not the sum' => [static function (array &$playbook): void {
            ++$playbook['plans']['generalist']['second']['plans'][1]['value']['inWins'];
        }, '$.plans.generalist.second.plans[1]'];
        yield 'a generalist plan of a position, without one opponent' => [static function (array &$playbook): void {
            $playbook['plans']['matchups'][1]['second'] = ['answer' => 'unwritten'];
        }, '$.plans.generalist.second'];
    }

    /** The reply of each game of a start is known beside the plans. */
    public function testAHeldDriftThatLosesAReplyIsNamed(): void
    {
        $lost = static function (array &$playbook): void {
            foreach ($playbook['starts'] as $rank => $start) {
                foreach ($start['matchups'] as $at => $answers) {
                    if ([] !== ($answers['first']['outcomes']['heldDrifts'] ?? [])) {
                        $playbook['starts'][$rank]['matchups'][$at]['first']['outcomes']['heldDrifts'] = [];

                        return;
                    }
                }
            }
        };
        $faults = self::faults($lost);
        self::assertCount(1, $faults);
        self::assertStringEndsWith('.outcomes.heldDrifts', (string) array_key_first($faults));
        self::assertStringStartsWith('les contres font ', $faults[(string) array_key_first($faults)]);
    }

    /**
     * @param \Closure(array<string, mixed>): void $change
     *
     * @return array<string, string>
     */
    private static function faults(\Closure $change): array
    {
        $campaigns = [ShortCampaign::planning()];
        $playbook = ShortCampaign::playbook($campaigns);
        $change($playbook);
        $playbook['fingerprint'] = DeckPlaybook::fingerprint($playbook);

        return iterator_to_array(PlaybookGuard::violations(
            $playbook,
            (new PlayLibrary())->of($campaigns, DiscardedPlays::none()),
        ));
    }
}
