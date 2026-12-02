<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Declared;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Declared\Declaration;
use App\Plugin\OnePieceCardGame\Game\Declared\DeclaredDraws;
use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Policy\CpuAnswers;
use App\Plugin\OnePieceCardGame\Game\Policy\DeclaredAnswers;
use App\Plugin\OnePieceCardGame\Game\Policy\RandomLegalKind;
use App\Plugin\OnePieceCardGame\Game\Policy\SeatPolicy;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\StatePolicy;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/5.4, livrable 6 — the proof, at the engine: a declared game played twice gives the same states to the
 * byte; a policy draw moved by hand changes nothing of it (it draws nothing); three real positions the e2e found by
 * seeds are reached by a written declaration — the draw of six turns passed, the K.O. of a Character that opens
 * EB05-010, a `[Trigger]` « Play this card ».
 *
 * A game here is the referee of `DraftRules` on the declared draws, each seat answering its declared answers on the
 * offer a CPU sees (`CpuAnswers::declared()`), until the seat asked has none left: the position reached.
 */
final class DeclaredGamesTest extends TestCase
{
    private const string ACE = 'demonstration-ace-rouge';
    private const string LUFFY = 'demonstration-luffy-vert-bleu';
    private const string BLACK = 'black_teach_sabotee_yp_11_08_2026';
    private const string ROBIN = 'robin_dalen_11_12_2026';

    public function test_the_draw_of_six_turns_passed_is_declared_and_plays_twice_to_the_byte(): void
    {
        $declaration = Declaration::setup([], [], 0)
            ->answering(0, ['play_first', 'keep_hand', 'end_main_phase', 'end_main_phase', 'end_main_phase'])
            ->answering(1, ['keep_hand', 'end_main_phase', 'end_main_phase', 'end_main_phase']);

        [$game, $states] = self::play(self::ACE, self::LUFFY, $declaration);

        self::assertSame(['draw', ['idle_turns', 'idle_turns']], [
            $game->state->outcome?->toArray()['result'],
            $game->state->outcome?->toArray()['causes'],
        ]);
        self::assertNull($game->state->seed);
        self::assertSame($states, self::play(self::ACE, self::LUFFY, $declaration)[1]);
    }

    public function test_the_ko_of_a_wisdom_character_opens_eb05_010_by_a_written_declaration(): void
    {
        $declaration = Declaration::setup([], ['EB05-050'], 0)
            ->answering(0, ['play_first', 'keep_hand', 'end_main_phase', 'end_main_phase', 'no_counter',
                'declare_attack:s0-c00', 'attack_target:s1-c04'])
            ->answering(1, ['keep_hand', 'play_card:s1-c04', 'pay_cost', 'choose_nothing',
                'place_in_order:s1-c11,s1-c12,s1-c13,s1-c14', 'end_main_phase',
                'declare_attack:s1-c04', 'attack_target:s0-c00', 'end_main_phase', 'no_counter']);

        [$game] = self::play(self::BLACK, self::ROBIN, $declaration);

        $state = $game->state;
        self::assertSame([5, 1, RequestKind::Target], [$state->turn, $state->pending?->seat, $state->pending?->kind]);
        self::assertSame(['seat' => 1, 'card' => 's1-c00', 'number' => 'EB05-010'], array_intersect_key(
            $state->resolution->toArray()['current']['effect'] ?? [],
            ['seat' => 0, 'card' => 0, 'number' => 0],
        ));
        self::assertSame([], $state->seat(1)->zone(ZoneKind::Character)->cards, 'EB05-050 K.O.\'d');
    }

    public function test_a_trigger_play_this_card_from_a_declared_life(): void
    {
        $robin = ['OP09-106', 'OP09-106', 'OP09-106', 'EB05-050', 'EB05-057', // the hand (5.2.1.6)
            'EB05-056', 'EB05-056', 'OP17-114', 'OP17-114']; // the Life (5.2.1.7): four `[Trigger]` « Play this card »
        $declaration = Declaration::setup([], $robin, 0)
            ->answering(0, ['play_first', 'keep_hand', 'end_main_phase', 'declare_attack:s0-c00',
                'attack_target:s1-c00'])
            ->answering(1, ['keep_hand', 'end_main_phase', 'no_counter']);

        [$asked] = self::play(self::BLACK, self::ROBIN, $declaration);
        $pending = $asked->state->pending;
        self::assertSame([3, 1, RequestKind::Trigger], [$asked->state->turn, $pending?->seat, $pending?->kind]);

        [$played] = self::play(self::BLACK, self::ROBIN, $declaration->answering(1, ['reveal_trigger:s1-c33']));
        self::assertSame(['s1-c33:OP17-114'], array_map(
            static fn (CardInstance $card): string => $card->id . ':' . $card->cardNumber,
            $played->state->seat(1)->zone(ZoneKind::Character)->cards,
        ));
        self::assertSame(['window' => 'trigger', 'status' => 'executed'], array_intersect_key(
            $played->state->resolution->toArray()['outcomes'][0] ?? [],
            ['window' => 0, 'status' => 0],
        ));
    }

