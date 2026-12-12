<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Declared;

use App\Plugin\CyberpunkTCG\Game\Declared\Declaration;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclarationRefused;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredGame;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredPlay;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredPoint;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredStop;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Fact\Fact;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\AttackStep;
use App\Plugin\CyberpunkTCG\Game\State\GameEnd;
use App\Plugin\CyberpunkTCG\Game\State\GameStateInvariants;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\PhaseStep;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Tests\Plugin\CyberpunkTCG\Game\Card\Corpus;
use App\Tests\Plugin\CyberpunkTCG\Game\Engine\Setups;
use PHPUnit\Framework\TestCase;

/**
 * A declared game played to a named point of its turns — cyberpunk E8/2.11, ADR 0665: the game of
 * [`TurnDeclarations`](TurnDeclarations.php), cut where each test looks, and refused at the rank where it goes wrong.
 */
final class DeclaredTurnTest extends TestCase
{
    public function test_the_main_phase_of_turn_1_offers_a_card_to_sell_and_a_unit_to_play(): void
    {
        $game = self::game();
        $played = $game->to(DeclaredPoint::phase(1, Phase::Main));

        self::assertSame(DeclaredStop::Point, $played->stop);
        self::assertSame(['seat' => 0, 'kind' => 'main_phase'], $played->state->request?->toArray());
        self::assertSame(['go_first', 'keep_hand', 'keep_hand', 'roll_gig:s0-d4'], self::facts($played));
        $offered = array_map(static fn (LegalAction $action): string => $action->id, $game->referee
            ->offer($played->state)->actions ?? []);
        self::assertContains('sell_for_turn:s0-m37', $offered);
        self::assertNotContains('play_unit:s0-m01', $offered, 'one Legend ready, two spent by the setup (7.7.4)');
        $sold = $game->referee->answer($played->state, 0, 'sell_for_turn:s0-m37')->state;
        self::assertContains('play_unit:s0-m01', array_map(
            static fn (LegalAction $action): string => $action->id,
            $game->referee->offer($sold)->actions ?? [],
        ), 'paid by the card sold and the ready Legend (ADR 0689)');

        $data = TurnDeclarations::data();
        $data['decks'][0][] = 'take-control';
        $both = DeclaredGame::of(TurnDeclarations::origin(), Declaration::fromArray($data), Corpus::cards());
        $third = $both->to(DeclaredPoint::phase(3, Phase::Main))->state;
        $offered = array_map(
            static fn (LegalAction $action): string => $action->id,
            $both->referee->offer($third)->actions ?? [],
        );
        self::assertContains('sell_for_turn:s0-m38', $offered, 'turn 3: the second copy, kept in hand');
        self::assertContains('play_unit:s0-m02', $offered, 'and a Unit payable at once: three Legends ready');
        self::assertSame([3], array_map(
            static fn ($die): int => $die->value,
            $played->state->seat(0)->dice(ZoneKind::Gig),
        ), 'the d4 shows the value declared (ADR 0688)');
    }

    public function test_a_react_step_and_a_steal_under_way_are_points_of_the_attack(): void
    {
        $react = self::game()->to(DeclaredPoint::attack(5, AttackStep::React));
        self::assertSame(['seat' => 1, 'kind' => 'react'], $react->state->request?->toArray());
        self::assertSame(['attacker' => 's0-m04', 'target' => null], [
            'attacker' => $react->state->attack?->attacker,
            'target' => $react->state->attack?->target,
        ]);

        $steal = self::game()->to(DeclaredPoint::request(RequestKind::Steal, 0));
        self::assertSame(AttackStep::Steal, $steal->state->attack?->step);
        self::assertSame(['open_react_step', 'open_steal_step'], array_slice(self::steps($steal), -2));

        $defends = self::game()->to(DeclaredPoint::request(RequestKind::React, 0));
        self::assertSame([6, 1, 's1-m01', 's0-m04'], [
            $defends->state->turn,
            $defends->state->activeSeat,
            $defends->state->attack?->attacker,
            $defends->state->attack?->target,
        ]);
        foreach ([$react, $steal, $defends] as $point) {
            self::assertSame([], GameStateInvariants::violations($point->state));
        }
    }

