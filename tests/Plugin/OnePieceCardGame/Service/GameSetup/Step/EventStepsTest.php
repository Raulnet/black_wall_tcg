<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalEntry;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalKey;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceHiddenCards;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepFact;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\CostReadAsZero;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.25 — an Event played (`play_card`, 2.7.3) and an Event `[Contre]` (`counter`, 7.1.3.1.2) as a pure
 * function of two states (`MainSteps#jouer-un-evenement`, `CounterSteps#evenement`), on a real game of the Draft played
 * by the stepwise referee to turn five (Robin against Kaido): the payment, then the card from the hand to the top of
 * the trash, revealed to the other seat; its line. The rank where its effect applies stays `partial` (ADR 0419) — but
 * one where it applies NOTHING is served by its `effect` move alone (`EffectSteps#seul`, E5/4.19). The cost of its
 * effect paid with it is `EventCostStepsTest`'s (E5/5.2.4).
 *
 * - `OP09-096` « My Era...Begins!! » — cost 1, « [Main] Look at 3 cards from the top of your deck … »;
 * - `OP16-058` — cost 1, « [Main] If you have 10 DON!! cards on your field, … »: idle at turn five (five DON!!);
 * - `OP17-098` Gum-Gum Kong Gun — cost 1, « [Counter] Your Leader gains +3000 power during this battle. »;
 * - `OP14-118` — « [Counter] If you have 2 or less Life cards, … »: idle with five Life cards; `EB05-033` Nico Robin,
 *   a Character with a Counter, kept in the hand so that the `counter` request is posed again after it.
 */
final class EventStepsTest extends TestCase
{
    private const string LOOK = 'OP09-096';
    private const string IDLE_MAIN = 'OP16-058';
    private const string KONG_GUN = 'OP17-098';
    private const string IDLE_COUNTER = 'OP14-118';
    private const string ROBIN = 'EB05-033';
    private const array NAMES = ['Player 1', 'Player 2'];

    public function test_an_event_played_paying_serves_the_payment_then_the_card_to_the_trash(): void
    {
        [$game, $card] = ResolveGames::inHand(self::board(), 0, self::LOOK);
        $after = ResolveGames::play($game, $card, self::referee());
        $moves = StepMoves::of($game->state, $after->state, self::played());

        self::assertFalse($moves->partial);
        $served = [self::don(0, 1), self::trashed(0, $card)];
        self::assertSame($served, $moves->served(new StepNames(null)));
        self::assertSame($served, $moves->served(new StepNames(0)), 'its owner saw it in hand: nothing more');
        $place = OnePieceHiddenCards::for($game->state, 1)->name($card);
        self::assertSame([self::don(0, 1), ['kind' => 'move', 'card' => $card, 'revealed' => $place,
            ...array_slice(self::trashed(0, $card), 2)]], $moves->served(new StepNames(1)));
        self::assertLine($game->state, $moves, self::played(), JournalKey::MainPlayEvent, 1, self::LOOK);

        $next = self::next($after);
        self::assertTrue(StepMoves::of($after->state, $next, null)->partial, 'its effect applies: partial (ADR 0419)');
    }

    public function test_an_event_of_cost_zero_serves_no_don(): void
    {
        [$game, $card] = ResolveGames::inHand(self::board(), 0, self::LOOK);
        $referee = DraftRules::referee(new CostReadAsZero(SetupGames::corpus(), self::LOOK))->stepwise();
        $after = ResolveGames::answer(new LiveGame($game->state), 'play_card:' . $card, $referee);
        $moves = StepMoves::of($game->state, $after->state, self::played());

        self::assertFalse($moves->partial);
        self::assertSame([self::trashed(0, $card)], $moves->served(new StepNames(null)));
        self::assertLine($game->state, $moves, self::played(), JournalKey::MainPlayEvent, 0, self::LOOK);
    }

    /**
     * An Event whose `[Principale]` applies nothing: its card served, then the rank of its effect with its `effect`
     * move alone (E5/4.19), and its line « rien ne se passe ».
     */
    public function test_an_event_whose_effect_applies_nothing_is_served_in_full(): void
    {
        [$game, $card] = ResolveGames::inHand(self::board(), 0, self::IDLE_MAIN);
        $after = ResolveGames::play($game, $card, self::referee());
        $moves = StepMoves::of($game->state, $after->state, self::played());
        self::assertSame([self::don(0, 1), self::trashed(0, $card)], $moves->served(new StepNames(null)));

        $next = self::next($after);
        $resolved = StepMoves::of($after->state, $next, null);
        self::assertFalse($resolved->partial, 'nothing moved: said in full');
        self::assertSame([self::effect(0, $card, 'main')], $resolved->served(new StepNames(null)));
        self::assertNothing(RankLines::of(41, $after->state, $resolved, null, self::NAMES), 0, self::IDLE_MAIN, 'main');
        self::assertSame(RequestKind::Main, $next->pending?->kind);
    }