    /**
     * One-piece E5/5.6, livrable 4 — the replay of a declared game: its log replayed by a referee drawing on the
     * declaration READ BACK from its serialised form (`Declaration::fromArray()`, what `one_piece_declaration` stores)
     * gives the state the game stopped on, byte for byte, the counter of the policies aside (a replay asks no policy).
     */
    public function test_a_declared_game_replays_on_its_declaration_read_back(): void
    {
        $declaration = Declaration::setup([], ['EB05-050'], 0)
            ->answering(0, ['play_first', 'keep_hand', 'end_main_phase', 'end_main_phase', 'no_counter',
                'declare_attack:s0-c00', 'attack_target:s1-c04'])
            ->answering(1, ['keep_hand', 'play_card:s1-c04', 'pay_cost', 'choose_nothing',
                'place_in_order:s1-c11,s1-c12,s1-c13,s1-c14', 'end_main_phase',
                'declare_attack:s1-c04', 'attack_target:s0-c00', 'end_main_phase', 'no_counter']);
        [$game] = self::play(self::BLACK, self::ROBIN, $declaration);

        $read = Declaration::fromArray(json_decode(json_encode($declaration->toArray(), JSON_THROW_ON_ERROR), true));
        $referee = DraftRules::referee(SetupGames::corpus(), new ArtefactFiles(), new DeclaredDraws($read->draws));

        self::assertEquals($declaration, $read);
        self::assertGreaterThan(10, count($game->log->facts));
        self::assertSame(
            json_encode(StatePolicy::engine($game->state), JSON_THROW_ON_ERROR),
            json_encode(StatePolicy::engine($referee->replay($game->log)), JSON_THROW_ON_ERROR),
        );
    }

    /**
     * A policy draw moved by hand — one more pick before each answer, on a seeded chance — leaves a declared game
     * where it was, byte for byte; the same move shifts a seeded game (the control: the move shows where chance plays).
     */
    public function test_a_policy_draw_moved_by_hand_leaves_a_declared_game_unchanged(): void
    {
        $declaration = Declaration::setup([], ['EB05-050'], 0)
            ->answering(0, ['play_first', 'keep_hand', 'end_main_phase', 'end_main_phase'])
            ->answering(1, ['keep_hand', 'play_card:s1-c04', 'pay_cost', 'choose_nothing',
                'place_in_order:s1-c11,s1-c12,s1-c13,s1-c14', 'end_main_phase']);
        $moved = static fn (SeatPolicy $policy): SeatPolicy => new MovedDraw($policy);

        self::assertSame(
            self::play(self::BLACK, self::ROBIN, $declaration)[1],
            self::play(self::BLACK, self::ROBIN, $declaration, $moved)[1],
        );
        self::assertNotSame(self::seeded(7, null), self::seeded(7, $moved), 'a seeded game sees the move');
    }

    /**
     * @param (\Closure(SeatPolicy): SeatPolicy)|null $wrap
     *
     * @return array{0: LiveGame, 1: list<string>} the position reached, and every state after the start and each fact
     */
    private static function play(string $list0, string $list1, Declaration $declaration, ?\Closure $wrap = null): array
    {
        $draws = new DeclaredDraws($declaration->draws);
        $referee = DraftRules::referee(SetupGames::corpus(), new ArtefactFiles(), $draws);
        $origin = DraftRules::origin(SetupGames::corpus(), null, SetupGames::text($list0), SetupGames::text($list1));
        $policies = [];
        foreach ([0, 1] as $seat) {
            $declared = new DeclaredAnswers($seat, $declaration->answers[$seat]);
            $policies[$seat] = null === $wrap ? $declared : $wrap($declared);
        }
        $game = $referee->start($origin);
        $states = [SetupGames::bytes($game->state)];
        while (null === $game->state->outcome) {
            $offer = $referee->offer($game) ?? throw new \LogicException('A game at rest asks a seat.');
            $seat = $offer->request->seat;
            $chance = StatePolicy::chance($game->state, $seat);
            if ($chance->picks >= count($declaration->answers[$seat])) {
                break; // the position: the seat asked has no answer left
            }
            $answer = $policies[$seat]->choose(CpuAnswers::declared($offer) ?? $offer, $chance);
            $game = new LiveGame(StatePolicy::picked($game->state, $answer->chance), $game->buffer, $game->log);
            $ruling = $referee->answer($game, $seat, $answer->actionId);
            self::assertNotNull($ruling->verdict->action, (string) $ruling->verdict->reason);
            $game = $ruling->game;
            $states[] = SetupGames::bytes($game->state);
        }

        return [$game, $states];
    }

    /**
     * Forty answers of `random_legal:kind` on a seeded game — the control of the moved draw.
     *
     * @param (\Closure(SeatPolicy): SeatPolicy)|null $wrap
     *
     * @return list<string>
     */
    private static function seeded(int $seed, ?\Closure $wrap): array
    {
        $referee = SetupGames::referee();
        $policy = null === $wrap ? new RandomLegalKind() : $wrap(new RandomLegalKind());
        $game = $referee->start(SetupGames::origin($seed, self::ACE, self::LUFFY));
        $states = [];
        for ($answered = 0; $answered < 40 && null === $game->state->outcome; ++$answered) {
            $offer = $referee->offer($game) ?? throw new \LogicException('A game at rest asks a seat.');
            $seat = $offer->request->seat;
            $answer = $policy->choose(CpuAnswers::of($offer) ?? $offer, StatePolicy::chance($game->state, $seat));
            $game = new LiveGame(StatePolicy::picked($game->state, $answer->chance), $game->buffer, $game->log);
            $game = $referee->answer($game, $seat, $answer->actionId)->game;
            $states[] = SetupGames::bytes($game->state);
        }

        return $states;
    }
}
