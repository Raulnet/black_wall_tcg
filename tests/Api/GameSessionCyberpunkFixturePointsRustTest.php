<?php

declare(strict_types=1);

namespace App\Tests\Api;

/** [`GameSessionCyberpunkFixturePointsTest`](GameSessionCyberpunkFixturePointsTest.php) with the sessions on the Rust engine — cyberpunk E12/4.4. */
final class GameSessionCyberpunkFixturePointsRustTest extends GameSessionCyberpunkFixturePointsTest
{
    use SessionsPlayedByRust;
}
