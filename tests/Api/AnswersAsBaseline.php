<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkRustEngine;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkRustReader;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkStatePayload;
use App\Tests\Plugin\CyberpunkTCG\Support\SeatSight;

/**
 * A human seat of a Cyberpunk game answering as the CPU `baseline` would (cyberpunk E8/4.6): the engine decides on the
 * state stored, and the action is sent as the seat is OFFERED it — a card it does not see named by its place.
 */
trait AnswersAsBaseline
{
    /** @param list<array<string, mixed>> $offered the `legalActions` the seat was served */
    private static function baseline(GameSnapshot $snapshot, int $seat, array $offered): string
    {
        $engine = self::getContainer()->get(CyberpunkRustEngine::class);
        \assert($engine instanceof CyberpunkRustEngine);
        $decided = $engine->decide(CyberpunkStatePayload::of($snapshot), $seat, 'baseline')['actionId'];
        $action = self::sight($snapshot, $seat)->action($decided);
        self::assertContains($action, array_column($offered, 'id'), 'the action decided is one the seat is offered');

        return $action;
    }

    private static function sight(GameSnapshot $snapshot, int $seat): SeatSight
    {
        $reader = self::getContainer()->get(CyberpunkRustReader::class);
        \assert($reader instanceof CyberpunkRustReader);

        return SeatSight::in($snapshot, $seat, $reader);
    }
}
