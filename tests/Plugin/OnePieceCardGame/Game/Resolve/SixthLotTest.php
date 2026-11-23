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
    private const string WEAK = 'EB01-017';  // [Blocker], 2000 power, cost 2
    private const string SHIRAHOSHI = 'OP12-102'; // If your Character … would be removed … turn 1 … Life … face-up instead
    private const string LEO = 'OP15-052';   // If your Character … would be removed … place 1 of your Characters …
    private const string KILLER = 'EB01-049'; // [On Play] K.O. up to 1 of your opponent's Characters with a cost of 2 …
    private const string RAKUYO = 'OP17-016'; // [On Play] K.O. up to 2 of your opponent's Characters with 2000 base …
    private const string IVANKOV = 'OP05-004'; // [Activate: Main] … If this Character has 7000 power or more, play …
    private const string LIM = 'OP03-015';   // [Opponent's Turn] When this Character is K.O.'d, give up to 1 … −2000 …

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

    /** OP12-102 — the top Life card turned face up instead: the Character stays; a face-up top card, and no offer. */
    public function test_a_life_card_turned_face_up_instead(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game] = FieldGames::place($game, 1, self::SHIRAHOSHI);
        [$game, $weak] = FieldGames::place($game, 1, self::WEAK);
        [$game, $card] = ResolveGames::inHand($game, 0, self::KILLER);

        $threatened = self::aimed(ResolveGames::play($game, $card), $weak);
        self::assertSame([RequestKind::Choice, 1], [ResolveGames::offerKind($threatened),
            $threatened->state->pending?->seat]);
        $done = PlayGames::effectAnswers(ResolveGames::answer($threatened, self::replacing($threatened, '')));

        self::assertContains($weak, $done->state->seat(1)->zone(ZoneKind::Character)->ids());
        self::assertTrue($done->state->seat(1)->zone(ZoneKind::Life)->cards[0]->faceUp);
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** OP15-052 — another of the player's Characters placed at the bottom of its deck instead: the threatened stays. */
    public function test_one_of_your_characters_placed_at_the_bottom_instead(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $leo] = FieldGames::place($game, 1, self::LEO);
        [$game, $other] = FieldGames::place($game, 1, 'OP09-107');
        [$game, $card] = ResolveGames::inHand($game, 0, self::RAKUYO);

        $threatened = self::aimed(ResolveGames::play($game, $card), $leo);
        $done = PlayGames::effectAnswers(ResolveGames::answer($threatened, self::replacing($threatened, $other)));

        $side = $done->state->seat(1);
        self::assertContains($leo, $side->zone(ZoneKind::Character)->ids());
        self::assertNotContains($other, $side->zone(ZoneKind::Character)->ids());
        self::assertSame($other, $side->zone(ZoneKind::Deck)->cards[count($side->zone(ZoneKind::Deck)->cards) - 1]->id);
    }

    /**
     * OP03-015 — « When this Character is K.O.'d », during the opponent's turn: activated at the K.O., resolved from
     * the trash (`KnockOut#quand-cette-carte`): its player gives the opponent's Leader −2000.
     */
    public function test_when_this_character_is_knocked_out_resolves_from_the_trash(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $lim] = FieldGames::place($game, 1, self::LIM);
        [$game, $card] = ResolveGames::inHand($game, 0, self::RAKUYO);
        $leader = 's0-c00';
        $printed = (int) self::power($game->state, 0, $leader);

        $asked = self::aimed(ResolveGames::play($game, $card), $lim);
        self::assertContains($lim, $asked->state->seat(1)->zone(ZoneKind::Trash)->ids());
        self::assertSame([RequestKind::Target, 1], [ResolveGames::offerKind($asked), $asked->state->pending?->seat]);
        $done = ResolveGames::answer($asked, 'choose_target:' . $leader);

        self::assertSame($printed - 2000, self::power($done->state, 0, $leader));
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** OP05-004 — « If this Character has 7000 power or more »: its current power, 5000 printed, 7000 with 2 DON!!. */
    public function test_a_condition_on_the_power_of_this_character(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $ivankov] = FieldGames::place($game, 0, self::IVANKOV);
        $effect = (new ArtefactFiles())->effects(self::IVANKOV)[0];
        $condition = $effect->instructions()[0]->node('condition') ?? self::fail('no condition');
        $conditions = FieldGames::readers()->conditions;

        self::assertNull($conditions->gap($condition));
        self::assertFalse($conditions->holds($game->state, 0, $condition, $ivankov));
        [$game] = FieldGames::give($game, 0, $ivankov);
        [$game] = FieldGames::give($game, 0, $ivankov);
        self::assertTrue($conditions->holds($game->state, 0, $condition, $ivankov));
    }

    /** The cards of the corpus read in full, without a game. */
    public function test_cards_printing_the_forms_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        $numbers = [self::GAINS_MORE, 'EB03-020', 'OP04-095', 'OP07-035', self::SABO, 'EB05-059',
            'OP06-030', 'OP08-038', 'OP10-070', self::SHIRAHOSHI, self::LEO, 'OP13-109', 'OP07-029', 'OP07-042',
            'ST29-008', self::LIM, 'OP02-085', 'OP09-052', 'ST15-003', 'OP11-035', self::IVANKOV,
            'OP14-002', 'OP17-034'];
        foreach ($numbers as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    /** The target request of the K.O. answered by the one choice that names only `$id`. */
    private static function aimed(LiveGame $asked, string $id): LiveGame
    {
        $chosen = array_values(array_filter(
            ResolveGames::ids($asked),
            static fn (string $option): bool => str_ends_with($option, ':' . $id),
        ));

        return ResolveGames::answer($asked, $chosen[0] ?? self::fail('no choice of ' . $id));
    }

    /** The first `apply_replacement` answer, naming `$id` when it is not empty. */
    private static function replacing(LiveGame $game, string $id): string
    {
        foreach (ResolveGames::ids($game) as $option) {
            if (str_starts_with($option, 'apply_replacement') && ('' === $id || str_contains($option, $id))) {
                return $option;
            }
        }
        self::fail('no replacement among ' . implode(', ', ResolveGames::ids($game)));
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
