<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalKey;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepFact;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\FieldGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.15 — the fact `counter` as a pure function of two states (`CounterSteps`), on a real game of the
 * Draft played by the stepwise referee to turn five: Robin's Leader attacks, seat 1 (Kaido) holds the cards each test
 * names. A Character of the hand serves `move` to the trash — revealed to the seat that did not see it — then `power`,
 * its amount the one the fact wrote; « Ne pas contrer » serves no move; an Event `[Contre]` stays `partial`.
 *
 * - `EB05-033` Nico Robin — a Character, Counter 2000; `EB05-016` Nico Robin — Counter 1000 (`CounterTest`);
 * - `OP17-098` Gum-Gum Kong Gun — an Event, cost 1, « [Counter] Your Leader gains +3000 power during this battle. ».
 */
final class CounterStepsTest extends TestCase
{
    private const string ROBIN_2000 = 'EB05-033';
    private const string ROBIN_1000 = 'EB05-016';
    private const string KONG_GUN = 'OP17-098';
    private const string CHARACTER = 'OP09-090';

    public function test_a_counter_on_the_leader_serves_the_card_trashed_then_its_power(): void
    {
        [$asked, $hand] = self::asked([self::ROBIN_2000], 's1-c00');
        $countered = self::answer($asked, 'counter_character:' . $hand[0] . ',s1-c00');
        $moves = StepMoves::of($asked->state, $countered->state, self::fact());

        self::assertFalse($moves->partial);
        $trashed = ['card' => $hand[0], 'from' => ['seat' => 1, 'zone' => 'hand'],
            'to' => ['seat' => 1, 'zone' => 'trash'], 'faceDown' => false];
        $power = ['kind' => 'power', 'seat' => 1, 'card' => 's1-c00', 'amount' => 2000];
        foreach ([null, 1] as $viewer) {
            self::assertSame([['kind' => 'move', ...$trashed], $power], $moves->served(new StepNames($viewer)));
        }
        $place = self::place($asked->state, $hand[0]);
        self::assertSame(
            [['kind' => 'move', 'card' => $hand[0], 'revealed' => $place, ...array_slice($trashed, 1)], $power],
            $moves->served(new StepNames(0)),
            'the seat that did not see the card: its place at the start, its identity at the end',
        );
        self::assertSame(2000, self::power($countered->state, 's1-c00') - self::power($asked->state, 's1-c00'));
        $lines = RankLines::of(40, $asked->state, $moves, self::fact(), ['Player 1', 'Player 2']);
        self::assertCount(1, $lines);
        self::assertSame(
            [JournalKey::BattleCounterCharacter->value, 1, ['subject' => 'Player 2', 'number' => self::ROBIN_2000,
                'amount' => 2000]],
            [$lines[0]->key, $lines[0]->seat, $lines[0]->params],
        );
    }

    /** A Character attacked receives the Counter; a second counter in the same step is a rank of its own. */
    public function test_a_counter_on_a_character_then_a_second_one_are_two_ranks(): void
    {
        [$asked, $hand, $target] = self::asked([self::ROBIN_2000, self::ROBIN_1000], null);
        $first = self::answer($asked, 'counter_character:' . $hand[0] . ',' . $target);
        $again = self::until($first, RequestKind::Counter);
        $second = self::answer($again, 'counter_character:' . $hand[1] . ',' . $target);

        $pairs = [[$asked, $first, $hand[0], 2000], [$again, $second, $hand[1], 1000]];
        foreach ($pairs as [$before, $after, $card, $amount]) {
            $moves = StepMoves::of($before->state, $after->state, self::fact());
            self::assertFalse($moves->partial, $card);
            $served = $moves->served(new StepNames(null));
            self::assertSame([$card, 'trash'], [$served[0]['card'], $served[0]['to']['zone']]);
            self::assertSame(['kind' => 'power', 'seat' => 1, 'card' => $target, 'amount' => $amount], $served[1]);
            self::assertSame($amount, self::power($after->state, $target) - self::power($before->state, $target));
        }
    }

    public function test_no_counter_serves_no_move_and_its_line(): void
    {
        [$asked] = self::asked([self::ROBIN_2000], 's1-c00');
        $declined = self::answer($asked, 'no_counter');
        $moves = StepMoves::of($asked->state, $declined->state, self::fact());

        self::assertFalse($moves->partial);
        self::assertSame([], $moves->served(new StepNames(0)));
        $lines = RankLines::of(40, $asked->state, $moves, self::fact(), ['Player 1', 'Player 2']);
        self::assertSame(
            [JournalKey::BattleNoCounter->value, ['subject' => 'Player 2']],
            [$lines[0]->key, $lines[0]->params],
        );
    }

