<?php

declare(strict_types=1);

namespace App\Tests\Support\PhpUnit;

use PHPUnit\Event\Test\Finished;
use PHPUnit\Event\Test\FinishedSubscriber;

/**
 * Relève le pic d'un test avant que le suivant ne le remette à zéro (`MemoryRecorder::notePeak()`).
 */
final readonly class MemoryTestFinishedSubscriber implements FinishedSubscriber
{
    public function __construct(private MemoryRecorder $recorder)
    {
    }

    public function notify(Finished $event): void
    {
        $this->recorder->notePeak();
    }
}
