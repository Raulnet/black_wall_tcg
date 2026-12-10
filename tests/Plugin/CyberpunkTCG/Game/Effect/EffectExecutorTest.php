<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\GameEnd;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Game\Turn\SkippedGenre;
use PHPUnit\Framework\TestCase;

/**
 * The queue and the executor through the loop of the engine — cyberpunk E8/2.12: a Unit's {PLAY} played, then each
 * imposed step of the effect, the requests it asks and their answers, the way `/advance` and `/action` take them.
 */
final class EffectExecutorTest extends TestCase
{
    public function test_a_play_that_draws_becomes_pending_then_resolves_one_step_at_a_time(): void
    {
        $state = EffectGames::state();
        $referee = EffectGames::referee($state, [LineAbilities::play(0, [LineAbilities::draw(2)])]);

        $played = EffectGames::play($referee, $state);
        self::assertNotNull($played->fact);
        self::assertSame([], $played->skipped, 'the {PLAY} is executed, not skipped');
        self::assertNull($played->state->request, '10.11.1: no game action while an effect is pending');
        self::assertCount(1, $played->state->effects->pending);
        self::assertSame(EffectGames::PLAYED, $played->state->effects->pending[0]->source->id);

        [$steps, $after] = EffectGames::settle($referee, $played->state);
        self::assertSame(['open_effect', 'resolve_instruction', 'finish_effect', 'resume_main_phase'], $steps);
        self::assertSame(['s0-m1', 's0-m2', 's0-m3', 's0-m4', 's0-m21', 's0-m22'], EffectGames::hand($after));
        self::assertSame(RequestKind::MainPhase, $after->request?->kind);
        self::assertFalse($after->effects->busy());
        self::assertSame(1, $after->effects->sequence);
    }

    public function test_a_head_condition_is_read_when_the_effect_opens(): void
    {
        $lines = [LineAbilities::play(0, [LineAbilities::draw(1)], LineAbilities::evenStreetCred())];
        foreach ([[[], 0], [[3], 0], [[2, 4], 1]] as [$gigs, $drawn]) {
            $state = EffectGames::state(3, $gigs);
            $referee = EffectGames::referee($state, $lines);
            $first = $referee->advance(EffectGames::play($referee, $state)->state);
            self::assertSame('open_effect', $first?->step->value);
            self::assertSame(1 === $drawn, $first->revealed['condition'], '11.2.3: a Null Street Cred is not even');
            [, $after] = EffectGames::settle($referee, $first->state);
            self::assertCount(4 + $drawn, EffectGames::hand($after));
        }
    }

    public function test_an_empty_deck_loses_at_the_first_card_that_cannot_be_drawn(): void
    {
        $state = EffectGames::state(1);
        $referee = EffectGames::referee($state, [LineAbilities::play(0, [LineAbilities::draw(2)])]);

        [$steps, $after] = EffectGames::settle($referee, EffectGames::play($referee, $state)->state);

        self::assertSame(['open_effect', 'resolve_instruction'], $steps, '1.14: the game ends at once');
        self::assertSame(1, $after->result?->winner);
        self::assertSame(GameEnd::EmptyDeck, $after->result->cause);
        self::assertContains('s0-m21', EffectGames::hand($after), 'the card drawn before stays drawn');
    }

    public function test_may_asks_then_resumes_at_the_answer_and_a_decline_does_nothing(): void
    {
        $state = EffectGames::state();
        $referee = EffectGames::referee($state, [
            LineAbilities::play(0, [LineAbilities::draw(1, ['modality' => 'may'])]),
        ]);
        [$steps, $asked] = EffectGames::settle($referee, EffectGames::play($referee, $state)->state);
        self::assertSame(['open_effect', 'ask_choice'], $steps);
        self::assertSame(RequestKind::OptionalEffect, $asked->request?->kind);
        self::assertEquals($asked, GameStateVersion::read(GameStateVersion::CURRENT, $asked->toArray()));
        $offer = $referee->offer($asked);
        self::assertNotNull($offer);
        self::assertSame(['apply_effect', 'decline_effect'], self::ids($offer->actions));
        self::assertSame('apply_effect', CpuBehaviour::Baseline->profile()->answer($offer)->actionId);

        $applied = $referee->answer($asked, 0, 'apply_effect');
        [$then, $after] = EffectGames::settle($referee, $applied->state);
        self::assertSame(['resolve_instruction', 'finish_effect', 'resume_main_phase'], $then);
        self::assertCount(5, EffectGames::hand($after));

        [, $declined] = EffectGames::settle($referee, $referee->answer($asked, 0, 'decline_effect')->state);
        self::assertCount(4, EffectGames::hand($declined));
        self::assertSame(RequestKind::MainPhase, $declined->request?->kind);
    }

