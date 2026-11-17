<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\Prohibitions;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameStateInvariants;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Tests\Plugin\OnePieceCardGame\Game\Battle\BattleGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.12, ADR 0261 — OP16-032 Boa Hancock « [On Play] Up to 1 of your opponent's Characters other than
 * [Monkey.D.Luffy] cannot be rested until the end of your opponent's next End Phase. »: the card designated is
 * immobilised — it neither attacks (7.1.1.1) nor blocks (10.1.4.1), its cost « rest this Character » cannot be paid
 * (8.3.1.3), an effect does not rest it (1.3.3) — until the end of the opponent's next turn (6.6.1.3); it is not rested
 * by the effect, and its Refresh Phase sets it active as usual (6.2.4).
 */
final class CannotBeRestedTest extends TestCase
{
    private const string LUFFY_LIST = 'demonstration-luffy-vert-bleu';
    private const string ACE_LIST = 'demonstration-ace-rouge';
    private const string HANCOCK = 'OP16-032';
    private const string BLENHEIM = 'OP17-012'; // [Blocker], cost 2
    private const string RAKUYO = 'OP17-016';   // cost 3
    private const string ACE = 'OP16-049';      // « [Activate: Main] You may rest this Character: Draw 1 card. »
    private const string PISTOL = 'OP16-039';   // « … Then, if your Leader has the {Impel Down} type, rest up to 2 … »
    private const string LUFFY = 'OP16-052';    // Monkey.D.Luffy

    /**
     * Played on seat 0's turn 5: Blenheim designated, still ACTIVE. It does not block seat 0's attack this turn; on
     * seat 1's turn 6 it is not offered as an attacker (Rakuyo is); the prohibition ends at 6.6.1.3 of turn 6, and on
     * turn 8 Blenheim attacks.
     */
    public function test_neither_attack_nor_block_until_the_end_of_the_opponent_s_turn(): void
    {
        [$game, $blenheim, $rakuyo] = self::opponents('active');
        $hancocked = self::hancock($game, $blenheim);
        self::assertSame(Orientation::Active, self::orientation($hancocked, $blenheim), 'not rested by the effect');
        self::assertTrue(Prohibitions::restForbidden($hancocked->state, $blenheim));

        $attacked = PlayGames::answer(PlayGames::answer($hancocked, 'declare_attack:s0-c00'), 'attack_target:s1-c00');
        $attacked = BattleGames::leaderActionDeclined($attacked);
        self::assertNotSame(RequestKind::Block, $attacked->state->pending?->kind, 'Blenheim cannot block (10.1.4.1)');
        $turn6 = ResolveGames::answer(BattleGames::declined($attacked), 'end_main_phase');

        self::assertSame(1, $turn6->state->pending?->seat);
        $offer = ResolveGames::ids($turn6);
        self::assertNotContains('declare_attack:' . $blenheim, $offer, 'cannot attack (7.1.1.1)');
        self::assertContains('declare_attack:' . $rakuyo, $offer);

        $turn7 = ResolveGames::answer($turn6, 'end_main_phase');
        self::assertFalse(Prohibitions::restForbidden($turn7->state, $blenheim), 'ended at 6.6.1.3 of turn 6');
        $turn8 = ResolveGames::answer($turn7, 'end_main_phase');
        self::assertContains('declare_attack:' . $blenheim, ResolveGames::ids($turn8));
        self::assertSame([], GameStateInvariants::violations($turn8->state));
        $replayed = SetupGames::referee()->replay($turn8->log);
        self::assertSame(SetupGames::bytes($turn8->state), SetupGames::bytes($replayed));
    }

    /**
     * A Character designated already RESTED stays rested; its Refresh Phase sets it active (6.2.4), and it still
     * cannot attack.
     */
    public function test_a_rested_card_stays_rested_and_its_refresh_sets_it_active(): void
    {
        [$game, , $rakuyo] = self::opponents('rested');
        $hancocked = self::hancock($game, $rakuyo);
        self::assertSame(Orientation::Rested, self::orientation($hancocked, $rakuyo));

        $turn6 = ResolveGames::answer($hancocked, 'end_main_phase');

        self::assertSame(Orientation::Active, self::orientation($turn6, $rakuyo), 'set active by the Refresh Phase');
        self::assertNotContains('declare_attack:' . $rakuyo, ResolveGames::ids($turn6));
    }

