<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\OptionalCost;

/**
 * **414 / 432 — ce qu'une politique lit d'un « *you may draw N* » optionnel** (task-232) : combien la pioche
 * demande, et combien le Main Deck du siège qui pioche porte AU MOMENT de la réponse. Deux nombres, aucun plateau
 * (ADR 0065 : la décision lit une vue).
 */
final readonly class OptionalDrawView
{
    public function __construct(
        /** 414.1 — les cartes que le pas fait piocher. */
        public int $amount,
        /** 414.4 — les cartes du Main Deck du siège qui pioche, maintenant. */
        public int $mainDeckSize,
    ) {
        if ($amount < 1 || $mainDeckSize < 0) {
            throw new \LogicException('Rule 414.1: an optional draw takes at least one card from a deck of zero or more.');
        }
    }

    /** 414.4.b / 432.1.a — la pioche demande plus que le Main Deck n'en porte : elle ferait un Burn Out. */
    public function burnsOut(): bool
    {
        return $this->amount > $this->mainDeckSize;
    }
}
