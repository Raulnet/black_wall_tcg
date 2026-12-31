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
 * What the schema cannot say of the opening hand of a playbook (cyberpunk E18/3.2,
 * `document/playbook/README.md#main-garde`): each number touched by hand is named, and by its own path.
 */
final class HandsGuardTest extends TestCase
{
    public function testTheDerivedOneIsTaken(): void
    {
        self::assertSame([], self::faults(static function (array &$playbook): void {
        }));
    }

    /** @param \Closure(array<string, mixed>): void $break */
    #[DataProvider('broken')]
    public function testANumberTouchedByHandIsNamed(\Closure $break, string $path): void
    {
        $faults = self::faults($break);
        self::assertArrayHasKey($path, $faults, json_encode($faults, \JSON_THROW_ON_ERROR));
    }

    /** @return iterable<string, array{\Closure, string}> */
    public static function broken(): iterable
    {
        $at = '$.hands.matchups[0].first';
        $answer = static fn (callable $change): \Closure => static function (array &$playbook) use ($change): void {
            $change($playbook['hands']['matchups'][0]['first']);
        };

        yield 'a card of the deck out of order' => [static function (array &$playbook): void {
            $playbook['hands']['cards'] = array_reverse($playbook['hands']['cards']);
        }, '$.hands.cards'];
        yield 'a Legend in the main deck' => [static function (array &$playbook): void {
            $playbook['deck']['legends'][0] = $playbook['hands']['cards'][0]['card'];
        }, '$.hands.cards'];
        yield 'a signature the list did not face' => [static function (array &$playbook): void {
            $playbook['hands']['matchups'][0]['signature'] = 'zzz';
        }, '$.hands.matchups'];
        yield 'another functional hand' => [static function (array &$playbook): void {
            $playbook['hands']['functional']['second'] = null;
        }, '$.hands.functional.second'];
        yield 'a campaign it did not play' => [$answer(static function (array &$of): void {
            $of['campaigns'] = ['000000000001'];
        }), $at.'.campaigns'];
        yield 'a card left out' => [$answer(static function (array &$of): void {
            array_pop($of['cards']);
        }), $at.'.cards'];
        yield 'more hands than games' => [$answer(static function (array &$of): void {
            $of['kept']['hands'] = 33;
        }), $at.'.kept'];
        yield 'more games than its campaigns' => [$answer(static function (array &$of): void {
            $of['kept']['games'] = 1000;
        }), $at.'.kept'];
        yield 'more wins with the card than in all the kept hands' => [$answer(static function (array &$of): void {
            $of['cards'][0]['wins'] = $of['kept']['wins'] + 1;
        }), $at.'.cards[0]'];
        yield 'games without a hand' => [$answer(static function (array &$of): void {
            $of['cards'][0]['hands'] = 0;
        }), $at.'.cards[0]'];
        yield 'another weight' => [$answer(static function (array &$of): void {
            $of['cards'][0]['weight'] += 0.01;
        }), $at.'.cards[0].weight'];
        yield 'zero for a weight there is not' => [$answer(static function (array &$of): void {
            $of['cards'][0] = ['hands' => 0, 'games' => 0, 'wins' => 0, 'weight' => 0] + $of['cards'][0];
        }), $at.'.cards[0].weight'];
        yield 'a plan the card is not of' => [$answer(static function (array &$of): void {
            $of['cards'][0]['plans'][] = 0;
        }), $at.'.cards[0].plans'];
        yield 'a card of another play, not said' => [$answer(static function (array &$of): void {
            $of['cards'][0]['otherPlay'] = !$of['cards'][0]['otherPlay'];
        }), $at.'.cards[0].plans'];
        yield 'another redraw' => [$answer(static function (array &$of): void {
            $of['redraw'] = null;
        }), $at.'.redraw'];
        yield 'an ultimate hand too few' => [$answer(static function (array &$of): void {
            array_pop($of['ultimate']);
        }), $at.'.ultimate'];
        yield 'another chance' => [$answer(static function (array &$of): void {
            $of['ultimate'][0]['chance'] = 0.5;
        }), $at.'.ultimate'];
        yield 'all the opponents are not the sum' => [static function (array &$playbook): void {
            ++$playbook['hands']['generalist']['first']['kept']['wins'];
        }, '$.hands.generalist.first.kept'];
        yield 'nor is a card' => [static function (array &$playbook): void {
            --$playbook['hands']['generalist']['first']['cards'][1]['games'];
        }, '$.hands.generalist.first.cards[1]'];
        yield 'a hand counted once by opponent, and once more' => [static function (array &$playbook): void {
            $playbook['hands']['generalist']['first']['kept']['hands'] = 63;
        }, '$.hands.generalist.first.kept'];
        yield 'all the opponents, one being silent' => [static function (array &$playbook): void {
            $playbook['hands']['generalist']['first'] = ['answer' => 'unwritten'];
        }, '$.hands.generalist.first'];
    }

    /**
     * @param \Closure(array<string, mixed>): void $change
     *
     * @return array<string, string>
     */
    private static function faults(\Closure $change): array
    {
        $campaigns = [ShortCampaign::dealing()];
        $playbook = ShortCampaign::playbook($campaigns);
        $change($playbook);
        $playbook['fingerprint'] = DeckPlaybook::fingerprint($playbook);

        return iterator_to_array(PlaybookGuard::violations(
            $playbook,
            (new PlayLibrary())->of($campaigns, DiscardedPlays::none()),
        ));
    }
}
