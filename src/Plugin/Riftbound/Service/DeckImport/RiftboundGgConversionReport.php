<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckImport;

/**
 * What `RiftboundGgDeckListConverter` made of one riftbound.gg list (task-236, T2).
 *
 * Three answers that do not mean the same thing, and none of them an exception:
 *
 * - `text` — the list in the repository's format, **empty when anything was refused**: a list
 *   converted around a refusal would be a deck nobody wrote;
 * - `refusals` — every line that could not be converted, with its reason, all of them and not the
 *   first (the stance of `RiftboundImportReview`); `line` is null for a refusal about the whole
 *   list (no legend, no single champion);
 * - `notes` — a printing resolved by code that is not the one the name resolves to: information,
 *   not a defect, the stance of `RiftboundDeckImportReport::$printingsChanged`. The output names
 *   the card, so the import keeps the name's printing (132.1, 132.3).
 */
final readonly class RiftboundGgConversionReport
{
    /**
     * @param list<array{line: ?int, reason: string}>                          $refusals
     * @param list<array{line: int, code: string, name: string, printing: string}> $notes
     * @param array<string, int>                                                $counts section id => copies
     */
    public function __construct(
        public string $text,
        public array $refusals,
        public array $notes,
        public array $counts,
    ) {
    }

    public function isRefused(): bool
    {
        return $this->refusals !== [];
    }
}
