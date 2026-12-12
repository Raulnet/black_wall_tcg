<?php

declare(strict_types=1);

namespace App\Tests\Core\Campaign;

use App\Core\Campaign\PairResult;
use App\Core\Campaign\Service\CoreCampaignAggregator;
use PHPUnit\Framework\TestCase;

final class CoreCampaignAggregatorTest extends TestCase
{
    private CoreCampaignAggregator $aggregator;

    protected function setUp(): void
    {
        $this->aggregator = new CoreCampaignAggregator();
    }

    public function testAggregateWeightedWinrate(): void
    {
        $results = [
            new PairResult('lux', 'garen', 20, 10, 20/30, 1.5, 0.67),
            new PairResult('lee_sin', 'garen', 21, 9, 21/30, 1.5, 0.67),
        ];
        $report = $this->aggregator->aggregate($results, 40.0, 128);

        self::assertSame(41/60, $report->winrate);
        self::assertSame(60 / 40.0, $report->gamesPerSecond);
        self::assertSame(128, $report->peakMemoryMb);
        self::assertSame(40.0, $report->elapsedSeconds);
        self::assertCount(2, $report->pairs);
    }

    public function testStdDevZeroForIdenticalWinrates(): void
    {
        $results = [
            new PairResult('a', 'b', 15, 15, 0.5, 1.0, 1.0),
            new PairResult('c', 'd', 15, 15, 0.5, 1.0, 1.0),
        ];
        $report = $this->aggregator->aggregate($results, 30.0, 64);
        self::assertSame(0.0, $report->stdDev);
    }

    public function testEmptyResults(): void
    {
        $report = $this->aggregator->aggregate([], 0.0, 0);
        self::assertSame(0.0, $report->winrate);
        self::assertSame(0.0, $report->gamesPerSecond);
        self::assertSame(0.0, $report->stdDev);
    }
}
