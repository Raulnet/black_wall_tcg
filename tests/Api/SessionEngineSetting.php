<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Plugin\CyberpunkTCG\Native\NativeEngineClient;
use App\Plugin\CyberpunkTCG\Native\NativeEngineUnavailable;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSessionMotor;
use PHPUnit\Framework\Assert;
use Symfony\Component\HttpClient\HttpClient;

/**
 * How a test sets the engine of the Cyberpunk sessions (cyberpunk E12/4.1): the environment variable, written BEFORE the
 * kernel boots, since a container reads it once.
 */
final class SessionEngineSetting
{
    private const string VARIABLE = 'CYBERPUNK_SESSION_ENGINE';

    public static function set(CyberpunkSessionMotor $motor): void
    {
        $_ENV[self::VARIABLE] = $_SERVER[self::VARIABLE] = $motor->value;
    }

    /** @return array{mixed, mixed} what {@see restore()} takes back */
    public static function read(): array
    {
        return [$_ENV[self::VARIABLE] ?? null, $_SERVER[self::VARIABLE] ?? null];
    }

    /** @param array{mixed, mixed} $was */
    public static function restore(array $was): void
    {
        [$_ENV[self::VARIABLE], $_SERVER[self::VARIABLE]] = $was;
    }

    /** A test of the Rust engine FAILS without its service — never skipped, never green. */
    public static function requireTheService(): void
    {
        try {
            (new NativeEngineClient(HttpClient::create()))->health(attempts: 4);
        } catch (NativeEngineUnavailable $unavailable) {
            Assert::fail('This test plays on the Rust engine. ' . $unavailable->getMessage());
        }
    }
}
