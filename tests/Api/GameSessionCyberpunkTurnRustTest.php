<?php

declare(strict_types=1);

namespace App\Tests\Api;

/** [`GameSessionCyberpunkTurnTest`](GameSessionCyberpunkTurnTest.php) with the sessions on the Rust engine — cyberpunk E12/4.1. */
final class GameSessionCyberpunkTurnRustTest extends GameSessionCyberpunkTurnTest
{
    use SessionsPlayedByRust;
}