    public function test_the_game_declared_to_its_end_ends_and_replays_to_the_byte(): void
    {
        $end = self::game()->to(DeclaredPoint::end());

        self::assertSame([0, GameEnd::SevenGigs], [$end->state->result?->winner, $end->state->result?->cause]);
        self::assertSame([13, 'check_seven_gigs'], [$end->state->turn, self::steps($end)[count($end->steps) - 1]]);
        self::assertNull($end->state->request);
        self::assertCount(7, $end->state->seat(0)->dice(ZoneKind::Gig), 'its six and the d4 it stole');
        self::assertSame([], GameStateInvariants::conservation(TurnDeclarations::origin(), $end->state));

        $again = self::game()->to(DeclaredPoint::end());
        self::assertSame(Setups::json($end->state), Setups::json($again->state));
        self::assertSame(json_encode($end->log->toArray()), json_encode($again->log->toArray()));
        self::assertSame($end->state->toArray(), $end->log->replay(self::game()->referee)->toArray());
    }

    public function test_the_answers_declared_beyond_the_point_are_not_played_and_resume_from_it(): void
    {
        $game = self::game();
        $step = $game->to(DeclaredPoint::step(3, PhaseStep::Draw));
        self::assertSame([3, PhaseStep::Draw, 'roll_in'], [
            $step->state->turn,
            $step->state->phaseStep,
            $step->state->request?->kind->value,
        ]);

        $resumed = $game->to(DeclaredPoint::end(), $step->log, $step->state);
        $whole = $game->to(DeclaredPoint::end());
        self::assertSame(Setups::json($whole->state), Setups::json($resumed->state));
        self::assertSame(self::facts($whole), self::facts($resumed));
    }

    public function test_an_answer_the_rule_refuses_is_refused_at_its_rank_with_its_rule(): void
    {
        $answers = TurnDeclarations::SEAT_0;
        $answers[4] = 'play_unit:s0-m04'; // Augmented Negotiators, cost 3: nothing sold, one Legend ready

        $this->expectException(DeclarationRefused::class);
        $this->expectExceptionMessageMatches('/"answers\.0\.4".*`play_unit:s0-m04` is refused by [0-9.]+/');
        self::game([$answers])->to(DeclaredPoint::phase(3, Phase::Start));
    }

    public function test_a_declaration_that_does_not_pass_through_its_point_is_refused_where_it_stops(): void
    {
        $short = array_slice(TurnDeclarations::SEAT_0, 0, 5);
        self::assertRefused('answers.0.5', 'nothing is declared for main_phase asked to seat 0 (8.10)', [$short]);
        self::assertRefused('point', 'the game is over (seven_gigs', [], DeclaredPoint::phase(14, Phase::Start));
        $data = TurnDeclarations::data();
        self::assertRefused('gigs.0.1', 'rolls a Gig in whose value is not declared (8.6.5.2', $data['answers'], null, [
            [3],
            [2],
        ]);
    }

    /**
     * @param array{0?: list<string>, 1?: list<string>} $answers
     * @param array{list<int>, list<int>}|null           $gigs
     */
    private static function assertRefused(
        string $where,
        string $why,
        array $answers,
        ?DeclaredPoint $point = null,
        ?array $gigs = null,
    ): void {
        $data = TurnDeclarations::data($answers);
        $data['gigs'] = $gigs ?? $data['gigs'];
        $cards = Corpus::cards();
        $declaration = Declaration::fromArray($data);
        $game = DeclaredGame::of(TurnDeclarations::origin(), $declaration, $cards, $cards->abilities());
        try {
            $game->to($point ?? DeclaredPoint::end());
            self::fail('The declaration passes through its point.');
        } catch (DeclarationRefused $refused) {
            self::assertSame($where, $refused->where);
            self::assertStringContainsString($why, $refused->getMessage());
        }
    }

    /** @param array{0?: list<string>, 1?: list<string>} $answers */
    private static function game(array $answers = []): DeclaredGame
    {
        $cards = Corpus::cards();

        return DeclaredGame::of(
            TurnDeclarations::origin(),
            TurnDeclarations::declaration($answers),
            $cards,
            $cards->abilities(),
        );
    }

    /** @return list<string> */
    private static function facts(DeclaredPlay $played): array
    {
        return array_map(static fn (Fact $fact): string => $fact->action->id, $played->log->facts);
    }

    /** @return list<string> */
    private static function steps(DeclaredPlay $played): array
    {
        return array_map(static fn (StepTaken $step): string => $step->step->value, $played->steps);
    }
}
