<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Index;

/** **One family of the closed table `effect-families.json`** (one-piece E4/5.2): its id, its rule, its patterns. */
final readonly class EffectFamily
{
    /** @param list<FamilyMatcher> $matchers */
    public function __construct(public string $id, public ?string $rule, public array $matchers)
    {
    }

    /** @param array<string, mixed> $node */
    public function matches(array $node, string $kind): bool
    {
        foreach ($this->matchers as $matcher) {
            if ($matcher->matches($node, $kind)) {
                return true;
            }
        }

        return false;
    }
}
