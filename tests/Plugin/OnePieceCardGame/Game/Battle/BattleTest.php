<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Battle\AttackStep;
use App\Plugin\OnePieceCardGame\Game\Battle\BattleApplier;
use App\Plugin\OnePieceCardGame\Game\Battle\BattleEffects;
use App\Plugin\OnePieceCardGame\Game\Battle\BlockStep;
use App\Plugin\OnePieceCardGame\Game\Battle\CounterStep;
use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\Battle\DamageStep;
use App\Plugin\OnePieceCardGame\Game\Battle\EndOfBattle;
use App\Plugin\OnePieceCardGame\Game\Battle\LeaderDamage;
use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Move\MoveCard;
use App\Plugin\OnePieceCardGame\Game\Procedure\Procedure;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\BattleStep;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\EndCause;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateInvariants;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Game\Turn\MainRequest;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\FieldGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Turn\TurnGames;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 2.5 — the battle in five steps, with no card effect (7.1), on real games of the six lists of the repository.
 */
final class BattleTest extends TestCase
{
    /** @return iterable<string, array{string, string, int}> */
    public static function pairs(): iterable
    {
        $lists = SetupGames::LISTS;
        foreach ($lists as $position => $list) {
            $other = $lists[($position + 1) % count($lists)];
            yield $list . ' against ' . $other => [$list, $other, 300 + $position];
        }
    }

    /** 6.5.6.1: no battle in either seat's first turn; from its second turn on, its Leader may attack. */
    #[DataProvider('pairs')]
    public function test_no_attack_in_the_first_turn_of_each_seat(string $list0, string $list1, int $seed): void
    {
        $game = TurnGames::setUp($seed, $list0, $list1);
        foreach ([1, 2] as $turn) {
            self::assertSame($turn, $game->state->turn);
            self::assertSame([], PlayGames::of($game, ActionKind::DeclareAttack), 'turn ' . $turn);
            $game = TurnGames::endMainPhase($game);
        }
        foreach ([3, 4] as $turn) {
            $leader = sprintf('s%d-c00', BattleGames::active($game));
            self::assertSame(['declare_attack:' . $leader], PlayGames::of($game, ActionKind::DeclareAttack));
            $game = TurnGames::endMainPhase($game);
        }
    }

    /** 7.1.1.2: the opponent's Leader and its RESTED Characters; an active Character is never a target. */
    public function test_an_active_character_is_never_a_legal_target(): void
    {
        $game = BattleGames::atTurn(11, TurnGames::ROBIN, TurnGames::KOALA, 3);
        $seat = BattleGames::active($game);
        [$game, [$active, $rested]] = BattleGames::characters($game, 1 - $seat, [['active', 0], ['rested', 0]]);
        $leader = sprintf('s%d-c00', $seat);

        $declared = PlayGames::answer($game, 'declare_attack:' . $leader);
        $offer = SetupGames::referee()->offer($declared);
        self::assertNotNull($offer);
        self::assertSame(
            ['kind' => 'attack_target', 'seat' => $seat, 'about' => [], 'amount' => null],
            $offer->request->toArray(),
        );
        $expected = ['attack_target:' . $rested, sprintf('attack_target:s%d-c00', 1 - $seat)];
        sort($expected, SORT_STRING);
        self::assertSame($expected, PlayGames::ids($declared));
        $refused = SetupGames::referee()->answer($declared, $seat, 'attack_target:' . $active);
        self::assertFalse($refused->verdict->isAccepted());
        self::assertSame('7.1.1.2', $refused->verdict->rule);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessageMatches('/7\.1\.1\.2/');
        (new BattleApplier(BattleGames::rights()))->apply(
            $declared->state,
            new Fact($seat, FactKind::ChooseAttackTarget, [$active]),
        );
    }

    /** 3.7.4: a Character that arrived this turn does not attack; an active one from an earlier turn does. */
    public function test_a_character_arrived_this_turn_does_not_attack(): void
    {
        $game = BattleGames::atTurn(12, TurnGames::KOALA, TurnGames::ROBIN, 3);
        $seat = BattleGames::active($game);
        [$game, [$new, $old, $rested]] = BattleGames::characters(
            $game,
            $seat,
            [['active', 3], ['active', 1], ['rested', 1]],
        );

        $offered = PlayGames::of($game, ActionKind::DeclareAttack);
        $expected = ['declare_attack:' . $old, sprintf('declare_attack:s%d-c00', $seat)];
        sort($expected, SORT_STRING);
        self::assertSame($expected, $offered);
        self::assertNotContains('declare_attack:' . $new, $offered);
        self::assertNotContains('declare_attack:' . $rested, $offered, '7.1.1.1: only an active card attacks');

        $this->expectException(\DomainException::class);
        (new BattleApplier(BattleGames::rights()))->apply($game->state, new Fact($seat, FactKind::DeclareAttack, [$new]));
    }

