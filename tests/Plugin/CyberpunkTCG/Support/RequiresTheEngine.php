<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Support;

use App\Plugin\CyberpunkTCG\Native\NativeEngineClient;
use App\Plugin\CyberpunkTCG\Native\NativeEngineUnavailable;
use PHPUnit\Framework\Attributes\BeforeClass;
use Symfony\Component\HttpClient\HttpClient;

/**
 * A test that plays a Cyberpunk game asks the `engine` service: without it the class FAILS, saying how to start it —
 * never skipped, never green (cyberpunk E12/4.1).
 */
trait RequiresTheEngine
{
    #[BeforeClass]
    public static function requireTheEngine(): void
    {
        try {
            (new NativeEngineClient(HttpClient::create()))->health(attempts: 4);
        } catch (NativeEngineUnavailable $unavailable) {
            self::fail('This test plays on the Rust engine. ' . $unavailable->getMessage());
        }
    }
}
