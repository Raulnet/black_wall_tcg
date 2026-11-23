<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\EachActor;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;
use App\Plugin\OnePieceCardGame\Game\State\StateResolution;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche E5/3.6.28, point 4 — `Instruction.eachActor` on the REAL artefact of OP05-058: « Then, you and your opponent
 * trash cards from your hands until you each have 5 cards in your hands ». The effect as a whole stays skipped by its
 * FIRST instruction (« Place all Characters with a cost of 3 or less at the bottom of the owner's deck »: several
 * cards ranged in their owners' decks, a gap of its own), so the resolution is brought to its SECOND instruction, as
 * the executor stands there once the first is applied.
 */
final class EachActorTest extends TestCase
{
    private const string WASTE = 'OP05-058';

    /**
     * The FAQ (`qa_op05`): the player whose turn it is trashes first, then the opponent — each from their own hand,
     * down to 5; « your » is each performer's own.
     */
    public function test_each_player_trashes_from_their_own_hand_the_turn_player_first(): void
    {
        $game = self::atSecondInstruction(8, 7);
        self::assertSame([RequestKind::Target, 0], [$game->state->pending?->kind, $game->state->pending?->seat]);
        $first = ResolveGames::answer($game, ResolveGames::ids($game)[0]);
        self::assertSame(5, $first->state->seat(0)->zone(ZoneKind::Hand)->count());
        self::assertSame(7, $first->state->seat(1)->zone(ZoneKind::Hand)->count());

        self::assertSame([RequestKind::Target, 1], [$first->state->pending?->kind, $first->state->pending?->seat]);
        $second = ResolveGames::answer($first, ResolveGames::ids($first)[0]);
        self::assertSame(5, $second->state->seat(1)->zone(ZoneKind::Hand)->count());
        self::assertSame(5, $second->state->seat(0)->zone(ZoneKind::Hand)->count());
        self::assertNull($second->state->resolution->current);
        self::assertSame(
            SetupGames::bytes($second->state),
            SetupGames::bytes(SetupGames::referee()->replay($second->log)),
        );
    }

    /** A hand of 5 or fewer trashes nothing (1.3.2): the other player alone is asked. */
    public function test_a_hand_already_at_five_trashes_nothing(): void
    {
        $game = self::atSecondInstruction(4, 6);
        self::assertSame([RequestKind::Target, 1], [$game->state->pending?->kind, $game->state->pending?->seat]);
        $done = ResolveGames::answer($game, ResolveGames::ids($game)[0]);

        self::assertSame([4, 5], [$done->state->seat(0)->zone(ZoneKind::Hand)->count(),
            $done->state->seat(1)->zone(ZoneKind::Hand)->count()]);
    }

    /** The instruction is read; the effect shows the gap of its first instruction, and nothing of the two actors. */
    public function test_the_two_actors_are_no_gap(): void
    {
        $instruction = (new ArtefactFiles())->effects(self::WASTE)[0]->instructions()[1];
        self::assertTrue(EachActor::handles($instruction));
        self::assertNull(EachActor::gap($instruction));

        $remainders = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles())->card(self::WASTE)->remainders;
        self::assertSame('t0.i0.target', $remainders[0]->node);
    }

    /** Turn 5, seat 0's OP05-058 resolving at its second instruction, the hands of `$hand0` and `$hand1` cards. */
    private static function atSecondInstruction(int $hand0, int $hand1): LiveGame
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        $game = self::hand($game, 0, $hand0);
        $game = self::hand($game, 1, $hand1);
        $event = $game->state->seat(0)->zone(ZoneKind::Trash)->cards[0]->id;
        $game = PlayGames::arranged($game, 0, static function (array $data): array {
            $data['zones']['trash'][0]['card'] = self::WASTE;

            return $data;
        });
        $queued = new QueuedEffect(0, $event, self::WASTE, 't0', 'main');
        $state = StateResolution::replaced(
            $game->state->withPending(null),
            $game->state->resolution->resolving(new ResolvingEffect($queued, 1)),
        );

        return SetupGames::referee()->start(GameState::fromArray($state->toArray()));
    }

    /** `$seat`'s hand of exactly `$count` cards, the trash holding at least one: through the JSON form. */
    private static function hand(LiveGame $game, int $seat, int $count): LiveGame
    {
        return PlayGames::arranged($game, $seat, static function (array $data) use ($count): array {
            while (count($data['zones']['hand']) < $count) {
                $data['zones']['hand'][] = array_shift($data['zones']['deck']);
            }
            while (count($data['zones']['hand']) > $count) {
                $data['zones']['deck'][] = array_pop($data['zones']['hand']);
            }
            if ([] === $data['zones']['trash']) {
                $card = array_shift($data['zones']['deck']);
                $data['zones']['trash'][] = $card;
            }

            return $data;
        });
    }
}
