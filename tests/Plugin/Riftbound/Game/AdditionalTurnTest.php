<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\EffectStep;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **735-738 — la file des tours** (task-150, ⚖️ n°4 option A, schéma 1.61, ADR 0084).
 *
 * `Boardgame` `#la-file-des-tours` : un tour inséré passe EN TÊTE, et la file porte le tour
 * régulier qu'il repousse, pour que l'alternance reparte juste.
 */
final class AdditionalTurnTest extends KernelTestCase
{
    /** **738, premier exemple, en Duel** — [A > A* > B] : un `Time Warp` de A donne A, A*, B, puis A. */
    public function test_one_additional_turn_for_the_turn_player(): void
    {
        $game = $this->board();
        $game->insertAdditionalTurn(0);

        self::assertSame([0, 1, 0, 1], $this->nextTurnPlayers($game, 4));
    }

    /** **738 — deux `Time Warp` font DEUX tours** : [A > A* > A* > B]. */
    public function test_two_additional_turns_queue_one_after_the_other(): void
    {
        $game = $this->board();
        $game->insertAdditionalTurn(0);
        $game->insertAdditionalTurn(0);

        self::assertSame([0, 0, 1, 0], $this->nextTurnPlayers($game, 4));
    }

    /**
     * **737 — le tour d'un AUTRE siège ne change pas l'ordre du tour** : un `Time Warp` du siège 1
     * joué pendant le tour du siège 0 donne [A > B* > B > A] — l'alternance repart du tour RÉGULIER
     * repoussé, et pas du propriétaire du tour inséré.
     */
    public function test_an_additional_turn_for_the_other_seat_keeps_the_turn_order(): void
    {
        $game = $this->board();
        $game->insertAdditionalTurn(1);

        self::assertSame([1, 1, 0, 1], $this->nextTurnPlayers($game, 4));
    }

    /**
     * **738, second exemple, en Duel** — la seconde insertion passe DEVANT la première : B* d'abord
     * inséré, puis A* ; la file est [A* > B* > B].
     */
    public function test_a_later_insertion_goes_first(): void
    {
        $game = $this->board();
        $game->insertAdditionalTurn(1);
        $game->insertAdditionalTurn(0);

        self::assertSame([0, 1, 1, 0], $this->nextTurnPlayers($game, 4));
    }

    /** **735 — l'effet insère le tour pour le siège qui ACCOMPLIT** (412.1). */
    public function test_the_effect_inserts_a_turn_for_the_controller(): void
    {
        $game = $this->board();
        $executor = static::getContainer()->get(EffectExecutor::class);
        \assert($executor instanceof EffectExecutor);

        $executor->execute($game, 0, new CompiledEffect([new EffectStep(ExecutableEffect::TakeAdditionalTurn)]));

        self::assertSame([0, 1], $game->turnQueue());
    }

    /** **Schéma 1.61** — la file voyage, un payload 1.60 se lit « aucun tour inséré », un siège faux LÈVE. */
    public function test_the_queue_round_trips_and_reads_exactly(): void
    {
        $game = $this->board();
        $game->insertAdditionalTurn(1);
        $payload = json_decode((string) json_encode($game), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame(Boardgame::SCHEMA_VERSION, $payload['schemaVersion'], '1.61 et au-delà');
        self::assertSame([1, 1], Boardgame::fromArray($payload)->turnQueue());

        unset($payload['turnQueue']);
        self::assertSame([], Boardgame::fromArray($payload)->turnQueue(), '1.60 — aucun tour n’a été inséré');

        $payload['turnQueue'] = [2];
        $this->expectException(\InvalidArgumentException::class);
        Boardgame::fromArray($payload);
    }

    private function board(): Boardgame
    {
        return Boardgame::newDuel('m-150-turns', 'Alice', 'Bo', rngSeed: 150, firstPlayerIndex: 0);
    }

    /** @return list<int> */
    private function nextTurnPlayers(Boardgame $game, int $count): array
    {
        $seats = [];

        for ($i = 0; $i < $count; ++$i) {
            $game->advanceToNextTurn();
            $seats[] = $game->turnPlayerIndex();
        }

        return $seats;
    }
}