    /**
     * A won battle on a Leader, by two facts: the attacker rested by the first, the target chosen by the second; one
     * Life card — the top one — to the hand; the battle removed; `main` again; the replay identical to the byte.
     */
    #[DataProvider('pairs')]
    public function test_a_won_battle_on_a_leader_takes_one_life_card(string $list0, string $list1, int $seed): void
    {
        $game = BattleGames::atTurn($seed, $list0, $list1, 3);
        $seat = BattleGames::active($game);
        $game = BattleGames::withoutCounters($game, 1 - $seat);
        $leader = sprintf('s%d-c00', $seat);
        $opponent = sprintf('s%d-c00', 1 - $seat);
        $game = PlayGames::answer($game, 'give_don:' . $leader . '=3');
        $life = $game->state->seat(1 - $seat)->zone(ZoneKind::Life)->ids();
        $hand = $game->state->seat(1 - $seat)->zone(ZoneKind::Hand)->ids();
        $facts = $game->log->count();

        $declared = PlayGames::answer($game, 'declare_attack:' . $leader);
        self::assertSame($facts + 1, $declared->log->count());
        $battle = $declared->state->battle?->toArray();
        self::assertSame(['step' => 'attack', 'attacker' => $leader, 'target' => null], $battle);
        $attacker = $declared->state->seat($seat)->zone(ZoneKind::Leader)->cards[0];
        self::assertSame(Orientation::Rested, $attacker->orientation);
        self::assertSame(
            ['seat' => $seat, 'kind' => 'declare_attack', 'cards' => [$leader],
                'answers' => 'declare_attack:' . $leader],
            $declared->log->facts[$facts]->toArray(),
        );

        $aimed = PlayGames::answer($declared, 'attack_target:' . $opponent);
        $leaderAsked = BattleGames::leaderActionDeclined($aimed)->log->count() - $aimed->log->count(); // ADR 0251
        $done = BattleGames::declined($aimed);
        $declinedTrigger = $done->log->count() - $facts - 2 - $leaderAsked;
        self::assertContains($declinedTrigger, [0, 1], 'two facts for an attack, and a [Déclenchement] declined');
        if (1 === $declinedTrigger) {
            self::assertSame(['seat' => 1 - $seat, 'kind' => 'respond_to_trigger', 'cards' => [$life[0]],
                'option' => 'decline', 'payment' => ['rest' => 0, 'return' => [], 'cards' => []],
                'answers' => 'add_to_hand:' . $life[0]], $done->log->facts[$facts + 2 + $leaderAsked]->toArray());
        }
        self::assertSame('choose_attack_target', $done->log->facts[$facts + 1]->kind->value);
        self::assertNull($done->state->battle, '7.1.5.5: the battle is removed');
        self::assertSame([RequestKind::Main, $seat], [$done->state->pending?->kind, $done->state->pending?->seat]);
        $after = $done->state->seat(1 - $seat);
        self::assertSame(array_slice($life, 1), $after->zone(ZoneKind::Life)->ids(), 'one Life card, the top one');
        self::assertSame([...$hand, $life[0]], $after->zone(ZoneKind::Hand)->ids(), 'into the hand');
        self::assertSame([], PlayGames::of($done, ActionKind::DeclareAttack), 'the Leader is rested');
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
        self::assertSame(
            SetupGames::bytes($declared->state),
            SetupGames::bytes(SetupGames::referee()->rewind($done, $facts + 1)->state),
            'the attacker rested with no target is a state a rewind finds again',
        );
    }

    /** 7.1.4.1.2, 10.2.1.2, 6.5.5.4: a Character K.O. goes on top of its trash, its DON!! back rested to the cost area. */
    public function test_a_character_knocked_out_goes_to_the_trash_and_its_don_come_back_rested(): void
    {
        $game = BattleGames::atTurn(13, TurnGames::ROBIN, TurnGames::ROBIN, 3);
        $seat = BattleGames::active($game);
        [$game, [$target]] = BattleGames::characters($game, 1 - $seat, [['rested', 2]]);
        $game = BattleGames::donGivenTo($game, 1 - $seat, $target, 2);
        $leader = sprintf('s%d-c00', $seat);
        $game = PlayGames::answer($game, 'give_don:' . $leader . '=3');
        $power = new CurrentPower(SetupGames::corpus());
        $state = $game->state;
        self::assertGreaterThanOrEqual(
            $power->of($state, 1 - $seat, $state->seat(1 - $seat)->cardsById()[$target]),
            $power->of($state, $seat, $state->seat($seat)->cardsById()[$leader]),
        );

        $done = BattleGames::attack($game, $leader, $target);
        $side = $done->state->seat(1 - $seat);
        self::assertSame([], $side->zone(ZoneKind::Character)->ids());
        self::assertSame($target, $side->zone(ZoneKind::Trash)->cards[0]->id, 'on top of the trash');
        self::assertSame([], $side->donsGivenTo($target));
        self::assertCount(2, $side->donsIn(DonState::Rested), '6.5.5.4: rested in the cost area');
        self::assertSame(BattleGames::lifeOf($state, 1 - $seat), BattleGames::lifeOf($done->state, 1 - $seat));
    }

