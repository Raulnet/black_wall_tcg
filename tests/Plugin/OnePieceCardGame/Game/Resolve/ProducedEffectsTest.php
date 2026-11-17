<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Battle\BattleGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Turn\TurnGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.5 — what an effect that resolves PRODUCES and that changes others, on REAL cards of the decks: a
 * prohibition (« cannot attack », 1.3.3, read at the declaration of an attack, 7.1.1.1) and an invalidation (« Your
 * opponent's [On Play] effects are negated », 8.2.1.1), each an effect in progress with its duration.
 */
final class ProducedEffectsTest extends TestCase
{
    /**
     * OP14-118 « [Counter] If you have 2 or less Life cards, up to 1 of your opponent's active Characters cannot attack
     * during this turn. » played at the Counter step: its player chooses one of the ATTACKER's active Characters, which
     * is then no attacker for the rest of the turn — the attack in progress goes on —, and is one again on the
     * attacker's next turn (`this_turn` ended at 6.6.1.3, the Counter's player being the non-active one).
     */
    public function test_cannot_attack_keeps_a_character_from_declaring_until_the_end_of_the_turn(): void
    {
        $game = BattleGames::atTurn(3, ResolveGames::KAIDO, ResolveGames::ROBIN, 3);
        $attacker = BattleGames::active($game);
        $defender = 1 - $attacker;
        [$game, $card] = ResolveGames::inHand($game, $defender, 'OP14-118');
        $game = ResolveGames::keep($game, $defender, 'life', 2);
        [$game, $king] = FieldGames::place($game, $attacker, 'EB04-031');
        $leader = sprintf('s%d-c00', $attacker);
        self::assertContains('declare_attack:' . $king, PlayGames::ids($game));

        $declared = PlayGames::answer($game, 'declare_attack:' . $leader);
        $asked = BattleGames::leaderActionDeclined(
            PlayGames::answer($declared, 'attack_target:' . sprintf('s%d-c00', $defender)),
        );
        while (RequestKind::Block === PlayGames::kind($asked)) {
            $asked = PlayGames::answer($asked, 'no_block');
        }
        self::assertContains('counter_event:' . $card, PlayGames::ids($asked));
        $paid = PlayGames::answer(PlayGames::answer($asked, 'counter_event:' . $card), 'pay_cost');
        self::assertSame(RequestKind::Target, PlayGames::kind($paid), 'its player chooses the Character');
        self::assertSame($defender, $paid->state->pending?->seat);
        $chosen = ResolveGames::answer($paid, 'choose_target:' . $king);

        $effects = $chosen->state->effects->effects;
        self::assertCount(1, $effects);
        self::assertSame([ModifiedValue::Cannot, 'attack', [$king], EffectDuration::ThisTurn, $defender], [
            $effects[0]->modification->modifies, $effects[0]->modification->keyword, $effects[0]->cards,
            $effects[0]->duration, $effects[0]->seat]);
        $back = BattleGames::declined(PlayGames::answer($chosen, 'no_counter'));
        self::assertSame(RequestKind::Main, PlayGames::kind($back));
        self::assertNotContains('declare_attack:' . $king, PlayGames::ids($back), 'forbidden this turn (1.3.3)');

        $next = TurnGames::turns($back, 2);
        self::assertSame([], $next->state->effects->toArray(), 'ended at 6.6.1.3');
        self::assertContains('declare_attack:' . $king, PlayGames::ids($next), 'an attacker again');
        self::assertSame(SetupGames::bytes($next->state), SetupGames::bytes(SetupGames::referee()->replay($next->log)));
    }

    /**
     * OP09-081 Teach « [Activate: Main] You may trash 1 card from your hand: Your opponent's [On Play] effects are
     * negated until the end of your opponent's next turn. » — read literally (a doubt named in fiche 3.6.5): during the
     * opponent's next turn, OP17-016 Rakuyo's « [On Play] K.O. up to 2 … » is NOT ACTIVATED (8.2.1.1); the invalidation
     * ends at 6.6.1.3 of that turn, and on the opponent's turn after, the same `[On Play]` executes.
     */
    public function test_an_invalidation_produced_lasts_until_the_end_of_the_opponent_s_next_turn(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::TEACH, ResolveGames::ROBIN);
        self::assertContains('activate_effect:s0-c00=1', ResolveGames::ids($game));
        $active = self::settled(ResolveGames::answer($game, 'activate_effect:s0-c00=1'));
        $effects = $active->state->effects->effects;
        self::assertCount(1, $effects);
        self::assertSame([ModifiedValue::Negate, 'on_play', [], 1, EffectDuration::UntilEndOfOpponentsNextTurn], [
            $effects[0]->modification->modifies, $effects[0]->modification->keyword, $effects[0]->cards,
            $effects[0]->player, $effects[0]->duration]);

        $theirs = TurnGames::turns($active, 1);
        self::assertSame(1, $theirs->state->pending?->seat);
        self::assertCount(1, $theirs->state->effects->effects, 'still there on the opponent\'s turn');
        $negated = self::rakuyo($theirs);
        self::assertSame([['OP17-016', EffectOutcome::NOT_ACTIVATED, '8.2.1.1']], self::outcomes($negated));

        $later = TurnGames::turns($theirs, 2);
        self::assertSame([], $later->state->effects->toArray(), 'ended at 6.6.1.3 of the opponent\'s next turn');
        $executed = self::rakuyo($later);
        self::assertSame([['OP17-016', EffectOutcome::EXECUTED, null]], self::outcomes($executed));
        $replayed = SetupGames::referee()->replay($later->log);
        self::assertSame(SetupGames::bytes($later->state), SetupGames::bytes($replayed));
    }

    /**
     * OP16-039 « [Main] Up to 1 of your [Monkey.D.Luffy] cards gains [Double Attack] during this turn. Then, … » — the
     * target `card`: a card of the field, here the Leader OP16-022 [Monkey.D.Luffy], which gains [Double Attack] for
     * the turn (an effect in progress `keyword`, ended at 6.6.1.2).
     */
    public function test_gains_on_a_card_of_the_field(): void
    {
        $game = ResolveGames::atTurnFive('demonstration-luffy-vert-bleu', 'demonstration-ace-rouge');
        [$game, $event] = ResolveGames::inHand($game, 0, 'OP16-039');
        $asked = ResolveGames::play($game, $event);
        self::assertContains('choose_target:s0-c00', ResolveGames::ids($asked));

        $done = ResolveGames::answer($asked, 'choose_target:s0-c00');
        $granted = array_values(array_filter(
            $done->state->effects->effects,
            static fn ($effect): bool => ModifiedValue::Keyword === $effect->modification->modifies,
        ));
        self::assertCount(1, $granted);
        self::assertSame(['double_attack', ['s0-c00'], EffectDuration::ThisTurn], [$granted[0]->modification->keyword,
            $granted[0]->cards, $granted[0]->duration]);
    }

    /** The cost of the activation settled: each card asked, then the payment. */
    private static function settled(LiveGame $game): LiveGame
    {
        while (in_array(ResolveGames::offerKind($game), [RequestKind::Target, RequestKind::Pay], true)) {
            $ids = ResolveGames::ids($game);
            $pay = RequestKind::Pay === ResolveGames::offerKind($game);
            $game = ResolveGames::answer($game, $pay ? 'pay_cost' : $ids[1]);
        }

        return $game;
    }

    private static function rakuyo(LiveGame $game): LiveGame
    {
        [$game, $rakuyo] = ResolveGames::inHand($game, 1, 'OP17-016');
        $played = ResolveGames::play($game, $rakuyo);
        self::assertContains($rakuyo, $played->state->seat(1)->zone(ZoneKind::Character)->ids());

        return $played;
    }

    /** @return list<array{0: string, 1: string, 2: ?string}> number, status and rule of the last fact's outcomes */
    private static function outcomes(LiveGame $game): array
    {
        return array_map(
            static fn (EffectOutcome $outcome): array => [$outcome->number, $outcome->status,
                EffectOutcome::NOT_ACTIVATED === $outcome->status ? $outcome->missing : null],
            $game->state->resolution->outcomes,
        );
    }
}
