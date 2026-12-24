<?php

declare(strict_types=1);

namespace App\Tests\Api;

/** [`GameSessionCyberpunkEffectsTest`](GameSessionCyberpunkEffectsTest.php) with the sessions on the Rust engine — cyberpunk E12/4.1. */
final class GameSessionCyberpunkEffectsRustTest extends GameSessionCyberpunkEffectsTest
{
    use SessionsPlayedByRust;
}
