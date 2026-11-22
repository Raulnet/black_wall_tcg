<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\BattleStep;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\FieldGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.18 — `[On Block]` (7.1.2.2, 10.2.15.1, `Battle/BattleEffects::whenBlocking()`), on a REAL card: OP05-036
 * « [Blocker] / [On Block] Rest up to 1 of your opponent's Characters with a cost of 4 or less ». It opens when the
 * card blocks, the Block step waits for it (`State/Battle#bloque`), then the battle goes on.
 */
final class OnBlockTest extends TestCase
{
    private const string BLOCKER = 'OP05-036';
    private const string YAMATO = 'OP17-074'; // cost 3

    public function test_it_opens_when_the_card_blocks_and_the_step_waits_for_it(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $mine] = FieldGames::place($game, 0, self::YAMATO);
        [$game, $blocker] = FieldGames::place($game, 1, self::BLOCKER);
        $game = BattleGames::withoutCounters($game, 1);
        $declared = PlayGames::answer($game, 'declare_attack:s0-c00');
        $asked = BattleGames::leaderActionDeclined(PlayGames::answer($declared, 'attack_target:s1-c00'));
        self::assertSame(RequestKind::Block, $asked->state->pending?->kind);

        $blocked = PlayGames::answer($asked, 'block:' . $blocker);

        self::assertSame([RequestKind::Target, 1], [$blocked->state->pending?->kind, $blocked->state->pending?->seat]);
        self::assertSame([BattleStep::Block, $blocker, true], [$blocked->state->battle?->step,
            $blocked->state->battle?->target, $blocked->state->battle?->blocked]);
        self::assertContains('choose_target:' . $mine, PlayGames::ids($blocked));
        $bytes = SetupGames::bytes($blocked->state);
        self::assertSame($bytes, SetupGames::bytes(GameState::fromArray($blocked->state->toArray())));

        $rested = PlayGames::answer($blocked, 'choose_target:' . $mine);

        self::assertSame(Orientation::Rested, self::orientation($rested->state, $mine));
        self::assertNotSame(BattleStep::Block, $rested->state->battle?->step, 'the step handed over');
        self::assertFalse((bool) $rested->state->battle?->blocked);
        $replayed = SetupGames::referee()->replay($rested->log);
        self::assertSame(SetupGames::bytes($rested->state), SetupGames::bytes($replayed));
    }

    public function test_the_cards_are_whole(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());

        foreach ([self::BLOCKER, 'EB04-053', 'OP01-014', 'OP01-078'] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    private static function orientation(GameState $state, string $card): ?Orientation
    {
        foreach ($state->seat(0)->zone(ZoneKind::Character)->cards as $instance) {
            if ($instance->id === $card) {
                return $instance->orientation;
            }
        }
        self::fail($card);
    }
}
