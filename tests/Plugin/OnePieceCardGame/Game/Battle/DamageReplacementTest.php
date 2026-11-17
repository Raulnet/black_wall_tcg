<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Battle\DamageReplacements;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\FieldGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.11 — the replacement of a DAMAGE (8.1.3.4, 4.6, schema 1.7 `replacedPredicate: takes_damage`), on the REAL
 * card of the lists: EB05-052 Gloriosa « If you would take damage, you may trash this Character instead. »
 */
final class DamageReplacementTest extends TestCase
{
    /**
     * Seat 0's Leader wins against seat 1's Leader: before the top Life card moves, seat 1 — the player who would
     * take the damage — is asked: « apply » naming Gloriosa, and « do not apply » (« you may »).
     * Applied: Gloriosa goes to its owner's trash (a trash, not a K.O., 10.2.1.3), its DON!! back rested (6.5.5.4);
     * the damage is not dealt — the Life and the hand unchanged, no [Trigger] —, the battle ends.
     */
    public function test_gloriosa_applied_trashes_itself_and_no_damage_is_dealt(): void
    {
        [$asked, $gloriosa, $given, $life, $hand] = self::attacked();
        self::assertSame(RequestKind::Choice, $asked->state->pending?->kind);
        self::assertSame(1, $asked->state->pending->seat, 'the player who would take the damage (8.1.3.4.1)');
        self::assertSame([], $asked->state->pending->about, 'about the battle, not copied');
        self::assertSame(['apply_replacement:' . $gloriosa . '=0', 'decline_replacement'], ResolveGames::ids($asked));

        $done = ResolveGames::answer($asked, 'apply_replacement:' . $gloriosa . '=0');

        $side = $done->state->seat(1);
        self::assertSame($gloriosa, $side->zone(ZoneKind::Trash)->ids()[0], 'trashed, on top of the trash');
        self::assertNotContains($gloriosa, $side->zone(ZoneKind::Character)->ids());
        self::assertSame($life, $side->zone(ZoneKind::Life)->ids(), 'no Life card taken');
        self::assertSame($hand, $side->zone(ZoneKind::Hand)->ids());
        self::assertSame(DonState::Rested, self::don($done, $given));
        self::assertSame([['EB05-052', DamageReplacements::WINDOW, EffectOutcome::EXECUTED]], self::outcomes($done));
        self::assertNull($done->state->battle);
        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** « Do not apply » (8.1.3.4.1): written not activated, Gloriosa stays, the top Life card goes to the hand. */
    public function test_gloriosa_declined_the_damage_is_dealt(): void
    {
        [$asked, $gloriosa, , $life] = self::attacked();

        $done = BattleGames::declined(ResolveGames::answer($asked, 'decline_replacement'));

        $side = $done->state->seat(1);
        self::assertContains($gloriosa, $side->zone(ZoneKind::Character)->ids());
        self::assertSame(array_slice($life, 1), $side->zone(ZoneKind::Life)->ids(), 'the top Life card taken');
        self::assertContains($life[0], $side->zone(ZoneKind::Hand)->ids());
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * No Life left: the damage would be the defeat of 9.2.1.1. Applied, no damage is taken, so no defeat; declined, the
     * Leader takes it and seat 0 wins.
     */
    public function test_no_life_left_applied_is_no_defeat_and_declined_is(): void
    {
        [$asked] = self::attacked(0);
        self::assertSame(RequestKind::Choice, $asked->state->pending?->kind);
        $offer = ResolveGames::ids($asked);

        $saved = ResolveGames::answer($asked, $offer[0]);
        self::assertNull($saved->state->outcome);
        self::assertFalse($saved->state->seat(1)->leaderDamagedWithoutLife);

        $lost = ResolveGames::answer($asked, 'decline_replacement');
        self::assertSame(0, $lost->state->outcome?->winner);
    }

    /** Two Gloriosa on the field: one « apply » per card that can, and the refusal. */
    public function test_two_gloriosa_one_answer_each(): void
    {
        [$game, $first, $second] = self::arranged(true);

        $asked = BattleGames::attack($game, 's0-c00', 's1-c00');

        $ids = ResolveGames::ids($asked);
        self::assertContains('apply_replacement:' . $first . '=0', $ids);
        self::assertContains('apply_replacement:' . $second . '=0', $ids);
        self::assertCount(3, $ids);
        $done = ResolveGames::answer($asked, 'apply_replacement:' . $second . '=0');
        $characters = $done->state->seat(1)->zone(ZoneKind::Character)->ids();
        self::assertContains($first, $characters, 'replaced once (8.1.3.4.3)');
    }

    /**
     * ADR 0260 — a damage of 2 is ONE damage: OP16-003 Newgate « [Your Turn] Your Leader gains [Double Attack] and
     * +2000 power » on seat 0 (no card of the lists prints [Double Attack] itself: the Leader is granted it by this
     * permanent). Gloriosa is asked ONCE, before the damage; applied, it replaces the damage whole — both Life cards
     * stay, the battle ends.
     */
    public function test_a_damage_of_two_is_asked_once_and_replaced_whole(): void
    {
        [$game, $gloriosa] = self::doubled();
        $life = $game->state->seat(1)->zone(ZoneKind::Life)->ids();
        $hand = $game->state->seat(1)->zone(ZoneKind::Hand)->ids();

        $asked = BattleGames::attack($game, 's0-c00', 's1-c00');
        self::assertSame(2, $asked->state->battle?->damages, 'one damage, of value 2 (10.1.2.1)');
        self::assertSame(['apply_replacement:' . $gloriosa . '=0', 'decline_replacement'], ResolveGames::ids($asked));

        $done = ResolveGames::answer($asked, 'apply_replacement:' . $gloriosa . '=0');

        $side = $done->state->seat(1);
        self::assertSame($life, $side->zone(ZoneKind::Life)->ids(), 'no Life card taken: the damage of 2 replaced');
        self::assertSame($hand, $side->zone(ZoneKind::Hand)->ids());
        self::assertSame($gloriosa, $side->zone(ZoneKind::Trash)->ids()[0]);
        self::assertSame([['EB05-052', DamageReplacements::WINDOW, EffectOutcome::EXECUTED]], self::outcomes($done));
        self::assertNull($done->state->battle);
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** Declined (8.1.3.4.1): both damages are dealt, one Life card after the other (4.6.2.2), never asked again. */
    public function test_a_damage_of_two_declined_takes_two_life_cards(): void
    {
        [$game, $gloriosa] = self::doubled();
        $life = $game->state->seat(1)->zone(ZoneKind::Life)->ids();

        $done = BattleGames::declined(ResolveGames::answer(
            BattleGames::attack($game, 's0-c00', 's1-c00'),
            'decline_replacement',
        ));

        $side = $done->state->seat(1);
        self::assertSame(array_slice($life, 2), $side->zone(ZoneKind::Life)->ids(), 'two Life cards taken');
        self::assertContains($life[0], $side->zone(ZoneKind::Hand)->ids());
        self::assertContains($life[1], $side->zone(ZoneKind::Hand)->ids());
        self::assertContains($gloriosa, $side->zone(ZoneKind::Character)->ids());
        self::assertNull($done->state->battle, 'the replacement is not asked a second time');
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * One Life card left: declined, the first damage takes it, the second is taken with no Life — the defeat of
     * 9.2.1.1, seat 0 wins; applied, nothing is taken and nobody loses.
     */
    public function test_a_damage_of_two_on_one_life_card(): void
    {
        [$game] = self::doubled();
        $game = ResolveGames::keep($game, 1, 'life', 1);
        $asked = BattleGames::attack($game, 's0-c00', 's1-c00');
        self::assertSame(RequestKind::Choice, $asked->state->pending?->kind);

        $saved = ResolveGames::answer($asked, ResolveGames::ids($asked)[0]);
        self::assertNull($saved->state->outcome);
        self::assertCount(1, $saved->state->seat(1)->zone(ZoneKind::Life)->ids());

        $lost = BattleGames::declined(ResolveGames::answer($asked, 'decline_replacement'));
        self::assertSame(0, $lost->state->outcome?->winner);
        self::assertSame([], $lost->state->seat(1)->zone(ZoneKind::Life)->ids());
    }

    /** @return array{0: LiveGame, 1: string} seat 0's Leader granted [Double Attack] by OP16-003, Gloriosa on seat 1 */
    private static function doubled(): array
    {
        [$game, $gloriosa] = self::arranged();
        [$game] = FieldGames::place($game, 0, 'OP16-003');

        return [$game, $gloriosa];
    }

    /**
     * Seat 0 (Kaido's list) to attack with its Leader at 9000; seat 1 (Robin's list) with Gloriosa on its field, a
     * DON!! given to it, no Counter in hand and `$life` Life cards.
     *
     * @return array{0: LiveGame, 1: string, 2: string, 3: list<string>, 4: list<string>}
     */
    private static function attacked(?int $life = null): array
    {
        [$game, $gloriosa] = self::arranged();
        [$game, $given] = FieldGames::give($game, 1, $gloriosa);
        if (null !== $life) {
            $game = ResolveGames::keep($game, 1, 'life', $life);
        }
        $side = $game->state->seat(1);
        [$lives, $hand] = [$side->zone(ZoneKind::Life)->ids(), $side->zone(ZoneKind::Hand)->ids()];

        return [BattleGames::attack($game, 's0-c00', 's1-c00'), $gloriosa, $given, $lives, $hand];
    }

    /** @return array{0: LiveGame, 1: string, 2: string} the game, Gloriosa, and the second one when `$two` */
    private static function arranged(bool $two = false): array
    {
        $game = ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::ROBIN);
        [$game, $gloriosa] = FieldGames::place($game, 1, 'EB05-052');
        [$game, $second] = $two ? FieldGames::place($game, 1, 'EB05-052') : [$game, ''];
        $game = BattleGames::withoutCounters($game, 1);
        foreach ([1, 2, 3, 4] as $ignored) {
            [$game] = FieldGames::give($game, 0, 's0-c00');
        }

        return [$game, $gloriosa, $second];
    }

    private static function don(LiveGame $game, string $id): DonState
    {
        foreach ($game->state->seat(1)->dons as $don) {
            if ($don->id === $id) {
                return $don->state;
            }
        }
        self::fail('No DON!! ' . $id);
    }

    /** @return list<array{0: string, 1: string, 2: string}> number, window and status of the last fact's outcomes */
    private static function outcomes(LiveGame $game): array
    {
        return array_map(
            static fn (EffectOutcome $outcome): array => [$outcome->number, $outcome->window, $outcome->status],
            $game->state->resolution->outcomes,
        );
    }
}
