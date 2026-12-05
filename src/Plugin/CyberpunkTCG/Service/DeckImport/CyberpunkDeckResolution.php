<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\DeckImport;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListLine;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;

/**
 * A parsed list resolved against the corpus, before anything is written — cyberpunk E4/3.2, opened by E4/3.6
 * ({@see CyberpunkDeckImporter::resolve()}).
 *
 * `$issues` are the importer's refusals, in its order; `$cards` the resolver's answer (every match per lower-cased
 * name); `$lines` the composition the list asks for, keyed `cardId|section`, the same card on two lines of one section
 * added up — EMPTY when a name is unknown, ambiguous or misplaced, since no composition can be written then.
 */
final readonly class CyberpunkDeckResolution
{
    /**
     * @param list<CyberpunkDeckImportIssue>                                          $issues
     * @param array<string, list<CardCyberpunk>>                                      $cards
     * @param array<string, array{card: CardCyberpunk, section: string, quantity: int}> $lines
     */
    public function __construct(public array $issues, public array $cards, public array $lines)
    {
    }

    /** The one card a list line names; null when the name is unknown or ambiguous. */
    public function cardOf(CyberpunkDeckListLine $line): ?CardCyberpunk
    {
        $matches = $this->cards[CyberpunkDeckCardResolver::key($line->displayName())] ?? [];

        return 1 === \count($matches) ? $matches[0] : null;
    }
}
