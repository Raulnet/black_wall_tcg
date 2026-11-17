<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Fact;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\ArrayReader;

/**
 * What a fact cost (ADR 0224) — three parts, each in the form its rule makes sufficient.
 *
 * <a id="forme"></a>
 * - **`rest`, a NUMBER**: the active DON!! of the cost area rested to pay (2.7.2, 2.7.3, 8.3.1.5). They are
 *   interchangeable (3.9.2), so which ones is not part of the game; the applier rests the first active ones in
 *   identity order, which makes a replay byte-identical. The buffer engaged specific DON!! for the screen; the fact
 *   forgets which, on purpose.
 * - **`return`, an ORIGIN per DON!!** for `DON!! −X` (8.3.1.6, 10.2.10.1): the player chooses among the cost area and
 *   the DON!! given to the Leader or the Characters, and that choice changes the game (`DonOrigin`). Sorted, so that
 *   two equivalent choices serialise the same.
 * - **`cards`, IDENTITIES**: the cards the other parts of a cost designate (trash this card, rest this Character), in
 *   the order the cost lists its actions (8.3.1.1). What each one undergoes is the cost's text, read from the artefact
 *   by the rule that applies the fact (fiche 3.4) — not a vocabulary closed here.
 *
 * Serialised as `{"rest": n, "return": [...], "cards": [...]}`, the three keys always present.
 */
#[Draft]
final readonly class Payment
{
    /** @var list<DonOrigin> */
    public array $returned;

    /**
     * @param list<DonOrigin> $returned
     * @param list<string>    $cards
     */
    public function __construct(
        public int $rested = 0,
        array $returned = [],
        public array $cards = [],
    ) {
        if ($rested < 0) {
            throw new \InvalidArgumentException('A payment rests zero DON!! or more.');
        }
        usort($returned, static fn (DonOrigin $a, DonOrigin $b): int => strcmp($a->value, $b->value));
        $this->returned = $returned;
    }

    public function isNone(): bool
    {
        return 0 === $this->rested && [] === $this->returned && [] === $this->cards;
    }

    /** @return array{rest: int, return: list<string>, cards: list<string>} */
    public function toArray(): array
    {
        return [
            'rest' => $this->rested,
            'return' => array_map(static fn (DonOrigin $origin): string => $origin->value, $this->returned),
            'cards' => $this->cards,
        ];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        if (3 !== count($data)) {
            throw new \InvalidArgumentException('A payment has exactly the keys rest, return and cards.');
        }

        return new self(
            ArrayReader::int($data, 'rest'),
            array_map(DonOrigin::fromString(...), StringList::read($data, 'return')),
            StringList::read($data, 'cards'),
        );
    }
}
