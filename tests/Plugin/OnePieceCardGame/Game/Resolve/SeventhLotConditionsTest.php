<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.24, the conditions read in common (points 1 and 4) — the rested cards of a field, a count computed against
 * the opponent's, the player's own side named on the count, a filter on the card of the effect and a list of filters on
 * the Leader — on REAL cards and their REAL artefacts.
 */
final class SeventhLotConditionsTest extends TestCase
{
    private const string RESTED_SIX = 'ST24-001';  // [On Play] If you have 6 or more rested cards, draw 1 card …
    private const string LESS_LIFE = 'OP07-098';   // If you have less Life cards than your opponent, … cannot be K.O.'d
    private const string LIFE_EQUAL = 'OP10-114';  // If the number of your Life cards is equal to or less than …
    private const string ACTIVE_GUARD = 'OP12-024'; // If this Character is active, … cannot be K.O.'d by your opp…
    private const string WEAK = 'EB01-017';         // [Blocker], 2000 power, cost 2

    /**
     * FAQ `qa_op06` — « rested cards » are those of the player's FIELD, its rested DON!! of the cost area included:
     * five rested DON!! are five; one rested Character more makes six. The opponent's are not counted.
     */
    public function test_the_rested_cards_of_a_field_count_its_don(): void
    {
        $condition = self::condition(self::RESTED_SIX, 't1');
        $conditions = FieldGames::readers()->conditions;
        self::assertNull($conditions->gap($condition));
        $game = self::rested(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);

        self::assertFalse($conditions->holds($game->state, 0, $condition), 'five rested DON!!');
        [$game] = FieldGames::place($game, 1, self::WEAK, 'rested');
        self::assertFalse($conditions->holds($game->state, 0, $condition), 'the opponent\'s rested Character');
        [$game] = FieldGames::place($game, 0, self::WEAK, 'rested');
        self::assertTrue($conditions->holds($game->state, 0, $condition), 'five DON!! and a Character');
    }

    /** « less Life cards than your opponent » — a count computed from the opponent's Life, one less, compared. */
    public function test_a_count_computed_against_the_opponent(): void
    {
        $condition = self::condition(self::LESS_LIFE, 't0');
        $conditions = FieldGames::readers()->conditions;
        self::assertNull($conditions->gap($condition));
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        $equal = ResolveGames::keep(ResolveGames::keep($game, 0, 'life', 3), 1, 'life', 3);
        $less = ResolveGames::keep($equal, 0, 'life', 2);

        self::assertFalse($conditions->holds($equal->state, 0, $condition), 'as many: not less');
        self::assertTrue($conditions->holds($less->state, 0, $condition), 'two against three');
        self::assertFalse($conditions->holds($less->state, 1, $condition), 'from the other seat');
    }

    /** « the number of YOUR Life cards is equal to or less than … »: the count names the player's own side. */
    public function test_the_count_names_the_players_own_side(): void
    {
        $condition = self::condition(self::LIFE_EQUAL, 't0');
        $conditions = FieldGames::readers()->conditions;
        self::assertNull($conditions->gap($condition));
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        $equal = ResolveGames::keep(ResolveGames::keep($game, 0, 'life', 3), 1, 'life', 3);

        self::assertTrue($conditions->holds($equal->state, 0, $condition), 'equal');
        self::assertFalse($conditions->holds(ResolveGames::keep($equal, 1, 'life', 2)->state, 0, $condition));
    }

    /**
     * « If this Character is active, this Character cannot be K.O.'d by your opponent's effects » — the filter judged
     * on the card of the effect: active, it stays; rested, an effect K.O.s it.
     */
    public function test_a_filter_on_the_card_of_the_effect(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$active, $guard] = FieldGames::place($game, 1, self::ACTIVE_GUARD);
        [$rested, $other] = FieldGames::place($game, 1, self::ACTIVE_GUARD, 'rested');
        $knockOut = FieldGames::readers()->knockOut;
        $field = static fn (GameState $state): array => $state->seat(1)->zone(ZoneKind::Character)->ids();

        self::assertContains($guard, $field($knockOut->of($active->state, 1, $guard, 0)), 'active: it stays');
        self::assertNotContains($other, $field($knockOut->of($rested->state, 1, $other, 0)), 'rested: K.O.\'d');
        self::assertNotContains($guard, $field($knockOut->of($active->state, 1, $guard, null)), 'in battle');
    }

    /** The cards of the corpus read in full, without a game. */
    public function test_cards_printing_the_forms_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        $numbers = [self::RESTED_SIX, 'OP06-038', 'OP08-028', 'OP08-033', 'OP12-118', self::LESS_LIFE, 'OP08-114',
            'EB04-059', 'OP03-119', 'OP15-104', 'ST07-003', self::LIFE_EQUAL, 'OP13-102', self::ACTIVE_GUARD,
            'OP04-119', 'OP08-029', 'OP18-025', 'OP13-016', 'OP13-051'];
        foreach ($numbers as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    /** Every DON!! of `$seat` in its cost area, rested. */
    private static function rested(LiveGame $game, int $seat): LiveGame
    {
        return PlayGames::arranged($game, $seat, static function (array $data): array {
            foreach ($data['don'] as $index => $don) {
                $data['don'][$index] = ['id' => $don['id'], 'state' => 'active' === $don['state'] ? 'rested'
                    : $don['state']];
            }

            return $data;
        });
    }

    private static function condition(string $number, string $effect): Node
    {
        foreach ((new ArtefactFiles())->effects($number) as $compiled) {
            if ($effect === $compiled->id()) {
                return $compiled->node->node('condition')
                    ?? $compiled->instructions()[0]->node('condition')
                    ?? self::fail('no condition on ' . $number);
            }
        }
        self::fail('no effect ' . $effect . ' on ' . $number);
    }
}
