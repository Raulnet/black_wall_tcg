<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\DeckImport;

use App\Core\Deck\Entity\Deck;

/**
 * The answer of {@see CyberpunkDeckImporter} for one list — cyberpunk E4/3.2: the deck written, or the issues that
 * refused the list whole. `$deck` is null exactly when the list is refused.
 */
final readonly class CyberpunkDeckImportResult
{
    /** @param list<CyberpunkDeckImportIssue> $issues */
    private function __construct(
        public ?string $name,
        public CyberpunkDeckImportOutcome $outcome,
        public ?Deck $deck,
        public array $issues,
    ) {
    }

    public static function of(Deck $deck, CyberpunkDeckImportOutcome $outcome): self
    {
        return new self((string) $deck->getName(), $outcome, $deck, []);
    }

    /** @param list<CyberpunkDeckImportIssue> $issues */
    public static function refused(?string $name, array $issues): self
    {
        return new self($name, CyberpunkDeckImportOutcome::Refused, null, $issues);
    }

    /** @return array{name: ?string, outcome: string, issues: list<array<string, int|string>>} */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'outcome' => $this->outcome->value,
            'issues' => array_map(
                static fn (CyberpunkDeckImportIssue $issue): array => $issue->toArray(),
                $this->issues,
            ),
        ];
    }
}
