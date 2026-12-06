<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Interaction;

use App\Plugin\OnePieceCardGame\Kpi\OnePieceCompiledKnowledge;

/**
 * What one card NUMBER asks for, what it provides and what its CardAst does not let the index read — one-piece E8/2.1.
 *
 * `$state` is the card's state in the compiler's ledger: a card `partial` or `unread` (or without artifact) is OUTSIDE
 * the index — no demand, no provision —, said so as the KPI say it (`kpi-effect.md#lecture`).
 */
final readonly class OnePieceCardInteractions
{
    /**
     * @param list<OnePieceInteractionDemand>    $demands
     * @param list<OnePieceInteractionProvision> $provisions
     * @param list<OnePieceInteractionUnread>    $unread
     */
    public function __construct(
        public string $number,
        public string $state,
        public array $demands = [],
        public array $provisions = [],
        public array $unread = [],
    ) {
    }

    public static function outside(string $number, string $state): self
    {
        return new self($number, $state);
    }

    /** Whether the compiler read the card whole, so that the index read it. */
    public function isRead(): bool
    {
        return \in_array($this->state, OnePieceCompiledKnowledge::READ_STATES, true);
    }

    /** @return list<OnePieceInteractionDemand> the demands of this form, on this side when one is given */
    public function demandsOf(string $form, ?OnePieceInteractionSide $side = null): array
    {
        return array_values(array_filter(
            $this->demands,
            static fn (OnePieceInteractionDemand $d): bool => $d->form === $form
                && (null === $side || $d->side === $side),
        ));
    }

    /** @return list<OnePieceInteractionProvision> the provisions of this form, by this origin when one is given */
    public function provisionsOf(string $form, ?string $by = null): array
    {
        return array_values(array_filter(
            $this->provisions,
            static fn (OnePieceInteractionProvision $p): bool => $p->form === $form
                && (null === $by || $p->by === $by),
        ));
    }
}
