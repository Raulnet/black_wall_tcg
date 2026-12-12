<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\KnowledgeAbilities;
use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredGame;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredPoint;
use App\Plugin\CyberpunkTCG\Game\Effect\EffectStep;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\State\GameEnd;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Game\Turn\TurnStep;
use App\Tests\Plugin\CyberpunkTCG\Game\Card\Corpus;
use App\Tests\Plugin\CyberpunkTCG\Game\Declared\TurnDeclarations;
use App\Tests\Plugin\CyberpunkTCG\Game\Engine\Setups;
use PHPUnit\Framework\TestCase;

/**
 * The trigger keywords on a declared game — cyberpunk E8/2.13: the game of {@see TurnDeclarations}, its
 * `augmented-negotiators` given by hand « {Play} {Attack} Draw 1. » and « {Defeated} Draw 1. », its
 * `jacked-in-voodoo-boy` « {Defeated} Draw 1. » (the corpus prints none the engine executes in these lists). Seat 0
 * plays its Augmented Negotiators on turn 3, attacks with it on turn 5, and both Units are defeated by the fight of
 * turn 6, seat 1's turn (E8/2.20: its Corpo Security can't attack), after seat 1 played Peace Offering (E8/2.23.2:
 * its Jacked-In Voodoo Boy « can't attack unless you played a Program this turn »).
 */
final class DeclaredTriggersTest extends TestCase
{
    public function test_each_keyword_pends_at_its_moment_and_the_game_still_ends_and_replays(): void
    {
        $game = self::game();
        $end = $game->to(DeclaredPoint::end());

        self::assertSame(
            [
                [3, 'open_effect', 0, 's0-m04', 0, 0, 'field'],
                [3, 'resume_main_phase', 0],
                [5, 'open_effect', 0, 's0-m04', 0, 1, 'field'],
                [5, 'open_react_step', 1],
                [6, 'open_effect', 1, 's1-m14', 0, null, null],
                [6, 'resume_main_phase', 1],
                [6, 'open_react_step', 0],
                [6, 'fight', 1],
                [6, 'open_effect', 1, 's1-m01', 0, 0, 'trash'],
                [6, 'open_effect', 0, 's0-m04', 1, 0, 'trash'],
                [6, 'resume_main_phase', 1],
            ],
            self::moments($end->steps),
            '10.17.1: the line of two keywords pends at each; 10.13: the turn player\'s {DEFEATED} first',
        );
        self::assertSame([0, GameEnd::SevenGigs], [$end->state->result?->winner, $end->state->result?->cause]);
        self::assertSame(5, $end->state->effects->sequence, 'four effects in the game, and Peace Offering');
        self::assertSame(Setups::json($end->state), Setups::json(self::game()->to(DeclaredPoint::end())->state));
        self::assertSame($end->state->toArray(), $end->log->replay($game->referee)->toArray());
    }

    /** 11.23.2, 11.6.2: both Units are in the trash when their {DEFEATED} resolve, and each seat drew one card. */
    public function test_the_defeated_units_resolve_from_the_trash_and_draw(): void
    {
        $steps = self::game()->to(DeclaredPoint::end())->steps;
        $fight = array_values(array_filter($steps, static fn (StepTaken $one): bool => TurnStep::Fight === $one->step))[0];
        $resumed = array_values(array_filter($steps, static fn (StepTaken $one): bool => 6 === $one->state->turn
            && EffectStep::ResumeMainPhase === $one->step));
        $resumed = end($resumed) ?: throw new \LogicException('No main phase resumed on turn 6.');

        foreach ([0 => 's0-m04', 1 => 's1-m01'] as $seat => $unit) {
            self::assertSame(ZoneKind::Trash, $fight->state->seat($seat)->zoneOf($unit), '9.17');
            self::assertCount(
                \count($fight->state->seat($seat)->cards(ZoneKind::Hand)) + 1,
                $resumed->state->seat($seat)->cards(ZoneKind::Hand),
                'its {DEFEATED} drew one card',
            );
        }
    }

    /**
     * The effect steps and the steps around them: turn, step, seat, and for `open_effect` its source, line, trigger
     * index and the area the source was in.
     *
     * @param list<StepTaken> $steps
     *
     * @return list<list<int|string|null>>
     */
    private static function moments(array $steps): array
    {
        $moments = [];
        foreach ($steps as $step) {
            $kept = [EffectStep::OpenEffect, EffectStep::ResumeMainPhase, TurnStep::OpenReactStep, TurnStep::Fight];
            if (!\in_array($step->step, $kept, true)) {
                continue;
            }
            $moment = [$step->state->turn, $step->step->value, $step->seat];
            $effect = $step->state->effects->resolving?->effect;
            if (EffectStep::OpenEffect === $step->step && null !== $effect) {
                array_push($moment, $effect->source->id, $effect->line, $effect->trigger, $effect->source->zone?->value);
            }
            $moments[] = $moment;
        }

        return $moments;
    }

    private static function game(): DeclaredGame
    {
        $abilities = new LineAbilities([
            'augmented-negotiators' => [
                [...LineAbilities::play(0, [LineAbilities::draw(1)]), 'ability' => [
                    'triggers' => [['kind' => 'keyword', 'keyword' => 'play'], ['kind' => 'keyword', 'keyword' => 'attack']],
                    'quick' => false, 'cost' => null, 'condition' => null, 'effects' => [LineAbilities::draw(1)],
                ]],
                LineAbilities::play(1, [LineAbilities::draw(1)], null, 'defeated'),
            ],
            'jacked-in-voodoo-boy' => [LineAbilities::play(0, [LineAbilities::draw(1)], null, 'defeated')],
        ], KnowledgeAbilities::inPlugin(Corpus::ROOT . '/src/Plugin/CyberpunkTCG'));

        return DeclaredGame::of(
            TurnDeclarations::origin(),
            TurnDeclarations::declaration(),
            new AbilityCharacteristics(Corpus::tracked(), $abilities),
            $abilities,
        );
    }
}
