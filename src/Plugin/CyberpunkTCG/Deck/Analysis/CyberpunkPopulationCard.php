<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkColor;

/**
 * One CARD of a deck's analysis population — cyberpunk E5/2.1: its copies in its section, the characteristics the
 * KPIs read, and its CardAst compiled in memory (ADR 0584).
 *
 * A card, never a printing: `$cardId` is the source's card id (`CardCyberpunk::$sourceCardId`), the same on every
 * printing, and `$copies` sums the deck's lines that carry it. The characteristics are the card's, as printed:
 *
 * - `$cost` is the €$ to pay to play it (3.11.1), `null` when it prints none (the Legends without a cost);
 * - `$power` (3.17.1) and `$ram` (3.20.1) are `null` when the card prints none;
 * - `$sellTag` is whether it prints a Sell Tag (3.12.1, `CardCyberpunk::isEddiable()`);
 * - `$tags` are its printed classifications as the corpus spells them (`Arasaka`, 3.13), read by the interaction
 *   graph (cyberpunk E5/2.9) — empty when the caller does not read them.
 */
final readonly class CyberpunkPopulationCard
{
    /**
     * @param array<string, mixed> $ast  the card's CardAst, as `CyberpunkCardAstCompiler::compile()` returns it
     * @param list<string>         $tags
     */
    public function __construct(
        public string $cardId,
        public string $name,
        public int $copies,
        public string $type,
        public ?CyberpunkColor $color,
        public ?int $cost,
        public ?int $power,
        public ?int $ram,
        public bool $sellTag,
        public array $ast,
        public array $tags = [],
    ) {
    }

    /** The card-level `status` of its CardAst (`complete`, `partial`, `unparsed` or `empty`, the schema's closed list). */
    public function astStatus(): string
    {
        $status = $this->ast['status'] ?? null;

        return \is_string($status) ? $status : '?';
    }
}
