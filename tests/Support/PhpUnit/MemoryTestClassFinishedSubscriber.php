<?php

declare(strict_types=1);

namespace App\Tests\Support\PhpUnit;

use PHPUnit\Event\TestSuite\Finished;
use PHPUnit\Event\TestSuite\FinishedSubscriber;
use PHPUnit\Event\TestSuite\TestSuiteForTestClass;

/**
 * Une ligne à la fin de chaque CLASSE de test, après son `tearDownAfterClass`. Les suites d'un data provider
 * (`isForTestMethodWithDataProvider()`) et les suites nommées sont ignorées : elles se terminent à l'intérieur
 * d'une classe ou l'englobent, et une ligne pour elles ferait compter deux fois le même écart.
 */
final readonly class MemoryTestClassFinishedSubscriber implements FinishedSubscriber
{
    public function __construct(private MemoryRecorder $recorder)
    {
    }

    public function notify(Finished $event): void
    {
        $suite = $event->testSuite();

        if (!$suite instanceof TestSuiteForTestClass) {
            return;
        }

        $this->recorder->record('class', $suite->className(), $suite->count());
    }
}
