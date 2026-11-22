<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.17, ADR 0296 — the effects ONE event opens for one player are resolved in the order that player chooses
 * (8.6.1.1), never skipped. One K.O. opens two effects of Robin's seat: EB05-022's « [On K.O.] Draw 2 cards. »
 * (<Wisdom>, no [Blocker]) and the Leader EB05-010's « [Once Per Turn] When one of your Characters with the <Wisdom>
 * attribute and without [Blocker] is K.O.'d, add up to 1 card from the top of your deck to the top of your Life
 * cards. ». The FAQ says the same of two `[On Play]` played together (OP06-086, OP10-058: « in the order of their
 * choosing »).
 */
final class EffectOrderTest extends TestCase
{
    /**
     * Teach's « K.O. up to 1 Character with a cost of 3 or less » K.O.s EB05-022: once Teach's effect has resolved
     * (8.6.3), Robin's seat is asked `order` about both cards — one « Résoudre cet effet d'abord » per effect, named by
     * its index in its card's artefact. The Leader first: its target is asked, then the [On K.O.] draws 2 with no
     * second question. The fact recorded is `order_effects`, and the game replays to the byte.
     */
    public function test_the_player_chooses_which_of_its_effects_opened_together_resolves_first(): void
    {
        [$asked, $character] = self::knockedOut();

        self::assertSame(RequestKind::Order, $asked->state->pending?->kind);
        self::assertSame(1, $asked->state->pending->seat);
        self::assertSame(['resolve_first:s1-c00=0', 'resolve_first:' . $character . '=0'], ResolveGames::ids($asked));
        self::assertSame([], self::outcomes($asked), 'nothing skipped, nothing started');

        $leader = ResolveGames::answer($asked, 'resolve_first:s1-c00=0');
        $fact = $leader->log->facts[count($leader->log->facts) - 1];
        self::assertSame([FactKind::OrderEffects, ['s1-c00'], 'e0'], [$fact->kind, $fact->cards, $fact->option]);
        self::assertSame(RequestKind::Target, $leader->state->pending?->kind, 'the Leader\'s effect resolves first');
        $top = $leader->state->seat(1)->zone(ZoneKind::Deck)->ids()[0];
        $hand = $leader->state->seat(1)->zone(ZoneKind::Hand)->count();

        $done = ResolveGames::answer($leader, 'choose_target:' . $top);

        self::assertSame($top, $done->state->seat(1)->zone(ZoneKind::Life)->ids()[0]);
        self::assertSame($hand + 2, $done->state->seat(1)->zone(ZoneKind::Hand)->count(), 'then the [On K.O.]');
        self::assertSame(RequestKind::Main, $done->state->pending?->kind, 'the last of the group waits alone: no ask');
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** The other order: the [On K.O.] draws first, then the Leader's effect asks its target — never asked again. */
    public function test_the_other_order_resolves_the_on_ko_first(): void
    {
        [$asked, $character] = self::knockedOut();
        $hand = $asked->state->seat(1)->zone(ZoneKind::Hand)->count();

        $drawn = ResolveGames::answer($asked, 'resolve_first:' . $character . '=0');

        self::assertSame($hand + 2, $drawn->state->seat(1)->zone(ZoneKind::Hand)->count());
        self::assertSame(RequestKind::Target, $drawn->state->pending?->kind, 'the Leader\'s effect, without an order');
        self::assertContains(['EB05-022', 'on_ko', EffectOutcome::EXECUTED], self::outcomes($drawn));
        $replayed = SetupGames::referee()->replay($drawn->log);
        self::assertSame(SetupGames::bytes($drawn->state), SetupGames::bytes($replayed));
    }

    /** An answer outside the group is refused by the offer, with the rule of the request (8.6.1.1). */
    public function test_an_effect_outside_the_group_is_refused(): void
    {
        [$asked] = self::knockedOut();

        $ruling = SetupGames::referee()->answer($asked, 1, 'resolve_first:s1-c00=1');

        self::assertFalse($ruling->verdict->isAccepted());
        self::assertSame('8.6.1.1', $ruling->verdict->rule);
    }

    /** @return array{0: LiveGame, 1: string} the `order` request posed, and EB05-022's identity */
    private static function knockedOut(): array
    {
        $game = ResolveGames::atTurnFive(ResolveGames::TEACH, ResolveGames::ROBIN);
        [$game, $teach] = FieldGames::place($game, 0, 'ST27-005');
        [$game, $character] = FieldGames::place($game, 1, 'EB05-022');

        $asked = ResolveGames::answer($game, 'activate_effect:' . $teach . '=0');

        return [ResolveGames::answer($asked, 'choose_target:' . $character), $character];
    }

    /** @return list<array{0: string, 1: string, 2: string}> */
    private static function outcomes(LiveGame $game): array
    {
        return array_map(
            static fn (EffectOutcome $outcome): array => [$outcome->number, $outcome->window, $outcome->status],
            $game->state->resolution->outcomes,
        );
    }
}