    /** A reading is pure; an amount the state does not carry is `partial`, its line the admission. */
    public function test_the_moves_are_pure_and_a_power_they_do_not_reach_is_partial(): void
    {
        [$asked, $hand] = self::asked([self::ROBIN_2000], 's1-c00');
        $countered = self::answer($asked, 'counter_character:' . $hand[0] . ',s1-c00');
        foreach ([null, 0, 1] as $viewer) {
            $again = StepMoves::of(
                GameState::fromArray($asked->state->toArray()),
                GameState::fromArray($countered->state->toArray()),
                self::fact(),
            );
            self::assertSame(
                json_encode(StepMoves::of($asked->state, $countered->state, self::fact())
                    ->served(new StepNames($viewer))),
                json_encode($again->served(new StepNames($viewer))),
            );
        }

        $wrong = $countered->state->toArray();
        $wrong['effects'][] = $wrong['effects'][count($wrong['effects']) - 1];
        $partial = StepMoves::of($asked->state, GameState::fromArray($wrong), self::fact());
        self::assertTrue($partial->partial, 'two effects written');
        $lines = RankLines::of(40, $asked->state, $partial, self::fact(), ['Player 1', 'Player 2']);
        self::assertSame(['counter', null], [$lines[0]->key, $lines[0]->params['amount'] ?? null]);
    }

    /** An Event `[Contre]` paid: a card trashed, a cost paid, an effect queued — `partial`, its line the admission. */
    public function test_an_event_counter_stays_partial(): void
    {
        [$asked, $hand] = self::asked([self::KONG_GUN], 's1-c00');
        $paying = self::answer($asked, 'counter_event:' . $hand[0]);
        $paid = self::answer($paying, 'pay_cost');
        $moves = StepMoves::of($asked->state, $paid->state, self::fact());

        self::assertTrue($moves->partial);
        $lines = RankLines::of(40, $asked->state, $moves, self::fact(), ['Player 1', 'Player 2']);
        self::assertSame(['counter', ['subject' => 'Player 2']], [$lines[0]->key, $lines[0]->params]);
    }

    /**
     * Robin's Leader attacks Kaido's Leader (`$target`), or a rested Character of seat 1 placed for it (null), seat 1's
     * hand made of `$numbers`: the steps of the referee taken to the `counter` request — Kaido's leader action
     * declined (ADR 0251), no block.
     *
     * @param list<string> $numbers
     *
     * @return array{LiveGame, list<string>, string} the game asked `counter`, seat 1's hand, the target
     */
    private static function asked(array $numbers, ?string $target): array
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        if (null === $target) {
            [$game, $target] = FieldGames::place($game, 1, self::CHARACTER, 'rested');
        }
        $game = PlayGames::arranged($game, 1, static function (array $data) use ($numbers): array {
            $hand = $data['zones']['hand'];
            $kept = array_slice($hand, 0, count($numbers));
            foreach ($numbers as $position => $number) {
                $kept[$position]['card'] = $number;
            }
            $data['zones']['deck'] = [...$data['zones']['deck'], ...array_slice($hand, count($numbers))];
            $data['zones']['hand'] = $kept;

            return $data;
        });
        $hand = $game->state->seat(1)->zone(ZoneKind::Hand)->ids();
        $declared = self::answer($game, 'declare_attack:s0-c00');

        return [self::until(self::answer($declared, 'attack_target:' . $target), RequestKind::Counter), $hand, $target];
    }

    /** The steps of the referee taken to a `$kind` request: Kaido's leader action declined, a block refused. */
    private static function until(LiveGame $game, RequestKind $kind): LiveGame
    {
        for ($steps = 0; $kind !== $game->state->pending?->kind; ++$steps) {
            self::assertLessThan(40, $steps, $kind->value . ' is asked');
            $pending = $game->state->pending?->kind;
            if (RequestKind::Choice === $pending || RequestKind::Block === $pending) {
                $game = self::answer($game, RequestKind::Choice === $pending ? 'decline_effect' : 'no_block');
                continue;
            }
            $next = self::referee()->step($game->state);
            self::assertNotNull($next, 'a step towards ' . $kind->value);
            $game = new LiveGame($next->state);
        }

        return $game;
    }

    private static function answer(LiveGame $game, string $actionId): LiveGame
    {
        return ResolveGames::answer($game, $actionId, self::referee());
    }

    /** The name by place seat 0 gives `$card` in `$state` (`s1-hand-00`). */
    private static function place(GameState $state, string $card): string
    {
        $position = array_search($card, $state->seat(1)->zone(ZoneKind::Hand)->ids(), true);

        return sprintf('s1-hand-%02d', (int) $position);
    }

    private static function power(GameState $state, string $card): ?int
    {
        return (new CurrentPower(SetupGames::corpus()))->of($state, 1, $state->seat(1)->cardsById()[$card]);
    }

    private static function fact(): StepFact
    {
        return new StepFact('counter', 1);
    }

    private static function referee(): Referee
    {
        return SetupGames::referee()->stepwise();
    }
}