    public function test_up_to_asks_a_number_and_draws_exactly_that_many(): void
    {
        $state = EffectGames::state();
        $draw = ['kind' => 'instruction', 'verb' => 'draw', 'amount' => ['value' => 2, 'upTo' => true], 'text' => 'd'];
        $referee = EffectGames::referee($state, [LineAbilities::play(0, [$draw])]);
        [, $asked] = EffectGames::settle($referee, EffectGames::play($referee, $state)->state);
        self::assertSame(RequestKind::ChooseNumber, $asked->request?->kind);
        self::assertSame(['choose_number:n2', 'choose_number:n1', 'choose_number:n0'], self::ids(
            $referee->offer($asked)->actions ?? [],
        ));

        [, $after] = EffectGames::settle($referee, $referee->answer($asked, 0, 'choose_number:n1')->state);

        self::assertSame(['s0-m1', 's0-m2', 's0-m3', 's0-m4', 's0-m21'], EffectGames::hand($after));
    }

    public function test_two_effects_of_one_seat_are_ordered_by_it_and_one_alone_is_not_asked(): void
    {
        $state = EffectGames::state();
        $referee = EffectGames::referee($state, [
            LineAbilities::play(0, [LineAbilities::draw(1)]),
            LineAbilities::play(1, [LineAbilities::draw(2)]),
        ]);
        [$steps, $asked] = EffectGames::settle($referee, EffectGames::play($referee, $state)->state);
        self::assertSame(['ask_effect_order'], $steps);
        self::assertSame(['resolve_effect:e1', 'resolve_effect:e2'], self::ids($referee->offer($asked)->actions ?? []));

        $chosen = $referee->answer($asked, 0, 'resolve_effect:e2')->state;
        self::assertSame(2, $chosen->effects->resolving?->effect->id);
        [$then, $after] = EffectGames::settle($referee, $chosen);

        self::assertSame([
            'resolve_instruction', 'finish_effect', 'open_effect', 'resolve_instruction', 'finish_effect',
            'resume_main_phase',
        ], $then);
        self::assertSame(['s0-m21', 's0-m22', 's0-m23'], array_slice(EffectGames::hand($after), 4));
    }

    public function test_the_links_are_read_when_their_instruction_resolves(): void
    {
        $cases = [
            'if you do, after a decline' => [[
                LineAbilities::draw(1, ['modality' => 'may']),
                LineAbilities::draw(2, ['link' => 'if_you_do']),
            ], 'decline_effect', 0],
            'otherwise, the condition false' => [[
                LineAbilities::draw(2, ['condition' => LineAbilities::evenStreetCred()]),
                LineAbilities::draw(1, ['link' => 'otherwise']),
            ], null, 1],
            'instead, its condition true' => [[
                LineAbilities::draw(1),
                LineAbilities::draw(3, ['link' => 'instead']),
            ], null, 3],
            'half invalid: the second part only' => [[
                LineAbilities::draw(1, ['condition' => LineAbilities::evenStreetCred()]),
                LineAbilities::draw(2, ['link' => 'then']),
            ], null, 2],
        ];
        foreach ($cases as $name => [$effects, $answer, $drawn]) {
            $state = EffectGames::state(5);
            $referee = EffectGames::referee($state, [LineAbilities::play(0, $effects)]);
            [, $rest] = EffectGames::settle($referee, EffectGames::play($referee, $state)->state);
            if (null !== $answer) {
                [, $rest] = EffectGames::settle($referee, $referee->answer($rest, 0, $answer)->state);
            }
            self::assertCount(4 + $drawn, EffectGames::hand($rest), $name);
            self::assertSame(RequestKind::MainPhase, $rest->request?->kind, $name);
        }
    }

    public function test_a_play_line_that_prints_another_verb_stays_skipped_and_counted(): void
    {
        $state = EffectGames::state();
        $referee = EffectGames::referee($state, [
            LineAbilities::play(0, [['kind' => 'instruction', 'verb' => 'defeat', 'text' => 'defeat']]),
        ]);

        $played = EffectGames::play($referee, $state);

        self::assertSame([SkippedGenre::Play], array_map(static fn ($one) => $one->genre, $played->skipped));
        self::assertFalse($played->state->effects->busy());
        self::assertSame(RequestKind::MainPhase, $played->state->request?->kind, 'the Main Phase stays open');
    }

    /**
     * @param list<LegalAction> $actions
     *
     * @return list<string>
     */
    private static function ids(array $actions): array
    {
        return array_map(static fn (LegalAction $action): string => $action->id, $actions);
    }
}
