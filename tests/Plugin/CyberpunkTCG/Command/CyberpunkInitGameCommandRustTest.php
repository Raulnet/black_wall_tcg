<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Command;

use App\Tests\Api\SessionsPlayedByRust;

/** [`CyberpunkInitGameCommandTest`](CyberpunkInitGameCommandTest.php) with the sessions on the Rust engine — cyberpunk E12/4.1. */
final class CyberpunkInitGameCommandRustTest extends CyberpunkInitGameCommandTest
{
    use SessionsPlayedByRust;
}
