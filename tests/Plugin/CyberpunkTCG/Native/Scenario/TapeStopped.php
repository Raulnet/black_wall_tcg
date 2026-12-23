<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native\Scenario;

use App\Plugin\CyberpunkTCG\Native\Scenario\EngineTape;
use PHPUnit\Event\Code\TestMethod;
use PHPUnit\Event\Test\Finished;
use PHPUnit\Event\Test\FinishedSubscriber;

/** A test is over: its cases, one JSON line per test, in the order the tests run. */
final readonly class TapeStopped implements FinishedSubscriber
{
    private const string TESTS = 'App\\Tests\\Plugin\\CyberpunkTCG\\Game\\';

    public function __construct(private string $output)
    {
    }

    public function notify(Finished $event): void
    {
        $test = $event->test();
        if (!$test instanceof TestMethod || !str_starts_with($test->className(), self::TESTS)) {
            throw new \LogicException(sprintf('%s is not a test of the engine.', $test->id()));
        }
        $data = $test->testData();
        $line = [
            'test' => str_replace('\\', '/', substr($test->className(), \strlen(self::TESTS))),
            'method' => $test->methodName(),
            'data' => $data->hasDataFromDataProvider() ? (string) $data->dataFromDataProvider()->dataSetName() : null,
            ...EngineTape::stop(),
        ];
        file_put_contents($this->output, json_encode($line, \JSON_THROW_ON_ERROR) . "\n", \FILE_APPEND);
    }
}