    public function test_an_event_counter_serves_the_payment_then_the_card_to_the_trash(): void
    {
        [$asked, $card] = self::asked(self::KONG_GUN, self::referee());
        $paying = ResolveGames::answer($asked, 'counter_event:' . $card, self::referee());
        $paid = ResolveGames::answer($paying, 'pay_cost', self::referee());
        $moves = StepMoves::of($asked->state, $paid->state, self::countered());

        self::assertFalse($moves->partial);
        $served = [self::don(1, 1), self::trashed(1, $card)];
        foreach ([null, 1] as $viewer) {
            self::assertSame($served, $moves->served(new StepNames($viewer)));
        }
        $place = OnePieceHiddenCards::for($asked->state, 0)->name($card);
        self::assertSame([self::don(1, 1), ['kind' => 'move', 'card' => $card, 'revealed' => $place,
            ...array_slice(self::trashed(1, $card), 2)]], $moves->served(new StepNames(0)));
        self::assertLine($asked->state, $moves, self::countered(), JournalKey::BattleCounterEvent, 1, self::KONG_GUN);

        $next = self::next($paid);
        self::assertTrue(StepMoves::of($paid->state, $next, null)->partial, '+3000: its effect applies, partial');
    }

    public function test_an_event_counter_of_cost_zero_serves_the_card_alone(): void
    {
        $referee = DraftRules::referee(new CostReadAsZero(SetupGames::corpus(), self::KONG_GUN))->stepwise();
        [$asked, $card] = self::asked(self::KONG_GUN, $referee);
        $done = ResolveGames::answer($asked, 'counter_event:' . $card, $referee);
        $moves = StepMoves::of($asked->state, $done->state, self::countered());

        self::assertFalse($moves->partial);
        self::assertSame([self::trashed(1, $card)], $moves->served(new StepNames(null)));
        self::assertLine($asked->state, $moves, self::countered(), JournalKey::BattleCounterEvent, 0, self::KONG_GUN);
    }

    /** An Event `[Contre]` whose head « si » is false: the counter served, the rank of its effect with its `effect`. */
    public function test_an_event_counter_whose_effect_applies_nothing_is_served_in_full(): void
    {
        [$asked, $card] = self::asked(self::IDLE_COUNTER, self::referee(), self::ROBIN);
        $done = ResolveGames::answer($asked, 'counter_event:' . $card, self::referee());
        if (RequestKind::Pay === ResolveGames::offerKind($done, self::referee())) {
            $done = ResolveGames::answer($done, 'pay_cost', self::referee());
        }
        self::assertFalse(StepMoves::of($asked->state, $done->state, self::countered())->partial);

        $next = self::next($done);
        $resolved = StepMoves::of($done->state, $next, null);
        self::assertFalse($resolved->partial);
        self::assertSame([self::effect(1, $card, 'counter')], $resolved->served(new StepNames(null)));
        $lines = RankLines::of(41, $done->state, $resolved, null, self::NAMES);
        self::assertNothing($lines, 1, self::IDLE_COUNTER, 'counter');
        self::assertSame(RequestKind::Counter, $next->pending?->kind, 'a card left to counter with: asked again');
    }

    /** @return array<string, mixed> the `effect` move of `$card`'s first effect, executed (E5/4.19) */
    private static function effect(int $seat, string $card, string $window): array
    {
        return ['kind' => 'effect', 'seat' => $seat, 'card' => $card, 'effect' => 't0', 'window' => $window,
            'outcome' => 'executed'];
    }

    /** @param list<JournalEntry> $lines the one line `effect.nothing` of `$number` opened by `$window` */
    private static function assertNothing(array $lines, int $seat, string $number, string $window): void
    {
        self::assertSame(
            [[JournalKey::EffectNothing->value, $seat, ['number' => $number, 'window' => $window]]],
            array_map(static fn (JournalEntry $line): array => [$line->key, $line->seat, $line->params], $lines),
        );
    }

