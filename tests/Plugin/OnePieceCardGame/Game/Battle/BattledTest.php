<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\FieldGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.17, ADR 0306 — OP12-020 Zoro « [DON!! x3] [Activate: Main] [Once Per Turn] If this Leader battles your
 * opponent's Character during this turn, set this Leader as active. … »: a fact already happened, kept for the turn by
 * the engine (`Battle/Battled`) and read by the condition (`Resolve/BattledCondition`). The three cases of the official
 * FAQ (`qa_op12`): a Character that became the target by [Blocker] counts; a Leader that blocked (OP05-022 Rosinante)
 * does not; a Character removed from the field before the Damage step does not.
 */
final class BattledTest extends TestCase
{
    private const string ZORO = 'OP12-020';
    private const string ROSINANTE = 'OP05-022'; // Leader, [Blocker]
    private const string YAMATO = 'OP17-074';    // [Blocker], power 1000

    /**
     * The condition is read now — its leaf `past`, `this_turn`, `battles` —, and false before any battle. What keeps
     * the effect from being executed is the next instruction, named: « this Leader cannot attack your opponent's
     * Characters with a base cost of 7 or less », an attack prohibition restricted to a target.
     */
    public function test_the_condition_is_read_and_the_prohibition_after_it_is_the_gap_left(): void
    {
        $remainders = (StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles()))->card(self::ZORO)->remainders;

        self::assertCount(1, $remainders);
        self::assertSame('champ `target` sur `cannot attack`', $remainders[0]->missing);
        self::assertNull(FieldGames::readers()->conditions->gap(self::condition()));
        self::assertFalse(self::holds(self::armed(self::board())->state));
    }

    /**
     * FAQ case 1 — Zoro attacks the Leader, a Character blocks with [Blocker]: Zoro battled that Character, whatever
     * the outcome. The fact is forgotten when the turn ends (« during this turn »).
     */
    public function test_a_character_that_blocked_counts(): void
    {
        [$game, $yamato] = FieldGames::place(self::board(), 1, self::YAMATO);

        $asked = self::aimed(self::armed($game), 's1-c00');
        self::assertSame(RequestKind::Block, $asked->state->pending?->kind);
        $fought = PlayGames::answer($asked, 'block:' . $yamato);

        self::assertSame(['s0-c00'], $fought->state->seat(0)->battled);
        self::assertSame([], $fought->state->seat(1)->battled, 'Yamato battled a Leader, not a Character');
        self::assertTrue(self::holds($fought->state));
        $bytes = SetupGames::bytes($fought->state);
        self::assertSame($bytes, SetupGames::bytes(GameState::fromArray($fought->state->toArray())));
        self::assertSame($bytes, SetupGames::bytes(SetupGames::referee()->replay($fought->log)));
        $next = PlayGames::answer($fought, 'end_main_phase');
        self::assertSame([], $next->state->seat(0)->battled, 'forgotten when the turn ends');
        self::assertFalse(self::holds($next->state));
    }

    /** FAQ case 2 — Zoro attacks a Character, the opposing Leader blocks with [Blocker]: a battle against a Leader. */
    public function test_a_leader_that_blocked_does_not_count(): void
    {
        $game = PlayGames::arranged(self::board(), 1, static function (array $data): array {
            $data['zones']['leader'][0]['card'] = self::ROSINANTE;

            return $data;
        });
        [$game, $target] = FieldGames::place($game, 1, self::YAMATO, Orientation::Rested->value);

        $asked = self::aimed(self::armed($game), $target);
        self::assertContains('block:s1-c00', PlayGames::ids($asked));
        $fought = PlayGames::answer($asked, 'block:s1-c00');

        self::assertNull($fought->state->battle);
        self::assertSame([], $fought->state->seat(0)->battled);
        self::assertContains($target, $fought->state->seat(1)->zone(ZoneKind::Character)->ids(), 'not attacked');
        self::assertFalse(self::holds($fought->state));
    }

    /**
     * FAQ case 3 — the Character attacked leaves the field during the Block step: the battle goes to its End without a
     * Damage step (7.1.2.3), nothing is kept.
     */
    public function test_a_character_removed_before_the_damage_step_does_not_count(): void
    {
        [$game, $target] = FieldGames::place(self::board(), 1, self::YAMATO, Orientation::Rested->value);
        [$game] = FieldGames::place($game, 1, self::YAMATO);

        $asked = self::aimed(self::armed($game), $target);
        self::assertSame(RequestKind::Block, $asked->state->pending?->kind);
        $removed = PlayGames::arranged($asked, 1, static function (array $data) use ($target): array {
            foreach ($data['zones']['character'] as $index => $card) {
                if ($target === $card['id']) {
                    array_splice($data['zones']['character'], $index, 1);
                    unset($card['state'], $card['faceUp']);
                    array_unshift($data['zones']['trash'], $card);
                }
            }

            return $data;
        });
        $ended = PlayGames::answer($removed, 'no_block');

        self::assertNull($ended->state->battle);
        self::assertSame([], $ended->state->seat(0)->battled);
        self::assertFalse(self::holds($ended->state));
    }

    /** Zoro as seat 0's Leader at turn 5. */
    private static function board(): LiveGame
    {
        return PlayGames::arranged(
            ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO),
            0,
            static function (array $data): array {
                $data['zones']['leader'][0]['card'] = self::ZORO;

                return $data;
            },
        );
    }

    /** Three DON!! given to Zoro; seat 1 with nothing to counter with. */
    private static function armed(LiveGame $game): LiveGame
    {
        return BattleGames::donGivenTo(BattleGames::withoutCounters($game, 1), 0, 's0-c00', 3);
    }

    /** Zoro's attack declared and aimed at `$target`, the defending Leader's action declined. */
    private static function aimed(LiveGame $game, string $target): LiveGame
    {
        $declared = PlayGames::answer($game, 'declare_attack:s0-c00');

        return BattleGames::leaderActionDeclined(PlayGames::answer($declared, 'attack_target:' . $target));
    }

    private static function condition(): Node
    {
        $instruction = (new ArtefactFiles())->effects(self::ZORO)[0]->instructions()[0];

        return $instruction->node('condition') ?? self::fail('OP12-020 has its « si ».');
    }

    private static function holds(GameState $state): bool
    {
        return FieldGames::readers()->conditions->holds($state, 0, self::condition(), 's0-c00');
    }
}