    /**
     * 6.5.5.2: +1000 per DON!! « pendant votre tour » — the attacker's count, the DON!! the attacked Leader still holds
     * from its own turn do not: a Leader holding five DON!! loses one Life to a Leader that holds just enough.
     */
    public function test_the_powers_compared_count_the_attackers_don_and_not_the_defenders(): void
    {
        $game = BattleGames::atTurn(14, TurnGames::KOALA, TurnGames::KOALA, 3);
        $seat = BattleGames::active($game);
        $leader = sprintf('s%d-c00', $seat);
        $opponent = sprintf('s%d-c00', 1 - $seat);
        $game = BattleGames::donGivenTo($game, 1 - $seat, $opponent, 5);
        $game = BattleGames::donGivenTo($game, $seat, $leader, 2);
        $state = $game->state;
        $power = new CurrentPower(SetupGames::corpus());
        $printed = static fn (string $id, int $owner): int => (int) SetupGames::corpus()
            ->card($state->seat($owner)->cardsById()[$id]->cardNumber)->power;

        $attacker = $state->seat($seat)->cardsById()[$leader];
        self::assertSame($printed($leader, $seat) + 2000, $power->of($state, $seat, $attacker));
        self::assertSame(
            $printed($opponent, 1 - $seat),
            $power->of($state, 1 - $seat, $state->seat(1 - $seat)->cardsById()[$opponent]),
            'five DON!! given, none counted outside its owner\'s turn',
        );
        self::assertGreaterThanOrEqual($printed($opponent, 1 - $seat), $printed($leader, $seat) + 2000);
        self::assertLessThan($printed($opponent, 1 - $seat) + 5000, $printed($leader, $seat) + 2000);

        $done = BattleGames::attack($game, $leader, $opponent);
        self::assertSame(BattleGames::lifeOf($state, 1 - $seat) - 1, BattleGames::lifeOf($done->state, 1 - $seat));
    }

    /** 7.1.4.2: an attacker of lower power loses, and nothing happens. */
    public function test_a_lower_power_loses_the_battle_and_nothing_happens(): void
    {
        $game = BattleGames::atTurn(15, TurnGames::ROBIN, TurnGames::KOALA, 3);
        $seat = BattleGames::active($game);
        [$game, [$target]] = BattleGames::characters($game, 1 - $seat, [['rested', 2]], strongest: true);
        $state = $game->state;
        $power = new CurrentPower(SetupGames::corpus());
        $leader = sprintf('s%d-c00', $seat);
        self::assertLessThan(
            $power->of($state, 1 - $seat, $state->seat(1 - $seat)->cardsById()[$target]),
            $power->of($state, $seat, $state->seat($seat)->cardsById()[$leader]),
            'the strongest Character of the list is stronger than a Leader with no DON!!',
        );

        $done = BattleGames::attack($game, $leader, $target);
        $before = $state->seat(1 - $seat)->toArray();
        self::assertSame($before, $done->state->seat(1 - $seat)->toArray(), 'nothing happens to the attacked seat');
        self::assertNull($done->state->battle);
    }

    /**
     * Every state of a battle, step by step, holds the invariants: the procedures applied one at a time from the
     * target chosen to the `main` request again — attack, block, counter, damage, end, then no battle.
     */
    public function test_every_step_of_a_battle_holds_the_invariants(): void
    {
        $game = BattleGames::atTurn(16, TurnGames::KOALA, TurnGames::ROBIN, 3);
        $seat = BattleGames::active($game);
        $game = BattleGames::withoutCounters($game, 1 - $seat);
        $declared = PlayGames::answer($game, sprintf('declare_attack:s%d-c00', $seat));
        $state = (new BattleApplier(BattleGames::rights()))->apply(
            $declared->state,
            new Fact($seat, FactKind::ChooseAttackTarget, [sprintf('s%d-c00', 1 - $seat)]),
        );

        $steps = [];
        while (null === $state->pending) {
            self::assertSame([], GameStateInvariants::violations($state));
            $steps[] = $state->battle?->step->value;
            $state = $this->oneStep($state);
        }
        self::assertSame(['attack', 'block', 'counter', 'damage', 'end', null], $steps);
        self::assertSame(RequestKind::Main, $state->pending->kind);
    }

