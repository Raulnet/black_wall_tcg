<?php

declare(strict_types=1);

namespace App\Tests\Support\PhpUnit;

use PHPUnit\Event\Test\BeforeFirstTestMethodFinished;
use PHPUnit\Event\Test\BeforeFirstTestMethodFinishedSubscriber;

/**
 * Relève le pic d'un `setUpBeforeClass` : sans lui, ce qu'une classe construit avant son premier test serait
 * effacé par la remise à zéro de `Test\Prepared` sans avoir été lu.
 */
final readonly class MemoryBeforeFirstTestMethodFinishedSubscriber implements BeforeFirstTestMethodFinishedSubscriber
{
    public function __construct(private MemoryRecorder $recorder)
    {
    }

    public function notify(BeforeFirstTestMethodFinished $event): void
    {
        $this->recorder->notePeak();
    }
}
