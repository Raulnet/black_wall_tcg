<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckImport;

use App\Plugin\Riftbound\Exception\InvalidDeckListException;

/**
 * Reads a deck list **as riftbound.gg exports it** — the format of the Utrecht top 8
 * (`docs/tasks/task-236-le-convertisseur-riftbound-gg-et-les-huit-listes-d-utrecht.md#entree-236`):
 *
 *     1 Viktor - Herald of the Arcane (OGN-265)
 *     3 Hidden Blade (OGN-213)
 *
 *     Side Board:
 *     1 Eclipse (UNL-063)
 *
 * A quantity, a printed name, a code **without** its `/total`, no section, and one possible
 * header. The name is kept only so a refusal can say which line it is about: resolution goes
 * through the code (`RiftboundDeckCardResolver::resolveByCode()`), which makes the reader
 * independent of the `Champion - Title` spelling the corpus writes `Champion, Title`.
 *
 * Pure — no corpus, no dependency. **Any other non-empty line is a refusal**, never skipped: a
 * swallowed line is a 39-card deck that still looks like a deck.
 */
final class RiftboundGgDeckListReader
{
    private const LINE = '/^(\d+)\s+(.+?)\s+\(([A-Z]+-\d+[a-z]?\*?)\)$/u';

    /** The single header the format prints, folded the way `RiftboundDeckListParser` folds its own. */
    private const SIDEBOARD_HEADER = 'sideboard';

    /**
     * @return list<array{line: int, quantity: int, name: string, code: string, side: bool}> in file order
     *
     * @throws InvalidDeckListException on an unknown header or a line that is not `<n> <name> (<code>)`
     */
    public function read(string $contents): array
    {
        $entries = [];
        $side = false;

        foreach (preg_split('/\R/', $contents) ?: [] as $index => $raw) {
            $line = trim($raw);
            if ($line === '') {
                continue;
            }

            if (str_ends_with($line, ':')) {
                $side = $this->header(substr($line, 0, -1), $index + 1);

                continue;
            }

            $entries[] = $this->entry($line, $index + 1, $side);
        }

        return $entries;
    }

    private function header(string $header, int $lineNumber): bool
    {
        if (strtolower(str_replace([' ', '_'], '', trim($header))) !== self::SIDEBOARD_HEADER) {
            throw new InvalidDeckListException(sprintf(
                'Unknown riftbound.gg header "%s" on line %d (the format knows only "Side Board:")',
                $header,
                $lineNumber,
            ));
        }

        return true;
    }

    /**
     * @return array{line: int, quantity: int, name: string, code: string, side: bool}
     */
    private function entry(string $line, int $lineNumber, bool $side): array
    {
        if (preg_match(self::LINE, $line, $matches) !== 1) {
            throw new InvalidDeckListException(sprintf(
                'Malformed riftbound.gg line "%s" on line %d, expected "<quantity> <card name> (<SET-NNN>)"',
                $line,
                $lineNumber,
            ));
        }

        return [
            'line' => $lineNumber,
            'quantity' => (int) $matches[1],
            'name' => $matches[2],
            'code' => $matches[3],
            'side' => $side,
        ];
    }
}
