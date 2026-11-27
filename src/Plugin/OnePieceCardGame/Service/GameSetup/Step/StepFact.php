<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Core\Session\Entity\SessionDecision;

/**
 * What the journal line of a rank says of its fact (`session_decisions`, `OnePieceDecisionRow`): its kind, its seat,
 * its option — the third of the three readings a step's moves are a function of (one-piece E5/4.6) — and the cards it
 * designates, by identity, in its order: what an answer to an effect chose (one-piece E5/4.23).
 */
final readonly class StepFact
{
    /** @param list<string> $cards */
    public function __construct(
        public string $kind,
        public int $seat,
        public ?string $option = null,
        public array $cards = [],
    ) {
    }

    public static function of(SessionDecision $row): self
    {
        $fact = $row->getDetail()['fact'] ?? [];
        $option = is_array($fact) && is_string($fact['option'] ?? null) ? $fact['option'] : null;
        $cards = is_array($fact) && is_array($fact['cards'] ?? null) ? $fact['cards'] : [];

        return new self($row->getKind(), $row->getSeatIndex(), $option, array_values(array_map('strval', $cards)));
    }
}
