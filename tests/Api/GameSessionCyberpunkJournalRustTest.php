<?php

declare(strict_types=1);

namespace App\Tests\Api;

/** [`GameSessionCyberpunkJournalTest`](GameSessionCyberpunkJournalTest.php) with the sessions on the Rust engine — cyberpunk E12/5.1. */
final class GameSessionCyberpunkJournalRustTest extends GameSessionCyberpunkJournalTest
{
    use SessionsPlayedByRust;
}
