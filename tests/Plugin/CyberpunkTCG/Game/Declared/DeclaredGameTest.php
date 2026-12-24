<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Declared;

use App\Plugin\CyberpunkTCG\Game\Declared\Declaration;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredGame;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredStop;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\Setup\SetupStep;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateInvariants;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Tests\Plugin\CyberpunkTCG\Game\Card\Corpus;
use App\Tests\Plugin\CyberpunkTCG\Game\Engine\Setups;
use PHPUnit\Framework\TestCase;

/**
 * A game written to reach a position — cyberpunk E8/2.4: its draws and its seats' answers declared, played through
 * the same loop as a seeded game, which it cannot be told apart from.
 */
final class DeclaredGameTest extends TestCase
{
    public function test_a_declared_setup_reaches_the_expected_state_hands_and_legends_included_to_the_byte(): void
    {
        $origin = self::origin();
        $played = DeclaredGame::of($origin, self::declaration())->start();
        $state = $played->state;

        self::assertSame(DeclaredStop::Reached, $played->stop);
        self::assertSame([
            ['roll_for_chooser', null, ['rolls' => [11, 11], 'chooser' => null], [0, 1]],
            ['roll_for_chooser', 1, ['rolls' => [4, 15], 'chooser' => 1], [2, 3]],
            ['shuffle_and_draw', null, [], [4, 5, 6, 7]],
            ['mulligan_redraw', 0, [], [8]],
            ['spend_legends', 0, [], []],
            ['begin_first_turn', 0, [], []],
            ['check_seven_gigs', 0, ['gigs' => 0], []],
            ['start_of_turn_effects', 0, [], []],
            ['ready', 0, [], []],
            ['draw', 0, [], []],
            ['open_main_phase', 0, [], []],
        ], array_map(static fn (StepTaken $step): array => [
            $step->step->value, $step->seat, $step->revealed, $step->draws,
        ], $played->steps));
        self::assertSame([1, 0, 0, Phase::Main, 10], [
            $state->turn, $state->firstPlayer, $state->activeSeat, $state->phase, $state->randomDraws,
        ]);
        self::assertSame(['seat' => 0, 'kind' => 'main_phase'], $state->request?->toArray());
        self::assertSame([['owner' => 0, 'shape' => 'd6', 'value' => 4]], array_map(
            static fn (GigDie $die): array => $die->toArray(),
            $state->seat(0)->dice(ZoneKind::Gig),
        ));
        $hand = ['s0-m09', 's0-m37', 's0-m01', 's0-m02', 's0-m03', 's0-m04', 's0-m05'];
        self::assertSame($hand, self::ids($state, 0, ZoneKind::Hand));
        self::assertSame(['maxtac-av', 'take-control', 'corpo-security'], array_map(
            static fn (CardInstance $card): string => $card->card,
            array_slice($state->seat(0)->cards(ZoneKind::Hand), 0, 3),
        ));
        $other = ['s1-m01', 's1-m02', 's1-m03', 's1-m04', 's1-m05', 's1-m06'];
        self::assertSame($other, self::ids($state, 1, ZoneKind::Hand));
        self::assertSame(['s0-l3:spent', 's0-l2:spent', 's0-l1:ready'], self::legends($state, 0));
        self::assertSame(['s1-l1:ready', 's1-l2:ready', 's1-l3:ready'], self::legends($state, 1));
        self::assertSame([], GameStateInvariants::violations($state));
        self::assertSame([], GameStateInvariants::conservation($origin, $state));

        $again = DeclaredGame::of(self::origin(), self::declaration())->start();
        self::assertSame(Setups::json($state), Setups::json($again->state));
        self::assertSame(json_encode($played->log->toArray()), json_encode($again->log->toArray()));
    }

