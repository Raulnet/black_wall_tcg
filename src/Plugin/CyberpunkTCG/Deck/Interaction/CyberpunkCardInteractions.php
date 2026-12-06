<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction;

/**
 * What one card asks for, what it provides and what its CardAst does not let the index read — cyberpunk E5/2.9.
 * One demand per key, side and printed form; one provision per key, origin and form.
 */
final readonly class CyberpunkCardInteractions
{
    /**
     * @param list<CyberpunkInteractionDemand>    $demands
     * @param list<CyberpunkInteractionProvision> $provisions
     * @param list<CyberpunkInteractionUnread>    $unread
     */
    public function __construct(
        public string $cardId,
        public string $name,
        public array $demands,
        public array $provisions,
        public array $unread,
    ) {
    }

    /** @return list<CyberpunkInteractionDemand> the demands of this key */
    public function demandsOf(string $key): array
    {
        return array_values(array_filter(
            $this->demands,
            static fn (CyberpunkInteractionDemand $demand): bool => $demand->key === $key,
        ));
    }

    /** @return list<CyberpunkInteractionProvision> the provisions of this key, to the rival's or not */
    public function provisionsOf(string $key, bool $toRival = false): array
    {
        return array_values(array_filter(
            $this->provisions,
            static fn (CyberpunkInteractionProvision $p): bool => $p->key === $key && $p->toRival === $toRival,
        ));
    }
}
