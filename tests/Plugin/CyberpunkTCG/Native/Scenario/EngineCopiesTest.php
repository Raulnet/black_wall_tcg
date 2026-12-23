<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native\Scenario;

use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Native\Scenario\EngineCopies;
use PHPUnit\Framework\TestCase;

/** The tape hooks on copies of the engine, and only before the engine is loaded (cyberpunk E12/2.9). */
final class EngineCopiesTest extends TestCase
{
    public function test_an_engine_already_loaded_is_not_taped_in_silence(): void
    {
        self::assertTrue(class_exists(Referee::class));

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Referee is already loaded');
        (new EngineCopies(\dirname(__DIR__, 5), sys_get_temp_dir() . '/cyberpunk-engine-copies'))->serve();
    }
}