    /**
     * E8/2.7 — a declared game plays the Main Phase answers it declares: a sale, then the call of the spent Legend of
     * 7.7.4, paid by the card just sold (ADR 0689) and flipped spent (11.14.1.3); its {CALL} skipped (ADR 0692).
     */
    public function test_a_declared_game_sells_then_calls_a_spent_legend_paid_by_the_card_sold(): void
    {
        $answers = ['use_mulligan', 'roll_gig:s0-d6', 'sell_for_turn:s0-m37', 'call_legend:s0-l3'];
        $declaration = self::declaration(['answers' => [$answers, ['go_second', 'keep_hand']]]);

        $played = DeclaredGame::of(self::origin(), $declaration, Corpus::cards())->start();
        $state = $played->state;
        $seat = $state->seat(0);

        self::assertSame(DeclaredStop::Reached, $played->stop, (string) $played->refused?->verdict->reason);
        self::assertSame(['s0-m37', 's0-l3'], [$seat->soldThisTurn, $seat->calledThisTurn]);
        self::assertSame(['s0-m37:1:spent'], array_map(
            static fn (CardInstance $card): string
                => $card->id . ':' . (int) $card->faceUp . ':' . $card->readiness?->value,
            $seat->cards(ZoneKind::Eddies),
        ));
        self::assertSame(['s0-l3:spent', 's0-l2:spent', 's0-l1:ready'], self::legends($state, 0));
        self::assertSame(
            ['padre-man-of-the-cross', true],
            [$seat->cards(ZoneKind::Legends)[0]->card, $seat->cards(ZoneKind::Legends)[0]->faceUp],
        );
        self::assertSame(['seat' => 0, 'kind' => 'main_phase'], $state->request?->toArray());
        self::assertSame([], GameStateInvariants::violations($state));
        self::assertSame([], GameStateInvariants::conservation(self::origin(), $state));
    }

    public function test_a_declaration_whose_answers_stop_early_is_a_position(): void
    {
        $declaration = self::declaration(['answers' => [[], ['go_second']]]);
        $played = DeclaredGame::of(self::origin(), $declaration)->start();

        self::assertSame(DeclaredStop::Waiting, $played->stop);
        self::assertSame(['seat' => 0, 'kind' => 'mulligan'], $played->state->request?->toArray());
        self::assertSame(
            ['s0-m01', 's0-m02', 's0-m25', 's0-m03', 's0-m04', 's0-m05'],
            self::ids($played->state, 0, ZoneKind::Hand),
        );
        self::assertSame(1, $played->log->count());
    }

    public function test_a_declared_answer_outside_the_offer_is_refused_by_the_rule_as_a_human_one(): void
    {
        $declaration = self::declaration(['answers' => [['use_mulligan'], ['keep_hand']]]);
        $played = DeclaredGame::of(self::origin(), $declaration)->start();

        self::assertSame(DeclaredStop::Refused, $played->stop);
        self::assertNotNull($played->refused);
        self::assertSame('7.5.2', $played->refused->verdict->rule);
        $reason = (string) $played->refused->verdict->reason;
        self::assertStringContainsString('"keep_hand" is not a legal action', $reason);
        self::assertSame(['seat' => 1, 'kind' => 'first_or_second'], $played->state->request?->toArray());
        self::assertSame(Setups::json($played->refused->state), Setups::json($played->state));
        self::assertSame(0, $played->log->count());
    }

    public function test_a_game_resumed_in_the_middle_of_its_declaration_continues_on_the_same_draws_and_answers(): void
    {
        $game = DeclaredGame::of(self::origin(), self::declaration());
        $whole = $game->start();

        $early = DeclaredGame::of(self::origin(), self::declaration(['answers' => [[], ['go_second']]]))->start();
        $fromSnapshot = $game->play($early->log, self::reread($early->state));
        self::assertSame(DeclaredStop::Reached, $fromSnapshot->stop);
        self::assertSame(Setups::json($whole->state), Setups::json($fromSnapshot->state));
        self::assertSame(json_encode($whole->log->toArray()), json_encode($fromSnapshot->log->toArray()));

        $firstFact = new FactLog(self::origin(), [$whole->log->facts[0]]);
        $fromFacts = $game->play($firstFact);
        self::assertSame(Setups::json($whole->state), Setups::json($fromFacts->state));
        self::assertSame(['mulligan_redraw', 'spend_legends', 'begin_first_turn', 'check_seven_gigs',
            'start_of_turn_effects', 'ready', 'draw', 'open_main_phase'], array_map(
                static fn (StepTaken $step): string => $step->step->value,
                $fromFacts->steps,
            ));
    }

