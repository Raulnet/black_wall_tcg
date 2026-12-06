<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Build;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListHeading;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Deck\Legality\CyberpunkDeckPiles;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use App\Plugin\CyberpunkTCG\Service\DeckImport\CyberpunkDeckImportIssue;

/**
 * What {@see CyberpunkImportReview} says of a pasted list, before anything is written — cyberpunk E4/3.6.
 *
 * - `issues` — the importer's refusals (`CyberpunkDeckImporter::resolve()`, E4/3.2), each at its line, the missing
 *   title excepted: the deck open in the builder already has a name;
 * - `refusals` — what the builder's gestures would refuse (`CyberpunkDeckMutator::refuseMisplaced()`, E4/3.4) at a
 *   line the importer has not already refused — none on the lists of today, the importer refusing a Legend under
 *   `Sideboard` too since ADR 0566;
 * - `gaps` — the headings whose printed count is not the count read under them (E4/2.1), reported, never blocking;
 * - `lines` — what applying it would write, section by section.
 *
 * A list is APPLICABLE when it has neither issue nor refusal. `toArray()` is what the builder's API (E4/4.2) serves.
 */
final readonly class CyberpunkImportReviewResult
{
    /**
     * @param list<CyberpunkDeckImportIssue>                                            $issues
     * @param list<array{line: int, text: string, reason: string, rule: ?string, message: string}> $refusals
     * @param list<CyberpunkDeckListHeading>                                            $gaps
     * @param array<string, array{card: CardCyberpunk, section: string, quantity: int}> $lines
     */
    public function __construct(
        public ?string $name,
        public array $issues,
        public array $refusals,
        public array $gaps,
        public array $lines,
    ) {
    }

    public function isApplicable(): bool
    {
        return [] === $this->issues && [] === $this->refusals;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $sections = [];
        foreach (CyberpunkDeckSection::cases() as $section) {
            $lines = array_values(array_filter(
                $this->lines,
                static fn (array $line): bool => $line['section'] === $section->value,
            ));
            $sections[$section->value] = [
                'count' => array_sum(array_column($lines, 'quantity')),
                'lines' => array_map(static fn (array $line): array => [
                    'cardId' => (int) $line['card']->getId(),
                    'displayName' => (string) $line['card']->getName(),
                    'name' => CyberpunkDeckPiles::split((string) $line['card']->getName())[0],
                    'type' => $line['card']->getCardType(),
                    'quantity' => $line['quantity'],
                ], $lines),
            ];
        }

        return [
            'ok' => $this->isApplicable(),
            'name' => $this->name,
            'issues' => array_map(static fn (CyberpunkDeckImportIssue $issue): array => [
                ...$issue->toArray(),
                'message' => $issue->message(),
            ], $this->issues),
            'refusals' => $this->refusals,
            'gaps' => array_map(static fn (CyberpunkDeckListHeading $gap): array => [
                'line' => $gap->lineNumber,
                'heading' => $gap->heading,
                'announced' => $gap->announced,
                'read' => $gap->read,
            ], $this->gaps),
            'preview' => $sections,
        ];
    }
}
