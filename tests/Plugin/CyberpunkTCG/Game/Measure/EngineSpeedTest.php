<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Measure;

use App\Plugin\CyberpunkTCG\Game\Measure\EngineSpeed;
use App\Plugin\CyberpunkTCG\Game\Measure\GameMeasure;
use App\Tests\Plugin\CyberpunkTCG\Game\Card\Corpus;
use App\Tests\Plugin\CyberpunkTCG\Game\Engine\Setups;
use PHPUnit\Framework\TestCase;

/**
 * The speed of the engine — cyberpunk E8/5.3: a pass times the game the measure plays, the same facts and the same
 * steps, never another one; a duration is asserted only to exist, a number of the machine.
 */
final class EngineSpeedTest extends TestCase
{
    private const int SEED = 2026;

    public function test_a_pass_times_the_game_the_measure_plays(): void
    {
        $origin = Setups::origin('gig_control_ggy.txt', 'hanako_control_bbg.txt', self::SEED);
        $measured = (new GameMeasure(Corpus::cards()))->measure('gig_control_ggy', 'hanako_control_bbg', $origin);

        $pass = (new EngineSpeed(Corpus::cards()))->pass([$origin, $origin]);

        self::assertSame(2, $pass->games);
        self::assertSame(2 * $measured->facts, $pass->facts, 'the same facts, twice');
        self::assertSame(2 * array_sum($measured->steps), $pass->steps, 'the same steps, twice');
        self::assertGreaterThan(0, $pass->setupNs);
        self::assertGreaterThan($pass->setupNs, $pass->gameNs, 'a whole game holds its setup');
        self::assertGreaterThan(0, $pass->replayNs);
        self::assertSame($pass->gameNs / 1e6 / 2, $pass->perGame($pass->gameNs));
        self::assertSame(2 / ($pass->gameNs / 1e9), $pass->gamesPerSecond());
    }

    public function test_a_game_that_does_not_end_within_its_bound_throws_naming_its_seed(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Seed 2026: no end after 3 turns.');

        (new EngineSpeed(Corpus::cards(), null, 3))->pass([
            Setups::origin('gig_control_ggy.txt', 'hanako_control_bbg.txt', self::SEED),
        ]);
    }
}
