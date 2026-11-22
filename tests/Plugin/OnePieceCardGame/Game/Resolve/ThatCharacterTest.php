<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Cost\CostGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.11, seconde tranche — OP09-093 (Marshall.D.Teach) `t1`, on REAL cards: « [Activate: Main] [Once Per Turn]
 * If your Leader has the {Blackbeard Pirates} type and this Character was played on this turn, negate the effect of up
 * to 1 of your opponent's Leader during this turn. Then, negate the effect of up to 1 of your opponent's Characters and
 * that Character cannot attack until the end of your opponent's next turn. »
 *
 * « that Character » is the ACTOR of the prohibition, an anaphora (`owner: demonstrative`, `refersTo` the `of` of the
 * second `negate`): it designates the Character that clause designated. So the reach of the « si » (4.10.2) changes
 * nothing — the « Then » clause blocked by 4.10.2, the third designates nothing — and the effect is executed.
 */
final class ThatCharacterTest extends TestCase
{
    private const string TEACH = 'OP09-093';
    private const string USOPP = 'OP17-080';

    public function test_played_this_turn_the_leader_and_that_character_are_negated_and_it_cannot_attack(): void
    {
        [$game, $teach, $usopp] = self::board();
        $played = ResolveGames::play($game, $teach);
        self::assertSame(RequestKind::Main, $played->state->pending?->kind);

        $activated = ResolveGames::answer($played, 'activate_effect:' . $teach . '=1');
        $leader = ResolveGames::answer($activated, 'choose_target:s1-c00');
        $done = ResolveGames::answer($leader, 'choose_target:' . $usopp);

        self::assertSame([[$teach, 't1', EffectOutcome::EXECUTED]], self::outcomes($activated));
        self::assertSame([
            ['negate', ['s1-c00'], 'this_turn'],
            ['negate', [$usopp], 'until_end_of_opponents_next_turn'],
            ['cannot', [$usopp], 'until_end_of_opponents_next_turn'],
        ], self::effects($done));
        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * Not played this turn: the head « si » is false — the effect is offered, said idle (ADR 0309); activated, nothing
     * is negated and Usopp stays.
     */
    public function test_not_played_this_turn_nothing_is_applied(): void
    {
        [$game, , $usopp] = self::board();
        [$game, $teach] = CostGames::onField($game, 0, self::TEACH);

        self::assertContains('activate_effect:' . $teach . '=1', ResolveGames::idle($game));
        $done = ResolveGames::answer($game, 'activate_effect:' . $teach . '=1');
        if (RequestKind::Pay === ResolveGames::offerKind($done)) {
            $done = ResolveGames::answer($done, 'pay_cost');
        }

        self::assertSame([], self::effects($done));
        self::assertContains($usopp, $done->state->seat(1)->zone(ZoneKind::Character)->ids());
        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
    }

    /** @return array{0: LiveGame, 1: string, 2: string} Teach's list against Robin's, Teach in hand, Usopp on seat 1 */
    private static function board(): array
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::TEACH, ResolveGames::ROBIN), 0);
        [$game, $teach] = ResolveGames::inHand($game, 0, self::TEACH);
        [$game, $usopp] = CostGames::onField($game, 1, self::USOPP);

        return [$game, $teach, $usopp];
    }

    /** @return list<array{0: string, 1: string, 2: string}> */
    private static function outcomes(LiveGame $game): array
    {
        return array_values(array_map(
            static fn (EffectOutcome $outcome): array => [$outcome->card, $outcome->effect, $outcome->status],
            array_filter(
                $game->state->resolution->outcomes,
                static fn (EffectOutcome $outcome): bool => self::TEACH === $outcome->number,
            ),
        ));
    }

    /** @return list<array{0: string, 1: list<string>, 2: string}> what each effect in progress of seat 0 modifies */
    private static function effects(LiveGame $game): array
    {
        $effects = [];
        foreach ($game->state->effects->toArray() as $effect) {
            if (0 === $effect['seat']) {
                $effects[] = [$effect['modifies'], $effect['cards'] ?? [], $effect['until']];
            }
        }

        return $effects;
    }
}
