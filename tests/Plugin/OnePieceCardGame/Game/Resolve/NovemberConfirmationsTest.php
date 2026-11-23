<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\RestedEvents;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.26, point 5 — the two answers of 2026-11-23 that confirm what the engine does, held by a test: a
 * replacement declined for a Character is asked again for the next one (ADR 0345), a card that arrives rested does not
 * « become » rested (ADR 0350) — on REAL cards and their REAL artefacts.
 */
final class NovemberConfirmationsTest extends TestCase
{
    private const string RAKUYO = 'OP17-016'; // [On Play] K.O. up to 2 of your opponent's Characters with 2000 base …
    private const string LABOON = 'OP15-035'; // If your Character with 7000 base power or less would be removed …
    private const string WEAK = 'EB01-017';   // [Blocker], 2000 power
    private const string RESTS = 'OP14-032';  // [Your Turn] When this Character becomes rested, rest up to 1 …

    /**
     * ADR 0345 — two Characters K.O.'d by one instruction, the first one not Laboon: the replacement declined for it,
     * that one is K.O.'d, and Laboon's player is asked again for Laboon; applied, Laboon stays.
     */
    public function test_a_replacement_declined_is_asked_again_for_the_next_character(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $other] = FieldGames::place($game, 1, self::WEAK);
        [$game, $laboon] = FieldGames::place($game, 1, self::LABOON);
        [$game, $card] = ResolveGames::inHand($game, 0, self::RAKUYO);
        $asked = ResolveGames::play($game, $card);
        $threatened = ResolveGames::answer($asked, 'choose_target:' . $other . ',' . $laboon);
        self::assertSame([RequestKind::Choice, 1], [ResolveGames::offerKind($threatened),
            $threatened->state->pending?->seat]);

        $declined = ResolveGames::answer($threatened, self::decline($threatened));

        self::assertNotContains($other, $declined->state->seat(1)->zone(ZoneKind::Character)->ids());
        self::assertSame([RequestKind::Choice, 1], [ResolveGames::offerKind($declined),
            $declined->state->pending?->seat], 'asked again, for Laboon');
        $replace = array_values(array_filter(
            ResolveGames::ids($declined),
            static fn (string $id): bool => str_starts_with($id, 'apply_replacement'),
        ));
        $done = ResolveGames::answer($declined, $replace[0]);
        self::assertContains($laboon, $done->state->seat(1)->zone(ZoneKind::Character)->ids());
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** ADR 0350 — OP14-032 arriving on the field rested: no passage from active to rested, no window. */
    public function test_a_card_arriving_rested_does_not_become_rested(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        $before = $game->state;
        [$arrived] = FieldGames::place($game, 0, self::RESTS, 'rested');
        $events = new RestedEvents(new ArtefactFiles(), SetupGames::corpus());

        self::assertSame([], $events->between($before, $arrived->state, 0, null));
        self::assertSame([], $events->between($before, $arrived->state, 1, 's1-c00'));
    }

    private static function decline(LiveGame $game): string
    {
        $declines = array_values(array_filter(
            PlayGames::ids($game),
            static fn (string $id): bool => !str_starts_with($id, 'apply_replacement'),
        ));
        self::assertCount(1, $declines);

        return $declines[0];
    }
}