    public function test_the_engine_cannot_tell_a_declared_game_from_a_seeded_one(): void
    {
        $seeded = Setups::origin('gig_control_ggy.txt', 'ideal_blue_mono_bbb.txt', 2026);
        $played = Setups::play(Referee::for($seeded), $seeded, ['go_first', 'use_mulligan', 'use_mulligan']);
        $declaration = self::copied($played['steps'], $played['log']);

        $origin = Setups::origin('gig_control_ggy.txt', 'ideal_blue_mono_bbb.txt', null);
        $declared = DeclaredGame::of($origin, $declaration)
            ->start();

        self::assertSame(DeclaredStop::Waiting, $declared->stop, 'the roll in of turn 1 is not declared (E8/2.6)');
        $settled = Referee::for($seeded)->settle($played['state']);
        $expected = $settled->state->toArray();
        $expected['seed'] = null;
        self::assertSame($expected, $declared->state->toArray());
        $view = static fn (StepTaken $step): array => [$step->step, $step->seat, $step->revealed, $step->draws];
        $steps = [...$played['steps'], ...$settled->steps];
        self::assertSame(array_map($view, $steps), array_map($view, $declared->steps));
        $facts = static fn (FactLog $log): string => (string) json_encode($log->toArray()['facts']);
        self::assertSame($facts($played['log']), $facts($declared->log));
    }

    public function test_a_declaration_reads_back_from_its_array_to_the_byte(): void
    {
        $declaration = self::declaration();
        $json = (string) json_encode($declaration->toArray());
        $read = Declaration::fromArray((array) json_decode($json, true));

        self::assertSame($json, json_encode($read->toArray()));
        self::assertSame(1, $read->chooser());
        $played = DeclaredGame::of(self::origin(), $read)->start();
        self::assertSame(
            Setups::json(DeclaredGame::of(self::origin(), $declaration)->start()->state),
            Setups::json($played->state),
        );
    }

    private static function origin(): GameState
    {
        return Setups::origin('gig_control_ggy.txt', 'hanako_control_bbg.txt', null);
    }

    /**
     * The declaration of the « Livrée » example: a tie, then seat 1 chooses and goes second; seat 0 takes its
     * mulligan, seat 1 keeps.
     *
     * @param array<string, mixed> $override
     */
    private static function declaration(array $override = []): Declaration
    {
        return Declaration::fromArray($override + [
            'rolls' => [[11, 11], [4, 15]],
            'decks' => [['corpo-security', 'corpo-security', 'sandevistan'], []],
            'legends' => [['padre-man-of-the-cross', 's0-l2'], []],
            'mulligans' => [['maxtac-av', 'take-control'], []],
            'answers' => [['use_mulligan', 'roll_gig:s0-d6'], ['go_second', 'keep_hand']],
            'gigs' => [[4], []],
        ]);
    }

    /**
     * What a seeded game drew and answered, written as a declaration: the throws it showed, each pile in the order the
     * shuffle left it, and each seat's answers.
     *
     * @param list<StepTaken> $steps
     */
    private static function copied(array $steps, FactLog $log): Declaration
    {
        $none = [[], []];
        $data = ['rolls' => [], 'decks' => $none, 'legends' => $none, 'mulligans' => $none, 'answers' => $none];
        foreach ($steps as $step) {
            $state = $step->state;
            match ($step->step) {
                SetupStep::RollForChooser => $data['rolls'][] = $step->revealed['rolls'],
                SetupStep::ShuffleAndDraw => [$data['decks'], $data['legends']] = [
                    [self::pile($state, 0), self::pile($state, 1)],
                    [self::ids($state, 0, ZoneKind::Legends), self::ids($state, 1, ZoneKind::Legends)],
                ],
                SetupStep::MulliganRedraw => $data['mulligans'][(int) $step->seat] = [
                    ...self::ids($state, (int) $step->seat, ZoneKind::Hand),
                    ...self::ids($state, (int) $step->seat, ZoneKind::Deck),
                ],
                default => null,
            };
        }
        foreach ($log->facts as $fact) {
            $data['answers'][$fact->seat][] = $fact->action->id;
        }

        return Declaration::fromArray($data);
    }

    private static function reread(GameState $state): GameState
    {
        return GameState::fromArray((array) json_decode(Setups::json($state), true));
    }

    /** @return list<string> */
    private static function ids(GameState $state, int $seat, ZoneKind $zone): array
    {
        return array_map(static fn (CardInstance $card): string => $card->id, $state->seat($seat)->cards($zone));
    }

    /**
     * The order the shuffle of 7.6 left a deck in, read after `shuffle_and_draw`: the opening hand came off its top.
     *
     * @return list<string>
     */
    private static function pile(GameState $state, int $seat): array
    {
        return [...self::ids($state, $seat, ZoneKind::Hand), ...self::ids($state, $seat, ZoneKind::Deck)];
    }

    /** @return list<string> */
    private static function legends(GameState $state, int $seat): array
    {
        return array_map(
            static fn (CardInstance $card): string => $card->id . ':' . $card->readiness?->value,
            $state->seat($seat)->cards(ZoneKind::Legends),
        );
    }
}
