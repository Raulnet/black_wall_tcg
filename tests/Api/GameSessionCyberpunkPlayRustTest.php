<?php

declare(strict_types=1);

namespace App\Tests\Api;

/** [`GameSessionCyberpunkPlayTest`](GameSessionCyberpunkPlayTest.php) with the sessions on the Rust engine — cyberpunk E12/4.1. */
final class GameSessionCyberpunkPlayRustTest extends GameSessionCyberpunkPlayTest
{
    use SessionsPlayedByRust;
}
