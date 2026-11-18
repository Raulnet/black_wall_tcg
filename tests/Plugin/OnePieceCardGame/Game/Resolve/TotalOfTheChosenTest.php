<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameStateInvariants;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Cost\CostGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.15 — `Selector.total` and the quantity `chosen` (8.4.4, ADR 0229), on the REAL card and its REAL artefact:
 * `OP17-119` (Loki) « [On Play] K.O. your opponent's Characters with a total cost of 4 or less. »
 *
 * The player of the effect designates one Character at a time; each step offers the Characters whose CURRENT cost
 * still fits in what is left of 4; « Ne rien choisir » (finish) only once one is designated (lecture B of 8.4.4.1,
 * the question recorded); each K.O. through `KnockOut`.
 */
final class TotalOfTheChosenTest extends TestCase
{
    private const string LOKI = 'OP17-119';
    private const string CHOPPER = 'OP17-084'; // cost 1
    private const string ROBIN = 'OP17-087'; // cost 2
    private const string MARIA = 'OP08-074'; // cost 3
    private const string BELLAMY = 'EB04-018'; // cost 4
    private const string PERFORMERS = 'OP17-061'; // cost 9

    public function test_one_at_a_time_within_what_is_left_of_the_total(): void
    {
        [$game, $loki, $theirs] = self::board([self::CHOPPER, self::ROBIN, self::MARIA, self::BELLAMY]);
        [$chopper, $robin, $maria, $bellamy] = $theirs;

        $asked = ResolveGames::play($game, $loki);
        self::assertSame(RequestKind::Target, ResolveGames::offerKind($asked));
        self::assertSame(self::targets([$chopper, $robin, $maria, $bellamy]), self::sorted($asked), 'no finish yet');

        $second = ResolveGames::answer($asked, 'choose_target:' . $robin);
        self::assertSame(['choose_nothing', 'choose_target:' . $chopper], ResolveGames::ids($second), '2 left');

        $done = ResolveGames::answer($second, 'choose_target:' . $chopper);
        self::assertSame(RequestKind::Main, ResolveGames::offerKind($done), '1 left: nothing fits, done');
        $field = $done->state->seat(1)->zone(ZoneKind::Character)->ids();
        self::assertSame([$maria, $bellamy], $field);
        $trash = $done->state->seat(1)->zone(ZoneKind::Trash)->ids();
        self::assertContains($robin, $trash);
        self::assertContains($chopper, $trash);
        self::assertSame([], GameStateInvariants::violations($done->state));
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    public function test_finishing_after_one(): void
    {
        [$game, $loki, [$chopper, $robin]] = self::board([self::CHOPPER, self::ROBIN]);
        $asked = ResolveGames::play($game, $loki);
        $second = ResolveGames::answer($asked, 'choose_target:' . $chopper);
        self::assertSame(['choose_nothing', 'choose_target:' . $robin], ResolveGames::ids($second), '3 left');

        $done = ResolveGames::answer($second, 'choose_nothing');
        self::assertSame([$robin], $done->state->seat(1)->zone(ZoneKind::Character)->ids());
        self::assertContains($chopper, $done->state->seat(1)->zone(ZoneKind::Trash)->ids());
    }

    public function test_a_single_fitting_character_is_taken_and_none_asks_nothing(): void
    {
        [$game, $loki, [$bellamy, $performers]] = self::board([self::BELLAMY, self::PERFORMERS]);
        $done = ResolveGames::play($game, $loki);
        self::assertSame(RequestKind::Main, ResolveGames::offerKind($done), 'one result possible: no request');
        self::assertSame([$performers], $done->state->seat(1)->zone(ZoneKind::Character)->ids(), 'cost 4: K.O.\'d');
        self::assertContains($bellamy, $done->state->seat(1)->zone(ZoneKind::Trash)->ids());

        [$game, $loki] = self::board([self::PERFORMERS]);
        $none = ResolveGames::play($game, $loki);
        self::assertSame(RequestKind::Main, ResolveGames::offerKind($none), 'nothing fits: not carried out (1.3.2)');
        self::assertCount(1, $none->state->seat(1)->zone(ZoneKind::Character)->cards);
    }

    /**
     * Loki in seat 0's hand with every DON!! active, `$numbers` on seat 1's field.
     *
     * @param list<string> $numbers
     *
     * @return array{0: LiveGame, 1: string, 2: list<string>}
     */
    private static function board(array $numbers): array
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::KOALA, ResolveGames::KAIDO), 0);
        $theirs = [];
        foreach ($numbers as $number) {
            [$game, $theirs[]] = CostGames::onField($game, 1, $number);
        }
        [$game, $loki] = ResolveGames::inHand($game, 0, self::LOKI);

        return [$game, $loki, $theirs];
    }

    /**
     * @param list<string> $ids
     *
     * @return list<string>
     */
    private static function targets(array $ids): array
    {
        $targets = array_map(static fn (string $id): string => 'choose_target:' . $id, $ids);
        sort($targets);

        return $targets;
    }

    /** @return list<string> */
    private static function sorted(LiveGame $game): array
    {
        $ids = ResolveGames::ids($game);
        sort($ids);

        return $ids;
    }
}