    /** « You may rest this Character: Draw 1 card. » — its cost cannot be paid (8.3.1.3): not offered; another is. */
    public function test_a_cost_that_rests_it_cannot_be_paid(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(self::LUFFY_LIST, self::ACE_LIST), 0);
        [$game, $stunned] = FieldGames::place($game, 1, self::ACE);
        [$game, $free] = FieldGames::place($game, 1, self::ACE);

        $turn6 = ResolveGames::answer(self::hancock($game, $stunned), 'end_main_phase');

        $offer = ResolveGames::ids($turn6);
        self::assertNotContains('activate_effect:' . $stunned . '=0', $offer);
        self::assertContains('activate_effect:' . $free . '=0', $offer);
    }

    /**
     * OP16-039 « … Then, if your Leader has the {Impel Down} type, rest up to 2 of your opponent's Characters with a
     * cost of 3 or less. » — both designated: Blenheim is rested, Rakuyo (immobilised) is not (1.3.3); the effect is
     * executed.
     */
    public function test_an_effect_does_not_rest_it(): void
    {
        [$game, $blenheim, $rakuyo] = self::opponents('active');
        [$game] = FieldGames::place($game, 0, self::LUFFY);
        $hancocked = self::hancock($game, $rakuyo);
        [$hancocked, $pistol] = ResolveGames::inHand($hancocked, 0, self::PISTOL);

        $played = ResolveGames::play($hancocked, $pistol);
        $chosen = false;
        while (RequestKind::Target === $played->state->pending?->kind) {
            $ids = ResolveGames::ids($played);
            $both = array_values(array_filter(
                $ids,
                static fn (string $id): bool => str_contains($id, $blenheim) && str_contains($id, $rakuyo),
            ));
            $chosen = $chosen || [] !== $both;
            $played = ResolveGames::answer($played, $both[0] ?? $ids[count($ids) - 1]);
        }
        self::assertTrue($chosen, 'both designated by the `rest`');

        self::assertSame(Orientation::Rested, self::orientation($played, $blenheim));
        self::assertSame(Orientation::Active, self::orientation($played, $rakuyo), 'cannot be rested (1.3.3)');
        $replayed = SetupGames::referee()->replay($played->log);
        self::assertSame(SetupGames::bytes($played->state), SetupGames::bytes($replayed));
    }

    /**
     * Seat 0 (Luffy's list) at turn 5, every DON!! active; on seat 1's field Blenheim and Rakuyo, `$state`.
     *
     * @return array{0: LiveGame, 1: string, 2: string}
     */
    private static function opponents(string $state): array
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(self::LUFFY_LIST, self::ACE_LIST), 0);
        [$game, $blenheim] = FieldGames::place($game, 1, self::BLENHEIM, $state);
        [$game, $rakuyo] = FieldGames::place($game, 1, self::RAKUYO, $state);

        return [BattleGames::withoutCounters($game, 1), $blenheim, $rakuyo];
    }

    /** Hancock played from the hand, paid; `$target` chosen among the opponent's Characters. */
    private static function hancock(LiveGame $game, string $target): LiveGame
    {
        [$game, $hancock] = ResolveGames::inHand($game, 0, self::HANCOCK);
        $asked = ResolveGames::play($game, $hancock);
        self::assertSame(RequestKind::Target, $asked->state->pending?->kind);
        self::assertContains('choose_nothing', ResolveGames::ids($asked), 'up to 1');
        self::assertSame(EffectOutcome::EXECUTED, self::outcome($asked, 't1'), 'executed, no longer skipped');

        return ResolveGames::answer($asked, 'choose_target:' . $target);
    }

    private static function orientation(LiveGame $game, string $id): ?Orientation
    {
        return $game->state->seat(1)->cardsById()[$id]->orientation ?? null;
    }

    private static function outcome(LiveGame $game, string $effect): ?string
    {
        foreach ($game->state->resolution->outcomes as $outcome) {
            if (self::HANCOCK === $outcome->number && $effect === $outcome->effect) {
                return $outcome->status;
            }
        }

        return null;
    }
}
