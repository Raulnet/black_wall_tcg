<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\DeckImport;

use App\Core\Deck\Entity\Deck;

/**
 * The report of {@see OnePieceDeckImporter} on one deck list: its name, what was done with it, and — on a refusal —
 * every line whose card number names no card of the game, with its line in the file — one-piece E2/3.2.
 *
 * `deck` is the imported deck (created, updated or unchanged), null on a refusal: a refused list writes nothing, not
 * even an empty deck.
 */
final readonly class OnePieceDeckImportResult
{
    /**
     * @param list<DeckListLine> $unknown the lines whose number resolves to no card, in the order of the file
     */
    private function __construct(
        public string $name,
        public OnePieceDeckImportOutcome $outcome,
        public ?Deck $deck,
        public array $unknown,
    ) {
    }

    public static function of(Deck $deck, OnePieceDeckImportOutcome $outcome): self
    {
        return new self((string) $deck->getName(), $outcome, $deck, []);
    }

    /**
     * @param list<DeckListLine> $unknown
     */
    public static function refused(string $name, array $unknown): self
    {
        return new self($name, OnePieceDeckImportOutcome::Refused, null, $unknown);
    }

    /**
     * @return array{name: string, outcome: string, unknown: list<array{line: int, card_number: string}>}
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'outcome' => $this->outcome->value,
            'unknown' => array_map(
                static fn (DeckListLine $line): array => ['line' => $line->line, 'card_number' => $line->cardNumber],
                $this->unknown,
            ),
        ];
    }
}
