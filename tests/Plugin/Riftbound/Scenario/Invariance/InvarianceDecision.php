<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Scenario\Invariance;

/**
 * Une décision du siège sous test, jouée une fois par {@see InvarianceHarness} (task 5.2) : l'action consignée,
 * le `decided_by` de sa ligne de journal, et — pour la partie de référence seulement — ce que le masque du siège a
 * montré de l'adversaire jusqu'à elle, avec l'état de la mise en place qui situe chaque carte dans son ordre déclaré.
 */
final readonly class InvarianceDecision
{
    /**
     * @param list<string>         $seen  les instances adverses que le masque du siège a montrées, jusqu'à la décision
     * @param array<string, mixed> $setUp l'état du snapshot 0 (après la mise en place, avant tout pas)
     */
    public function __construct(
        public string $action,
        public ?string $decidedBy,
        public array $seen = [],
        public array $setUp = [],
    ) {
    }

    public function sameAs(self $other): bool
    {
        return $this->action === $other->action && $this->decidedBy === $other->decidedBy;
    }

    public function describe(): string
    {
        return sprintf('"%s" (decided_by %s)', $this->action, $this->decidedBy ?? 'null');
    }
}
