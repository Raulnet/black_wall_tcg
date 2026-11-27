<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\SeatController;
use App\Core\Session\Service\DecisionJournal;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceDecisionRow;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceEngine;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceSessionState;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Translation\LocaleSwitcher;

/**
 * One-piece E5/4.28 — the end of the game in `projection.step` and `projection.journal`, on games played through the
 * Core's routes and read rank by rank: the demonstration pair, CPU against CPU.
 *
 * - seed 1: the final blow from the Damage step at rest — `clash` then `game_over`, served to the three readers, and
 *   its lines `battle.clash`, `battle.damage`, `game.victory` (ADR 0452);
 * - seed 7: the final blow from the Attack step (the Block and Counter steps crossed in the same rank, neither offered),
 *   served since E5/4.32 as one from the Damage step (`DamageSteps#attaque`) — `clash` then `game_over`, no `partial`;
 * - a human who sends `concede` is refused — no source offers it (`OnePieceSessionAnswer::apply()` knows only
 *   `Referee::answer()`) —; the concession rank is then written as the routes would write a fact, through their own
 *   services (`Referee::concede()`, `OnePieceSessionState`, `DecisionJournal`), and read back.
 */
final class GameSessionOnePieceEndTest extends WebTestCase
{
    use OnePieceSessions {
        tearDown as private rollBackSessions;
    }
    use OnePieceBattleRanks;

    protected function tearDown(): void
    {
        $this->entityManager()->clear();
        $this->rollBackSessions();
    }

    public function test_the_final_blow_serves_the_clash_then_the_end(): void
    {
        $last = $this->play(1);
        $examples = [];
        foreach ([null, 0, 1] as $viewer) {
            $step = $this->step($last, $viewer);
            self::assertArrayNotHasKey('partial', $step);
            self::assertSame(['imposed', null], [$step['kind'], $step['seat']]);
            self::assertSame(['clash', 'game_over'], array_column($step['moves'], 'kind'));
            self::assertTrue($step['moves'][0]['won']);
            self::assertSame(
                ['kind' => 'game_over', 'result' => 'victory', 'winner' => 0, 'causes' => [null, 'no_life']],
                $step['moves'][1],
            );
            $examples[null === $viewer ? 'spectator' : 'seat' . $viewer] = $step;
        }
        self::assertSame(
            ['result' => 'victory', 'winner' => 0, 'causes' => [null, 'no_life']],
            $this->projectionOf($last, null)['outcome'],
        );
        $this->assertFinalBlow($last, 'Player 1', 'Player 2');
        $this->writeExample('end-final-blow-example.json', ['rank' => $last, 'step' => $examples,
            'journal' => $this->journalOf($last)]);
    }

    public function test_the_final_blow_from_the_attack_step_serves_the_clash_then_the_end(): void
    {
        $last = $this->play(7);
        self::assertSame(275, $last);
        self::assertSame('attack', $this->state($last - 1)->battle?->toArray()['step']);
        $served = $this->projectionOf($last - 1, null)['derived'];
        $examples = [];
        foreach ([null, 0, 1] as $viewer) {
            $step = $this->step($last, $viewer);
            self::assertArrayNotHasKey('partial', $step);
            self::assertSame(['imposed', null], [$step['kind'], $step['seat']]);
            self::assertSame(['clash', 'game_over'], array_column($step['moves'], 'kind'));
            $clash = $step['moves'][0];
            self::assertTrue($clash['won']);
            self::assertSame(
                [$served[$clash['attacker']]['power'], $served[$clash['target']]['power']],
                [$clash['attack'], $clash['defense']],
                'the powers served at the Attack step',
            );
            self::assertSame(
                ['kind' => 'game_over', 'result' => 'victory', 'winner' => 1, 'causes' => ['no_life', null]],
                $step['moves'][1],
            );
            $examples[null === $viewer ? 'spectator' : 'seat' . $viewer] = $step;
        }
        $this->assertFinalBlow($last, 'Player 2', 'Player 1');
        $this->writeExample('end-final-blow-from-attack-example.json', ['rank' => $last, 'step' => $examples,
            'journal' => $this->journalOf($last)]);
    }

