<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native;

/** What the Rust service answered: its status and its body, byte for byte (cyberpunk E11/1.6). */
final readonly class NativeEngineReply
{
    public function __construct(public int $status, public string $body)
    {
    }
}
