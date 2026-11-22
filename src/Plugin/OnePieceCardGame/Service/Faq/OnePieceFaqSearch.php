<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\Faq;

/**
 * **The imported FAQ entries that answer a search** (one-piece E4/5.4, `onepiece:faq:show`): every criterion given
 * must hold — the card number exactly (`OP06-009`, case ignored), a text inside the question or the answer, a text
 * inside the category (both case-insensitive), the PDF by name. All PDFs together, in the order of their files, each
 * PDF's entries in the document's order.
 *
 * @phpstan-import-type FaqFile from OnePieceFaqShelf
 *
 * @phpstan-type FaqHit array{pdf: string, revision: string, entry: array<string, string|int>}
 */
final class OnePieceFaqSearch
{
    /**
     * @param array<string, FaqFile>                                                    $files
     * @param array{card?: ?string, search?: ?string, category?: ?string, pdf?: ?string} $criteria
     *
     * @return list<FaqHit>
     */
    public static function find(array $files, array $criteria): array
    {
        $hits = [];
        foreach ($files as $name => $file) {
            if (($criteria['pdf'] ?? null) !== null && $criteria['pdf'] !== $name) {
                continue;
            }
            foreach ($file['entries'] as $entry) {
                if (self::matches($entry, $criteria)) {
                    $hits[] = ['pdf' => $name, 'revision' => $file['revision'], 'entry' => $entry];
                }
            }
        }

        return $hits;
    }

    /**
     * @param array<string, string|int>                                                 $entry
     * @param array{card?: ?string, search?: ?string, category?: ?string, pdf?: ?string} $criteria
     */
    private static function matches(array $entry, array $criteria): bool
    {
        $card = $criteria['card'] ?? null;
        if ($card !== null && strcasecmp((string) ($entry['card'] ?? ''), $card) !== 0) {
            return false;
        }
        $search = $criteria['search'] ?? null;
        $text = ($entry['question'] ?? '') . "\n" . ($entry['answer'] ?? '');
        if ($search !== null && mb_stripos((string) $text, $search) === false) {
            return false;
        }
        $category = $criteria['category'] ?? null;

        return $category === null || mb_stripos((string) ($entry['category'] ?? ''), $category) !== false;
    }
}
