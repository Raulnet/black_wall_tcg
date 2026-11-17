<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.4 — `give_don` by an EFFECT (6.5.5.1, 4.4.2), not the action of 6.5.5: the DON!! its selector names
 * (rested ones), to the card its `recipient` designates, both chosen by the player of the effect; the move is
 * `Move/GiveDons`, which the action shares. And « When this Leader attacks your opponent's Leader » (8.1.3.1.1).
 */
final class GiveDonByEffectTest extends TestCase
{
    /**
     * EB05-057 Nojiko « [Activate: Main] [Once Per Turn] Give up to 1 rested DON!! card to 1 of your Leader or
     * Character cards with the <Special> or <Wisdom> attribute. » — how many (up to 1 RESTED DON!!), then to whom
     * (<Special> or <Wisdom>: the Leader Robin, Nojiko herself, not Rakuyo); given, the DON!! adds 1000 during the turn
     * (6.5.5.2) and comes back rested at its owner's Refresh phase (6.2.3).
     */
    public function test_give_up_to_one_rested_don_to_a_wisdom_or_special_card(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $nojiko] = FieldGames::place($game, 0, 'EB05-057');
        [$game] = FieldGames::place($game, 0, 'OP17-016');
        $game = PlayGames::arranged($game, 0, static function (array $data): array {
            $data['don'][0]['state'] = 'rested';
            $data['don'][1]['state'] = 'rested';

            return $data;
        });
        $rested = array_map(static fn ($don): string => $don->id, $game->state->seat(0)->donsIn(DonState::Rested));
        sort($rested);
        $leader = 's0-c00';

        $how = ResolveGames::answer($game, 'activate_effect:' . $nojiko . '=0');
        self::assertSame(['choose_nothing', 'choose_target:' . $rested[0]], ResolveGames::ids($how), 'up to 1, rested');
        $whom = ResolveGames::answer($how, 'choose_target:' . $rested[0]);
        self::assertSame(RequestKind::Target, $whom->state->pending?->kind);
        self::assertSame(
            ['choose_target:' . $leader, 'choose_target:' . $nojiko],
            ResolveGames::ids($whom),
            '1 of your Leader or Character cards with <Special> or <Wisdom>: never Rakuyo',
        );
        $done = ResolveGames::answer($whom, 'choose_target:' . $leader);

        $side = $done->state->seat(0);
        self::assertSame([$rested[0]], array_map(static fn ($don): string => $don->id, $side->donsGivenTo($leader)));
        self::assertCount(1, $side->donsIn(DonState::Rested), 'the other rested DON!! stays');
        self::assertCount(3, $side->donsIn(DonState::Active), 'no active DON!! given');
        $power = new CurrentPower(SetupGames::corpus());
        self::assertSame(6000, $power->of($done->state, 0, $side->cardsById()[$leader]), '+1000 in its turn (6.5.5.2)');
        self::assertSame(EffectOutcome::EXECUTED, $how->state->resolution->outcomes[0]->status ?? null);
        self::assertNotContains('activate_effect:' . $nojiko . '=0', ResolveGames::ids($done), 'once per turn');
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));

        $next = ResolveGames::answer(ResolveGames::answer($done, 'end_main_phase'), 'end_main_phase');
        self::assertSame([], $next->state->seat(0)->donsGivenTo($leader), 'back to the cost area (6.2.3)');
    }

    /** Nojiko with no rested DON!!: « up to 1 » has one result, nothing; no recipient is asked, nothing changes. */
    public function test_no_rested_don_gives_nothing_and_asks_nothing(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $nojiko] = FieldGames::place($game, 0, 'EB05-057');

        $done = ResolveGames::answer($game, 'activate_effect:' . $nojiko . '=0');

        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
        self::assertSame([], $done->state->seat(0)->donsIn(DonState::Given));
        self::assertSame(EffectOutcome::EXECUTED, $done->state->resolution->outcomes[0]->status ?? null);
    }

    /**
     * OP12-081 Koala « When this Leader attacks your opponent's Leader, if you have 2 or more Characters with a cost of
     * 8 or more, draw 1 card. » — the window opens when Koala attacks the Leader, once the target is chosen (7.1.1.3),
     * never when it attacks a Character. Its « if » is read (fiche 3.6.7, `ConditionsTest`), and Koala's own `t1` is
     * read since E4/5.1.2 (« This effect can be activated when … », automatic): the effect EXECUTES — no card drawn
     * with no Character of cost 8 or more, one drawn with two OP17-093 (cost 8) on the field.
     */
    public function test_when_this_leader_attacks_the_opponent_s_leader(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::KOALA, ResolveGames::ROBIN);
        [$game, $rakuyo] = FieldGames::place($game, 1, 'OP17-016', 'rested');
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->count();

        $leader = ResolveGames::answer(ResolveGames::answer($game, 'declare_attack:s0-c00'), 'attack_target:s1-c00');
        $opened = $leader->state->resolution->outcomes;
        self::assertSame(['OP12-081', 'when', EffectOutcome::EXECUTED], [$opened[0]->number ?? null,
            $opened[0]->window ?? null, $opened[0]->status ?? null]);
        self::assertSame($hand, $leader->state->seat(0)->zone(ZoneKind::Hand)->count(), 'the « if » fails: no draw');

        [$big, ] = FieldGames::place($game, 0, 'OP17-093', 'rested');
        [$big, ] = FieldGames::place($big, 0, 'OP17-093', 'rested');
        $drawn = ResolveGames::answer(ResolveGames::answer($big, 'declare_attack:s0-c00'), 'attack_target:s1-c00');
        self::assertSame($hand - 1, $drawn->state->seat(0)->zone(ZoneKind::Hand)->count(), 'two placed, one drawn');
        self::assertSame(EffectOutcome::EXECUTED, $drawn->state->resolution->outcomes[0]->status ?? null);

        $declared = ResolveGames::answer($game, 'declare_attack:s0-c00');
        $character = ResolveGames::answer($declared, 'attack_target:' . $rakuyo);
        self::assertNotContains('when', array_map(
            static fn (EffectOutcome $outcome): string => $outcome->window,
            $character->state->resolution->outcomes,
        ));
    }
}
