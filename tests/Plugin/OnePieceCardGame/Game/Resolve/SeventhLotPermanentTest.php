<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Resolve\Prohibitions;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.24, point 1 — the permanents this lot reads: a cost raised under a count filtered on a base, a base fixed
 * on a group of the field or on this card, and « cannot attack » on a group of both sides — on REAL cards and their
 * REAL artefacts.
 */
final class SeventhLotPermanentTest extends TestCase
{
    private const string GAINS_COST = 'ST25-001'; // If you have 2 or more Characters with a base cost of 5 …, +1 cost
    private const string BIG = 'OP17-093';        // a Character of cost 8
    private const string SHURA_BASE = 'OP15-070'; // [Opponent's Turn] All of your [Shura] cards' base power … 6000
    private const string SHURA = 'OP05-106';      // [Shura]
    private const string BUGGY_RULE = 'P-084';    // If your Leader is [Buggy], all Characters with a cost of 3 or 4 …
    private const string BUGGY = 'OP09-042';      // a [Buggy] Leader
    private const string WEAK = 'EB01-017';       // cost 2

    /** « +1 cost » while two Characters print a base cost of 5 or more: a base is no cost the permanent modifies. */
    public function test_a_cost_raised_under_a_count_on_a_base(): void
    {
        $readers = FieldGames::readers();
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $card] = FieldGames::place($game, 0, self::GAINS_COST);
        $printed = $readers->cost->of($game->state, $game->state->seat(0)->cardsById()[$card]);
        [$game] = FieldGames::place($game, 0, self::BIG);
        self::assertSame($printed, $readers->cost->of($game->state, $game->state->seat(0)->cardsById()[$card]));
        [$game] = FieldGames::place($game, 0, self::BIG);

        self::assertSame($printed + 1, $readers->cost->of($game->state, $game->state->seat(0)->cardsById()[$card]));
    }

    /**
     * « [Opponent's Turn] All of your [Shura] cards' base power and this Character's base power become 6000 »: during
     * the opponent's turn, a [Shura] of its player and the card itself have a base of 6000; the opponent's [Shura]
     * keeps its own, and nothing is fixed during its player's turn.
     */
    public function test_a_base_fixed_on_a_group_and_on_this_card(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $carrier] = FieldGames::place($game, 1, self::SHURA_BASE);
        [$game, $shura] = FieldGames::place($game, 1, self::SHURA);
        [$game, $theirs] = FieldGames::place($game, 0, self::SHURA);
        $printed = (int) self::power($game->state, 0, $theirs);

        self::assertSame(6000, self::power($game->state, 1, $shura), 'its player\'s [Shura], on the opponent\'s turn');
        self::assertSame(6000, self::power($game->state, 1, $carrier), 'this Character');
        self::assertSame($printed, self::power($game->state, 0, $theirs), 'the opponent\'s [Shura]');
        self::assertNotSame(6000, $printed);
    }

    /** « If your Leader is [Buggy], all Characters with a cost of 3 or 4 cannot attack »: both sides', by cost. */
    public function test_cannot_attack_on_a_group_of_both_sides(): void
    {
        $keywords = FieldGames::readers()->keywords;
        $game = self::leader(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0, self::BUGGY);
        [$game] = FieldGames::place($game, 0, self::BUGGY_RULE);
        [$game, $three] = FieldGames::place($game, 1, self::SHURA);
        [$game, $two] = FieldGames::place($game, 0, self::WEAK);
        $cost = FieldGames::readers()->cost->of($game->state, $game->state->seat(1)->cardsById()[$three]);
        $state = $game->state;

        self::assertSame(in_array($cost, [3, 4], true), $keywords->forbids(
            $state,
            $state->seat(1)->cardsById()[$three],
            Prohibitions::VERB,
        ), 'the opponent\'s Character of cost ' . $cost);
        self::assertFalse($keywords->forbids($state, $state->seat(0)->cardsById()[$two], Prohibitions::VERB));
    }

    /** The cards of the corpus read in full, without a game. */
    public function test_cards_printing_the_forms_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        foreach ([self::GAINS_COST, 'ST25-002', 'ST25-005', 'OP12-042', self::SHURA_BASE, 'OP15-071', 'EB04-003',
            self::BUGGY_RULE] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    /** `$seat`'s Leader becomes `$number`. */
    private static function leader(LiveGame $game, int $seat, string $number): LiveGame
    {
        return PlayGames::arranged($game, $seat, static function (array $data) use ($number): array {
            $data['zones']['leader'][0]['card'] = $number;

            return $data;
        });
    }

    private static function power(GameState $state, int $seat, string $id): ?int
    {
        return FieldGames::readers()->power->of($state, $seat, $state->seat($seat)->cardsById()[$id]);
    }
}