    public function test_a_human_cannot_concede_through_the_routes_and_a_concession_rank_is_served(): void
    {
        $projection = $this->humanUntil(7, 'end_main_phase');
        $sequence = (int) $projection['sequence'];
        $refused = $this->send(sprintf('/api/sessions/%d/action', $this->id), ['seq' => $sequence, 'actionId' => 'concede']);
        self::assertResponseStatusCodeSame(422);
        self::assertSame([false, 'not_offered'], [$refused['success'], $refused['error']['code']]);

        $rank = $this->concede(0);
        self::assertSame($sequence + 1, $rank);
        $examples = [];
        foreach ([null, 0, 1] as $viewer) {
            $step = $this->step($rank, $viewer);
            self::assertArrayNotHasKey('partial', $step);
            self::assertSame(['concede', 0], [$step['kind'], $step['seat']]);
            self::assertSame(
                [['kind' => 'game_over', 'result' => 'victory', 'winner' => 1, 'causes' => ['concession', null]]],
                $step['moves'],
            );
            $examples[null === $viewer ? 'spectator' : 'seat' . $viewer] = $step;
        }
        $lines = $this->journalOf($rank);
        $switcher = static::getContainer()->get(LocaleSwitcher::class);
        \assert($switcher instanceof LocaleSwitcher);
        $french = $switcher->runWithLocale('fr', fn (): array => $this->journalOf($rank));
        self::assertSame(
            [['game.concede', 0, ['subject' => 'Player 1']], ['game.victory', 1, ['subject' => 'Player 2']]],
            array_map(static fn (array $line): array => [$line['key'], $line['seat'], $line['params']], $lines),
        );
        self::assertSame(['Player 1 concede', 'Player 2 win the game'], array_column($lines, 'text'));
        self::assertSame(['Player 1 concède', 'Player 2 gagne la partie'], array_column($french, 'text'));
        $this->writeExample('end-concession-example.json', ['rank' => $rank, 'step' => $examples, 'journal' => $lines,
            'fr' => array_column($french, 'text')]);
    }

    /** The concession of `$seat` written as a fact of the routes: its rank, its journal line. */
    /**
     * ADR 0452 — the final blow on a Leader without Life: the powers compared, the damage taken by the seat that
     * loses, then the victory, in English and in French.
     */
    private function assertFinalBlow(int $rank, string $winner, string $loser): void
    {
        $this->assertClash($rank);
        $switcher = static::getContainer()->get(LocaleSwitcher::class);
        \assert($switcher instanceof LocaleSwitcher);
        $english = array_slice($this->journalOf($rank), -3);
        $french = array_slice($switcher->runWithLocale('fr', fn (): array => $this->journalOf($rank)), -3);
        self::assertSame(
            ['battle.clash', 'battle.damage', 'game.victory'],
            array_column($english, 'key'),
            sprintf('rank %d', $rank),
        );
        self::assertSame(['subject' => $loser], $english[1]['params']);
        self::assertSame(['subject' => $winner], $english[2]['params']);
        self::assertSame([$loser . ' take 1 damage', $winner . ' win the game'], [$english[1]['text'],
            $english[2]['text']]);
        self::assertSame([$loser . ' subit 1 dégât', $winner . ' gagne la partie'], [$french[1]['text'],
            $french[2]['text']]);
    }

    private function concede(int $seat): int
    {
        $container = static::getContainer();
        $states = $container->get(OnePieceSessionState::class);
        $engine = $container->get(OnePieceEngine::class);
        $journal = $container->get(DecisionJournal::class);
        \assert($states instanceof OnePieceSessionState && $engine instanceof OnePieceEngine
            && $journal instanceof DecisionJournal);
        $session = $this->session();
        [, $state] = $states->latest($session);
        $over = $engine->referee()->concede(new LiveGame($state), $seat);
        $fact = $over->log->facts[0] ?? self::fail('a concession records one fact');
        $snapshot = $states->write($session, $over->state);
        $journal->record($session, $snapshot, OnePieceDecisionRow::of(
            $state,
            $fact,
            'concede',
            SeatController::Human,
            null,
            null,
        ));
        $states->commit($session, $over->state);
        $this->entityManager()->clear();

        return $snapshot->getSequence();
    }
}
