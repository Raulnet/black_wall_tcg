<?php

declare(strict_types=1);

namespace App\Tests\Api;

/** [`GameSessionCyberpunkTest`](GameSessionCyberpunkTest.php) with the sessions on the Rust engine — cyberpunk E12/4.1. */
final class GameSessionCyberpunkRustTest extends GameSessionCyberpunkTest
{
    use SessionsPlayedByRust;
}
