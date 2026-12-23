<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native\Scenario;

use App\Plugin\CyberpunkTCG\Native\Scenario\EngineCopies;
use PHPUnit\Runner\Extension\Extension;
use PHPUnit\Runner\Extension\Facade;
use PHPUnit\Runner\Extension\ParameterCollection;
use PHPUnit\TextUI\Configuration\Configuration;

/**
 * The tests of the engine played with the tape on (cyberpunk E12/2.9): `cyberpunk:scenario:export` hands this extension
 * to PHPUnit by `--extension`; `phpunit.dist.xml` does not name it, so no other run knows it.
 *
 * PHPUnit starts its extensions before it loads a test class: the copies of the engine ({@see EngineCopies}) are served
 * before any of its classes is asked for.
 */
final class TapeExtension implements Extension
{
    public const string OUTPUT = 'CYBERPUNK_SCENARIO_TAPE';

    public function bootstrap(Configuration $configuration, Facade $facade, ParameterCollection $parameters): void
    {
        $output = getenv(self::OUTPUT);
        if (false === $output || '' === $output) {
            throw new \RuntimeException(self::OUTPUT . ' names the file the tape is written to.');
        }
        $projectDir = \dirname(__DIR__, 5);
        (new EngineCopies($projectDir, \dirname($output) . '/engine'))->serve();
        file_put_contents($output, '');
        $facade->registerSubscribers(new TapeStarted($projectDir), new TapeStopped($output));
    }
}
