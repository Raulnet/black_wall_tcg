<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native\Scenario;

use App\Plugin\CyberpunkTCG\Native\Scenario\EngineTape;
use PHPUnit\Event\Test\PreparationStarted;
use PHPUnit\Event\Test\PreparationStartedSubscriber;

/** A test begins, its `setUp()` included: what it does to the engine from here is its own. */
final readonly class TapeStarted implements PreparationStartedSubscriber
{
    public function __construct(private string $projectDir)
    {
    }

    public function notify(PreparationStarted $event): void
    {
        EngineTape::start($this->projectDir);
    }
}
