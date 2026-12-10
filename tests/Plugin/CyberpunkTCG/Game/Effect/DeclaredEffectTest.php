<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\KnowledgeAbilities;
use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredGame;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredPoint;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\GameEnd;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Tests\Plugin\CyberpunkTCG\Game\Card\Corpus;
use App\Tests\Plugin\CyberpunkTCG\Game\Declared\TurnDeclarations;
use App\Tests\Plugin\CyberpunkTCG\Game\Engine\Setups;
use PHPUnit\Framework\TestCase;

/**
 * A declared game answers an effect request as it declares it — cyberpunk E8/2.12: the game of
 * {@see TurnDeclarations}, its `corpo-security` given by hand the line « {Play} You may draw 1. » (the corpus prints
 * none it executes in these lists), seat 0 declaring `apply_effect` after it plays it on turn 1.
 */
final class DeclaredEffectTest extends TestCase
{
    public function test_the_declared_answer_resolves_the_effect_and_the_game_still_ends_and_replays(): void
    {
        $game = self::game();

        $asked = $game->to(DeclaredPoint::request(RequestKind::OptionalEffect, 0, 1));
        self::assertSame(RequestKind::OptionalEffect, $asked->state->request?->kind);
        self::assertSame('s0-m01', $asked->state->effects->resolving?->effect->source->id);
        $hand = \count($asked->state->seat(0)->cards(ZoneKind::Hand));

        $end = $game->to(DeclaredPoint::end());
        self::assertSame([0, GameEnd::SevenGigs], [$end->state->result?->winner, $end->state->result?->cause]);
        $facts = array_map(static fn ($fact): string => $fact->action->id, $end->log->facts);
        self::assertContains('apply_effect', $facts);
        $resumed = $game->to(DeclaredPoint::request(RequestKind::MainPhase, 0, 1), $asked->log, $asked->state);
        self::assertCount($hand + 1, $resumed->state->seat(0)->cards(ZoneKind::Hand), 'the card drawn');
        self::assertSame(
            ['resolve_instruction', 'finish_effect', 'resume_main_phase'],
            array_map(static fn ($step): string => $step->step->value, $resumed->steps),
        );
        self::assertSame(Setups::json($end->state), Setups::json(self::game()->to(DeclaredPoint::end())->state));
        self::assertSame($end->state->toArray(), $end->log->replay($game->referee)->toArray());
    }

    private static function game(): DeclaredGame
    {
        $abilities = new LineAbilities([
            'corpo-security' => [LineAbilities::play(0, [LineAbilities::draw(1, ['modality' => 'may'])])],
        ], KnowledgeAbilities::inPlugin(Corpus::ROOT . '/src/Plugin/CyberpunkTCG'));
        $answers = [];
        foreach (TurnDeclarations::SEAT_0 as $answer) {
            $answers[] = $answer;
            if ('play_unit:s0-m01' === $answer) {
                $answers[] = 'apply_effect';
            }
        }

        return DeclaredGame::of(
            TurnDeclarations::origin(),
            TurnDeclarations::declaration([0 => $answers]),
            new AbilityCharacteristics(Corpus::tracked(), $abilities),
            $abilities,
        );
    }
}
