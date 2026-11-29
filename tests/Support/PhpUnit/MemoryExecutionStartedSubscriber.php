<?php

declare(strict_types=1);

namespace App\Tests\Support\PhpUnit;

use PHPUnit\Event\TestRunner\ExecutionStarted;
use PHPUnit\Event\TestRunner\ExecutionStartedSubscriber;

/**
 * La mémoire AVANT le premier test : la suite est construite, ses data providers matérialisés.
 */
final readonly class MemoryExecutionStartedSubscriber implements ExecutionStartedSubscriber
{
    public function __construct(private MemoryRecorder $recorder)
    {
    }

    public function notify(ExecutionStarted $event): void
    {
        $this->recorder->record('execution_started', '-', $event->testSuite()->count());
    }
}
