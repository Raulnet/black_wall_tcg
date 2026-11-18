<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.15 — `Count.offset` and two counts compared (1.3.6), and the DON!! « on your field », given ones included
 * (ADR 0230), on REAL cards and their REAL artefacts:
 * - `EB05-033` « [On Play] If your Leader has the {Straw Hat Crew} type and the number of DON!! cards on your field is
 *   at least 6 less than the number on your opponent's field, draw 3 cards and trash 2 cards from your hand. Then, add
 *   up to 4 DON!! cards as rested from your DON!! deck. » — mine ≤ theirs − 6;
 * - `OP16-058` « [Main] If you have 10 DON!! cards on your field, … » and `OP15-078` « [Counter] … Then, if you have 6
 *   or less DON!! cards on your field, draw 1 card. » — every reader of a count of the DON!! of a field counts the
 *   given ones: 6 in the cost area and 2 given are 8.
 */
final class TwoCountsTest extends TestCase
{
    private const string NAMI = 'EB05-033';

    /** @return iterable<string, array{0: int, 1: int, 2: int, 3: bool}> mine in the cost area, given, theirs, held */
    public static function bounds(): iterable
    {
        yield '4 against 10: 4 ≤ 4' => [4, 0, 10, true];
        yield '5 against 10: 5 > 4' => [5, 0, 10, false];
        yield '2 and 2 given against 10: 4 ≤ 4' => [2, 2, 10, true];
        yield '3 and 2 given against 10: 5 > 4' => [3, 2, 10, false];
        yield '0 against 5: 0 > −1, never clamped' => [0, 0, 5, false];
        yield '0 against 6: 0 ≤ 0' => [0, 0, 6, true];
        yield '4 against 8 and 2 given: 4 ≤ 4' => [4, 0, -10, true];
    }

    /** EB05-033's second leaf at its bounds; a negative « theirs » is that many on the field, 2 of them given. */
    #[DataProvider('bounds')]
    public function test_mine_at_least_6_less_than_theirs(int $mine, int $given, int $theirs, bool $held): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        $game = self::dons($game, 0, $mine, $given);
        $game = $theirs < 0 ? self::dons($game, 1, -$theirs - 2, 2) : self::dons($game, 1, $theirs, 0);
        $condition = self::condition(self::NAMI, 't0', 0);
        $leaf = $condition->nodes('operands')[1];

        $readers = FieldGames::readers();
        self::assertNull($readers->conditions->gap($condition));
        self::assertSame($held, $readers->conditions->holds($game->state, 0, $leaf));
        self::assertSame($held, $readers->conditions->holds($game->state, 0, $condition), 'Robin: {Straw Hat Crew}');
    }

    /** @return iterable<string, array{0: string, 1: string, 2: int, 3: int, 4: int, 5: bool}> */
    public static function readers(): iterable
    {
        yield 'OP16-058: 8 and 2 given are 10' => ['OP16-058', 't0', 0, 8, 2, true];
        yield 'OP16-058: 9 alone are not 10' => ['OP16-058', 't0', 0, 9, 0, false];
        yield 'OP16-058: 7 and 2 given are not 10' => ['OP16-058', 't0', 0, 7, 2, false];
        yield 'OP15-078: 6 and 2 given are 8, not 6 or less' => ['OP15-078', 't1', 1, 6, 2, false];
        yield 'OP15-078: 4 and 2 given are 6 or less' => ['OP15-078', 't1', 1, 4, 2, true];
        yield 'OP15-078: 7 alone are not 6 or less' => ['OP15-078', 't1', 1, 7, 0, false];
    }

    /** Every reader of a count of the DON!! of a field: the given ones counted (ADR 0230). */
    #[DataProvider('readers')]
    public function test_the_given_dons_are_on_the_field(
        string $number,
        string $effect,
        int $instruction,
        int $active,
        int $given,
        bool $held,
    ): void {
        $game = self::dons(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0, $active, $given);
        $condition = self::condition($number, $effect, $instruction);
        $readers = FieldGames::readers();

        self::assertNull($readers->conditions->gap($condition));
        self::assertSame($held, $readers->conditions->holds($game->state, 0, $condition));
    }

    /**
     * EB05-033 played under Robin's Leader with 4 DON!! against 10, the whole effect: 3 cards drawn, 2 trashed — chosen
     * by its player —, then up to 4 DON!! added rested (4.10.2: another clause).
     */
    public function test_the_whole_effect_when_the_condition_holds(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        $game = self::dons(self::dons($game, 0, 4, 0), 1, 10, 0);
        [$game, $nami] = ResolveGames::inHand($game, 0, self::NAMI);
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->count();
        $trash = $game->state->seat(0)->zone(ZoneKind::Trash)->count();

        $state = self::resolved(ResolveGames::play($game, $nami))->state;

        self::assertSame($hand - 1 + 3 - 2, $state->seat(0)->zone(ZoneKind::Hand)->count(), 'played, +3, −2');
        self::assertSame($trash + 2, $state->seat(0)->zone(ZoneKind::Trash)->count());
        self::assertCount(5, $state->seat(0)->donsIn(DonState::Rested), '1 rested to pay, 4 added rested');
    }

    /** The first answer of each request until the Main phase comes back, `choose_nothing` last. */
    private static function resolved(LiveGame $game): LiveGame
    {
        for ($steps = 0; $steps < 20 && 'main' !== ResolveGames::offerKind($game)?->value; ++$steps) {
            $ids = ResolveGames::ids($game);
            $chosen = array_values(array_filter($ids, static fn (string $id): bool => !str_contains($id, 'nothing')
                && !str_starts_with($id, 'decline')));
            $game = ResolveGames::answer($game, $chosen[count($chosen) - 1] ?? $ids[0]);
        }
        self::assertSame(SetupGames::bytes($game->state), SetupGames::bytes(SetupGames::referee()->replay($game->log)));

        return $game;
    }

    private static function condition(string $number, string $effect, int $instruction): Node
    {
        foreach ((new ArtefactFiles())->effects($number) as $compiled) {
            if ($effect === $compiled->id()) {
                return $compiled->instructions()[$instruction]->node('condition') ?? self::fail('no condition');
            }
        }
        self::fail(sprintf('%s has no effect %s', $number, $effect));
    }

    /** `$seat` has `$active` DON!! active in its cost area and `$given` given to its Leader; the rest in its deck. */
    private static function dons(LiveGame $game, int $seat, int $active, int $given): LiveGame
    {
        $leader = $game->state->seat($seat)->zone(ZoneKind::Leader)->cards[0]->id;

        return PlayGames::arranged($game, $seat, static function (array $data) use ($active, $given, $leader): array {
            foreach (array_keys($data['don']) as $index) {
                $id = $data['don'][$index]['id'];
                $data['don'][$index] = match (true) {
                    $index < $active => ['id' => $id, 'state' => 'active'],
                    $index < $active + $given => ['id' => $id, 'state' => 'given', 'holder' => $leader],
                    default => ['id' => $id, 'state' => 'deck'],
                };
            }

            return $data;
        });
    }
}