    /** @return iterable<string, array{BattleStep}> */
    public static function guardedSteps(): iterable
    {
        yield '7.1.1.4' => [BattleStep::Attack];
        yield '7.1.2.3' => [BattleStep::Block];
        yield '7.1.3.1.3' => [BattleStep::Counter];
    }

    /** 7.1.1.4, 7.1.2.3, 7.1.3.1.3: a target that changed zone sends the battle to its End — no damage is dealt. */
    #[DataProvider('guardedSteps')]
    public function test_a_card_that_changed_zone_sends_the_battle_to_its_end(BattleStep $step): void
    {
        $game = BattleGames::atTurn(17, TurnGames::ROBIN, TurnGames::ROBIN, 3);
        $seat = BattleGames::active($game);
        $game = BattleGames::withoutCounters($game, 1 - $seat);
        [$game, [$target]] = BattleGames::characters($game, 1 - $seat, [['rested', 2]]);
        $game = PlayGames::answer($game, sprintf('give_don:s%d-c00=3', $seat));
        $declared = PlayGames::answer($game, sprintf('declare_attack:s%d-c00', $seat));
        $fact = new Fact($seat, FactKind::ChooseAttackTarget, [$target]);
        $aimed = (new BattleApplier(BattleGames::rights()))->apply($declared->state, $fact);
        $battle = $aimed->battle;
        self::assertNotNull($battle);
        $side = $aimed->seat(1 - $seat);
        $gone = $aimed->withSeat(MoveCard::to($side, $target, ZoneKind::Character, ZoneKind::Trash, $aimed->turn))
            ->withBattle($battle->withStep($step));

        $after = SetupGames::referee()->start($gone)->state;
        self::assertNull($after->battle);
        self::assertSame(RequestKind::Main, $after->pending?->kind);
        $expected = $gone->withBattle(null)->withPending($after->pending);
        self::assertSame(SetupGames::bytes($expected), SetupGames::bytes($after), 'no damage was dealt');
    }

    /**
     * A game where both seats attack whenever they can, from the setup to the defeat: the Life comes down to zero
     * WITHOUT throwing, and the next damage on a Leader with no Life left ends the game at the next step (9.1.2,
     * 9.2.1.1) — the attacking seat wins (7.1.4.1.1.1). Until fiche 2.6 the flag was kept and the game went on. A game
     * over asks nothing, refuses any answer with the rule of its end, holds its invariants, and replays to the bytes.
     */
    #[DataProvider('pairs')]
    public function test_attacking_whenever_possible_plays_a_game_to_its_defeat(
        string $list0,
        string $list1,
        int $seed,
    ): void {
        $game = TurnGames::setUp($seed, $list0, $list1);
        $attacker = null;
        for ($turn = 1; $turn <= 30 && null === $game->state->outcome; ++$turn) {
            $attacker = BattleGames::active($game);
            $game = BattleGames::aggressiveTurn($game);
        }
        $state = $game->state;
        self::assertNotNull($state->outcome, 'a Leader took a damage with no Life left within thirty turns');
        self::assertSame($attacker, $state->outcome->winner);
        self::assertSame(EndCause::LeaderDamagedWithoutLife, $state->outcome->cause);
        self::assertSame('9.2.1.1', $state->outcome->cause->rule());
        self::assertTrue($state->seat(1 - $attacker)->leaderDamagedWithoutLife);
        self::assertSame(0, BattleGames::lifeOf($state, 1 - $attacker));
        self::assertNull($state->pending);
        self::assertNull(SetupGames::referee()->offer($game));
        self::assertSame([], GameStateInvariants::violations($state));
        foreach ([0, 1] as $seat) {
            $ruling = SetupGames::referee()->answer($game, $seat, 'end_main_phase');
            self::assertFalse($ruling->verdict->isAccepted());
            self::assertSame('9.2.1.1', $ruling->verdict->rule);
        }
        self::assertSame(SetupGames::bytes($state), SetupGames::bytes(SetupGames::referee()->replay($game->log)));
    }

    private function oneStep(GameState $state): GameState
    {
        $effects = new BattleEffects(new ArtefactFiles());
        $choices = BattleGames::choices();
        /** @var list<Procedure> $procedures */
        $procedures = [
            new MainRequest(), new AttackStep($effects), new BlockStep($choices), new CounterStep($choices),
            new DamageStep(
                new CurrentPower(SetupGames::corpus()),
                new LeaderDamage($choices),
                BattleGames::keywords(),
                FieldGames::readers()->knockOut,
            ),
            new EndOfBattle($effects),
        ];
        foreach ($procedures as $procedure) {
            $next = $procedure->next($state);
            if (null !== $next) {
                return $next;
            }
        }
        self::fail('no step applies');
    }
}
