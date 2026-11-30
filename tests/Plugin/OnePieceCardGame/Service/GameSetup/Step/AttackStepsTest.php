<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalKey;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\RequestSteps;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepFact;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\FieldGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.13 — the two facts of an attack as a pure function of two states (`AttackSteps`), on a real game of
 * the Draft played by the stepwise referee to turn five (seat 0 asked `main`): `declare_attack` serves `rest`,
 * `choose_attack_target` serves `attack`, each with its line; every reader reads the same moves; a `[When Attacking]`
 * rank that follows stays `partial`.
 */
final class AttackStepsTest extends TestCase
{
    /** A Character of cost 2 (« Doc Q »), no keyword. */
    private const string CHARACTER = 'OP09-090';

    public function test_a_leader_attacking_the_opposing_leader_serves_rest_then_attack(): void
    {
        $game = self::board();
        [$declared, $aimed] = self::attack($game, 's0-c00', 's1-c00');

        $rest = StepMoves::of($game->state, $declared->state, self::fact('declare_attack'));
        self::assertFalse($rest->partial);
        self::assertSame([['kind' => 'rest', 'seat' => 0, 'cards' => ['s0-c00']]], $rest->served(new StepNames(null)));
        self::assertLine($game->state, $rest, 'declare_attack', JournalKey::BattleDeclareAttack, 's0-c00');

        $attack = StepMoves::of($declared->state, $aimed->state, self::fact('choose_attack_target'));
        self::assertFalse($attack->partial);
        self::assertSame(
            [['kind' => 'attack', 'attacker' => 's0-c00', 'target' => 's1-c00']],
            $attack->served(new StepNames(null)),
        );
        self::assertLine($declared->state, $attack, 'choose_attack_target', JournalKey::BattleAttackTarget, 's1-c00');
    }

    /** A Character placed earlier attacks a rested opposing Character: the same two moves, read the same by all. */
    public function test_a_character_attacking_a_rested_character_reads_the_same_for_every_reader(): void
    {
        [$game, $attacker] = FieldGames::place(self::board(), 0, self::CHARACTER);
        [$game, $target] = FieldGames::place($game, 1, self::CHARACTER, 'rested');
        [$declared, $aimed] = self::attack($game, $attacker, $target);
        $rest = StepMoves::of($game->state, $declared->state, self::fact('declare_attack'));
        $attack = StepMoves::of($declared->state, $aimed->state, self::fact('choose_attack_target'));

        self::assertFalse($rest->partial || $attack->partial);
        foreach ([null, 0, 1] as $viewer) {
            self::assertSame(
                [['kind' => 'rest', 'seat' => 0, 'cards' => [$attacker]]],
                $rest->served(new StepNames($viewer)),
            );
            self::assertSame(
                [['kind' => 'attack', 'attacker' => $attacker, 'target' => $target]],
                $attack->served(new StepNames($viewer)),
            );
        }
        self::assertLine($game->state, $rest, 'declare_attack', JournalKey::BattleDeclareAttack, $attacker);
        self::assertLine($declared->state, $attack, 'choose_attack_target', JournalKey::BattleAttackTarget, $target);
    }

