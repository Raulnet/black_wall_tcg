<?php

declare(strict_types=1);

namespace App\Tests\Api;

/** [`GameSessionCyberpunkFixtureTest`](GameSessionCyberpunkFixtureTest.php) with the sessions on the Rust engine — cyberpunk E12/4.4. */
final class GameSessionCyberpunkFixtureRustTest extends GameSessionCyberpunkFixtureTest
{
    use SessionsPlayedByRust;
}