    /**
     * Read twice, the same bytes for every reader; an Event that also gives a DON!! — a route no cost takes
     * (`CostSteps`) — is `partial`. A second card of the hand trashed is read as the cost of its effect since
     * E5/5.2.4 (`EventCostStepsTest`).
     */
    public function test_the_moves_are_pure_and_a_don_given_with_it_is_partial(): void
    {
        [$game, $card] = ResolveGames::inHand(self::board(), 0, self::LOOK);
        $after = ResolveGames::play($game, $card, self::referee());
        foreach ([null, 0, 1] as $viewer) {
            $again = [GameState::fromArray($game->state->toArray()), GameState::fromArray($after->state->toArray())];
            self::assertSame(
                json_encode(StepMoves::of($game->state, $after->state, self::played())->served(new StepNames($viewer))),
                json_encode(StepMoves::of(...[...$again, self::played()])->served(new StepNames($viewer))),
            );
        }
        $wrong = $after->state->toArray();
        $leader = $wrong['seats'][0]['zones']['leader'][0]['id'];
        foreach ($wrong['seats'][0]['don'] as $index => $don) {
            if ('active' === $don['state']) {
                $wrong['seats'][0]['don'][$index] = ['id' => $don['id'], 'state' => 'given', 'holder' => $leader];
                break;
            }
        }
        $partial = StepMoves::of($game->state, GameState::fromArray($wrong), self::played());
        self::assertTrue($partial->partial, 'a DON!! given with the Event');
        $lines = RankLines::of(40, $game->state, $partial, self::played(), self::NAMES);
        self::assertSame(['play_card', ['subject' => 'Player 1']], [$lines[0]->key, $lines[0]->params]);
    }

    private static function assertLine(
        GameState $before,
        StepMoves $moves,
        StepFact $fact,
        JournalKey $key,
        int $cost,
        string $number,
    ): void {
        $lines = RankLines::of(40, $before, $moves, $fact, self::NAMES);

        self::assertCount(1, $lines);
        self::assertSame(
            [$key->value, $fact->seat, ['subject' => self::NAMES[$fact->seat], 'cost' => $cost, 'number' => $number]],
            [$lines[0]->key, $lines[0]->seat, $lines[0]->params],
        );
    }

    /**
     * The state the next imposed rank writes, as a session writes it (`OnePieceSessionAdvance#le-pas-impose`): the
     * imposed steps of the stepwise referee taken up to the next request.
     */
    private static function next(LiveGame $game): GameState
    {
        $state = $game->state;
        for ($steps = 0; null !== ($step = self::referee()->step($state)); ++$steps) {
            self::assertLessThan(100, $steps);
            $state = $step->state;
        }
        self::assertNotSame($game->state, $state, 'an imposed step follows');

        return $state;
    }

    /**
     * Robin's Leader attacks Kaido's Leader; seat 1's hand is `$number` then `$more` if any, the rest in its deck: the
     * steps of the referee taken to the `counter` request — Kaido's leader action declined (ADR 0251), no block.
     *
     * @return array{LiveGame, string} the game asked `counter`, the Event of seat 1's hand
     */
    private static function asked(string $number, Referee $referee, ?string $more = null): array
    {
        $numbers = [$number, ...null === $more ? [] : [$more]];
        $game = PlayGames::arranged(self::board(), 1, static function (array $data) use ($numbers): array {
            $hand = $data['zones']['hand'];
            foreach ($numbers as $position => $one) {
                $hand[$position]['card'] = $one;
            }
            $data['zones']['deck'] = [...$data['zones']['deck'], ...array_slice($hand, count($numbers))];
            $data['zones']['hand'] = array_slice($hand, 0, count($numbers));

            return $data;
        });
        $card = $game->state->seat(1)->zone(ZoneKind::Hand)->ids()[0];
        $game = ResolveGames::answer($game, 'declare_attack:s0-c00', $referee);
        $game = ResolveGames::answer($game, 'attack_target:s1-c00', $referee);
        for ($steps = 0; RequestKind::Counter !== $game->state->pending?->kind; ++$steps) {
            self::assertLessThan(40, $steps, 'counter is asked');
            $pending = $game->state->pending?->kind;
            if (RequestKind::Choice === $pending || RequestKind::Block === $pending) {
                $answer = RequestKind::Choice === $pending ? 'decline_effect' : 'no_block';
                $game = ResolveGames::answer($game, $answer, $referee);
                continue;
            }
            $next = $referee->step($game->state);
            self::assertNotNull($next, 'a step towards counter');
            $game = new LiveGame($next->state);
        }

        return [$game, $card];
    }

    /** @return array<string, mixed> */
    private static function don(int $seat, int $count): array
    {
        return ['kind' => 'don', 'seat' => $seat, 'count' => $count, 'from' => 'active', 'to' => 'rested',
            'card' => null];
    }

    /** @return array<string, mixed> */
    private static function trashed(int $seat, string $card): array
    {
        return ['kind' => 'move', 'card' => $card, 'from' => ['seat' => $seat, 'zone' => 'hand'],
            'to' => ['seat' => $seat, 'zone' => 'trash'], 'faceDown' => false];
    }

    private static function played(): StepFact
    {
        return new StepFact('play_card', 0);
    }

    private static function countered(): StepFact
    {
        return new StepFact('counter', 1);
    }

    private static function board(): LiveGame
    {
        return ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
    }

    private static function referee(): Referee
    {
        return SetupGames::referee()->stepwise();
    }
}
