<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

/** What the Rust engine's `answer` route returned: the fact and the state it leaves, or the rule that refuses and why. */
final readonly class CyberpunkRustAnswered
{
    /** @param array<string, mixed> $fact */
    private function __construct(
        public ?CyberpunkStatePayload $state,
        public array $fact,
        public string $rule,
        public string $reason,
    ) {
    }

    /** @param array<string, mixed> $fact */
    public static function accepted(array $fact, CyberpunkStatePayload $state): self
    {
        return new self($state, $fact, '', '');
    }

    public static function refused(string $rule, string $reason): self
    {
        return new self(null, [], $rule, $reason);
    }
}
