<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native;

/**
 * What the Rust service answered (cyberpunk E11/1.6): its status, its body byte for byte, and beside it the durations it
 * announced (E11/4.4, `native/core/CONTRACT.md#durees`), in nanoseconds by name — none when it announced none.
 */
final readonly class NativeEngineReply
{
    /** @param array<string, int> $timings */
    public function __construct(public int $status, public string $body, public array $timings = [])
    {
    }
}
