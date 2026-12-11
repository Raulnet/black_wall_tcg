<?php

declare(strict_types=1);

namespace App\Tests\Core\Campaign;

use App\Core\Campaign\Service\CorePerformanceMeter;
use PHPUnit\Framework\TestCase;

final class CorePerformanceMeterTest extends TestCase
{
    public function testStartStopReturnsElapsedAndMemory(): void
    {
        $meter = new CorePerformanceMeter();
        $meter->start();
        usleep(1000); // 1ms
        $result = $meter->stop();

        self::assertGreaterThan(0, $result['elapsed_seconds']);
        self::assertGreaterThan(0, $result['peak_memory_mb']);
    }

    public function testStopBeforeStartThrows(): void
    {
        $meter = new CorePerformanceMeter();
        $this->expectException(\RuntimeException::class);
        $meter->stop();
    }
}
