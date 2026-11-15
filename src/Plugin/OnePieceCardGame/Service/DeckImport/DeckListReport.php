<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\DeckImport;

/**
 * Everything {@see OnePieceDeckListParser} did not read as written, in the order of the file — one-piece E2/2.1.
 *
 * A refusal is a line that carries no card; a merge is a line read and added to an earlier one. Both are reported,
 * never guessed away: an empty report is the only proof that the list was read as written.
 */
final readonly class DeckListReport
{
    /**
     * @param list<DeckListIssue> $issues in line order
     */
    public function __construct(public array $issues)
    {
    }

    public function isEmpty(): bool
    {
        return [] === $this->issues;
    }

    /**
     * @return list<DeckListIssue>
     */
    public function refusals(): array
    {
        return array_values(array_filter(
            $this->issues,
            static fn (DeckListIssue $issue): bool => $issue->kind->isRefusal(),
        ));
    }

    /**
     * @return list<DeckListIssue>
     */
    public function of(DeckListIssueKind $kind): array
    {
        return array_values(array_filter(
            $this->issues,
            static fn (DeckListIssue $issue): bool => $issue->kind === $kind,
        ));
    }

    /**
     * @return list<array{line: int, kind: string, text: string}>
     */
    public function toArray(): array
    {
        return array_map(static fn (DeckListIssue $issue): array => $issue->toArray(), $this->issues);
    }
}