    /**
     * What a seat does not see moves nothing (the opponent's deck reversed), a reading is pure; a card rested that
     * the moves do not say makes the step `partial`, its line the admission.
     */
    public function test_the_moves_are_pure_and_a_state_they_do_not_reach_is_partial(): void
    {
        $game = self::board();
        [$declared, $aimed] = self::attack($game, 's0-c00', 's1-c00');
        $data = $game->state->toArray();
        $data['seats'][1]['zones']['deck'] = array_reverse($data['seats'][1]['zones']['deck']);
        [$other] = self::attack(new LiveGame(GameState::fromArray($data)), 's0-c00', 's1-c00');
        self::assertSame(
            json_encode(StepMoves::of($game->state, $declared->state, self::fact('declare_attack'))->served(
                new StepNames(0),
            )),
            json_encode(StepMoves::of(GameState::fromArray($data), $other->state, self::fact('declare_attack'))
                ->served(new StepNames(0))),
        );
        foreach ([null, 0, 1] as $viewer) {
            $again = StepMoves::of(
                GameState::fromArray($declared->state->toArray()),
                GameState::fromArray($aimed->state->toArray()),
                self::fact('choose_attack_target'),
            );
            self::assertSame(
                json_encode(StepMoves::of($declared->state, $aimed->state, self::fact('choose_attack_target'))
                    ->served(new StepNames($viewer))),
                json_encode($again->served(new StepNames($viewer))),
            );
        }

        $wrong = $aimed->state->toArray();
        $wrong['seats'][1]['zones']['leader'][0]['state'] = 'rested';
        $partial = StepMoves::of($declared->state, GameState::fromArray($wrong), self::fact('choose_attack_target'));
        self::assertTrue($partial->partial, 'the target rested besides');
        $rested = $declared->state->toArray();
        $rested['seats'][1]['zones']['leader'][0]['state'] = 'rested';
        $partial = StepMoves::of($game->state, GameState::fromArray($rested), self::fact('declare_attack'));
        self::assertTrue($partial->partial, 'a card rested the moves do not say');
        $lines = RankLines::of(40, $game->state, $partial, self::fact('declare_attack'), ['Player 1', 'Player 2']);
        self::assertSame(['declare_attack', null], [$lines[0]->key, $lines[0]->params['cardname'] ?? null]);
    }

    /**
     * Kaido's Leader prints « [When Attacking] … DON!! −1 » (ADR 0251): the ranks that follow its target — the
     * effects of the attack (7.1.1.3) — stay `partial` until their fiche, but the one that only poses the next
     * request (8.6), served by an empty list (E5/5.2.1, `RequestSteps`).
     */
    public function test_the_ranks_of_a_when_attacking_effect_stay_partial(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::ROBIN);
        self::assertSame('OP17-058', $game->state->seat(0)->cardsById()['s0-c00']->cardNumber);
        [, $aimed] = self::attack($game, 's0-c00', 's1-c00');
        $state = $aimed->state;
        for ($ranks = 0; RequestKind::Choice !== $state->pending?->kind; ++$ranks) {
            $next = self::referee()->step($state);
            self::assertNotNull($next, 'the window of the [When Attacking] opens');
            $moves = StepMoves::of($state, $next->state, null);
            $alone = [] === RequestSteps::imposed($state, $next->state);
            self::assertSame(!$alone, $moves->partial, $next->procedure->rule());
            self::assertTrue(!$alone || [] === $moves->moves, $next->procedure->rule());
            $state = $next->state;
        }
        self::assertGreaterThan(0, $ranks);
        self::assertSame(['s0-c00'], $state->pending?->about);
    }

    private static function assertLine(
        GameState $before,
        StepMoves $moves,
        string $kind,
        JournalKey $key,
        string $card,
    ): void {
        $lines = RankLines::of(40, $before, $moves, self::fact($kind), ['Player 1', 'Player 2']);
        $number = ($before->seat(0)->cardsById() + $before->seat(1)->cardsById())[$card]->cardNumber;

        self::assertCount(1, $lines);
        self::assertSame(
            [$key->value, 0, ['subject' => 'Player 1', 'number' => $number]],
            [$lines[0]->key, $lines[0]->seat, $lines[0]->params],
        );
    }

    /** @return array{LiveGame, LiveGame} the attack declared, then aimed — each one answer of the stepwise referee */
    private static function attack(LiveGame $game, string $attacker, string $target): array
    {
        $declared = ResolveGames::answer($game, 'declare_attack:' . $attacker, self::referee());
        self::assertSame(RequestKind::AttackTarget, $declared->state->pending?->kind);

        return [$declared, ResolveGames::answer($declared, 'attack_target:' . $target, self::referee())];
    }

    private static function fact(string $kind): StepFact
    {
        return new StepFact($kind, 0);
    }

    private static function board(): LiveGame
    {
        return ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
    }

    private static function referee(): Referee
    {
        return SetupGames::referee()->stepwise();
    }
}
