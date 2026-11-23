<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Battle\BattleGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.23, points 2 to 7 — the forms this lot reads beside the events of point 1, on REAL cards and their REAL
 * artefacts.
 */
final class SixthLotTest extends TestCase
{
    private const string GAINS_MORE = 'OP11-059'; // [Counter] … +2000 … if 4 or less cards in hand, … additional +2000
    private const string SABO = 'OP04-083';  // [On Play] None of your Characters can be K.O.'d by effects until …
    private const string WEAK = 'EB01-017';  // [Blocker], 2000 power

    /** OP11-059 — « that card gains an additional +2000 power »: one more modification of the card chosen. */
    public function test_an_additional_power_is_one_more_modification(): void
    {
        [$game, $attacker, $defender, $hand] = self::counterBoard([self::GAINS_MORE]);
        $leader = sprintf('s%d-c00', $defender);
        $printed = (int) self::power($game->state, $defender, $leader);
        $game = BattleGames::donGivenTo($game, $attacker, sprintf('s%d-c00', $attacker), 3);
        $strength = (int) self::power($game->state, $attacker, sprintf('s%d-c00', $attacker));
        self::assertGreaterThanOrEqual($printed + 2000, $strength, 'the first +2000 alone would not stop it');
        self::assertLessThan($printed + 4000, $strength);
        $life = BattleGames::lifeOf($game->state, $defender);
        $asked = BattleGames::leaderActionDeclined(PlayGames::answer(
            PlayGames::answer($game, sprintf('declare_attack:s%d-c00', $attacker)),
            'attack_target:' . $leader,
        ));
        self::assertSame(RequestKind::Counter, $asked->state->pending?->kind);

        $done = PlayGames::answer($asked, 'counter_event:' . $hand[0]);
        while (in_array(PlayGames::kind($done), [RequestKind::Pay, RequestKind::Target], true)) {
            $ids = PlayGames::ids($done);
            $aimed = array_values(array_filter($ids, static fn (string $id): bool => str_contains($id, $leader)
                || str_starts_with($id, 'pay_cost')));
            $done = PlayGames::answer($done, $aimed[0] ?? $ids[0]);
        }

        self::assertSame($life, BattleGames::lifeOf($done->state, $defender), '+2000, then +2000 more: no damage');
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * OP04-083 — « None of your Characters can be K.O.'d by effects until the start of your next turn »: the Characters
     * on the field when it resolves (FAQ `qa_op04`), against an effect's K.O. only; a battle K.O.s them, and a
     * Character placed afterwards is K.O.'d by an effect.
     */
    public function test_a_resolved_prohibition_of_ko_by_effects(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $weak] = FieldGames::place($game, 0, self::WEAK);
        [$game, $card] = ResolveGames::inHand($game, 0, self::SABO);
        $done = PlayGames::effectAnswers(ResolveGames::play($game, $card));
        [$later, $after] = FieldGames::place($done, 0, self::WEAK);
        $knockOut = FieldGames::readers()->knockOut;
        $field = static fn (GameState $state): array => $state->seat(0)->zone(ZoneKind::Character)->ids();

        self::assertContains($weak, $field($knockOut->of($done->state, 0, $weak, 1)), 'by an effect: stays');
        self::assertContains($card, $field($knockOut->of($done->state, 0, $card, 1)), 'itself, on the field then');
        self::assertNotContains($weak, $field($knockOut->of($done->state, 0, $weak, null)), 'in battle: K.O.\'d');
        self::assertNotContains($after, $field($knockOut->of($later->state, 0, $after, 1)), 'placed afterwards');
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** The cards of the corpus read in full, without a game. */
    public function test_cards_printing_the_forms_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        $numbers = [self::GAINS_MORE, 'EB03-020', 'OP04-095', 'OP07-035', self::SABO, 'EB05-059',
            'OP06-030', 'OP08-038', 'OP10-070'];
        foreach ($numbers as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    /**
     * Kaido against Robin at turn 3, the attacked seat's hand made of `$numbers`.
     *
     * @param list<string> $numbers
     *
     * @return array{0: LiveGame, 1: int, 2: int, 3: list<string>}
     */
    private static function counterBoard(array $numbers): array
    {
        $game = BattleGames::atTurn(3, ResolveGames::KAIDO, ResolveGames::ROBIN, 3);
        $attacker = BattleGames::active($game);
        $defender = 1 - $attacker;
        $game = PlayGames::arranged($game, $defender, static function (array $data) use ($numbers): array {
            $hand = $data['zones']['hand'];
            $kept = array_slice($hand, 0, count($numbers));
            foreach ($numbers as $position => $number) {
                $kept[$position]['card'] = $number;
            }
            $data['zones']['deck'] = [...$data['zones']['deck'], ...array_slice($hand, count($numbers))];
            $data['zones']['hand'] = $kept;

            return $data;
        });

        return [$game, $attacker, $defender, $game->state->seat($defender)->zone(ZoneKind::Hand)->ids()];
    }

    private static function power(GameState $state, int $seat, string $id): ?int
    {
        return (new CurrentPower(SetupGames::corpus()))->of($state, $seat, $state->seat($seat)->cardsById()[$id]);
    }
}
