<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Index;

/**
 * **The counts and the entries of the effect index, card after card** (one-piece E4/5.2) — {@see EffectIndexBuilder}
 * feeds it in order. A card is apart when it has no artifact or an effect not resolved; otherwise each of its entries
 * goes to its family, and the card counts once per family it carries.
 */
final class EffectIndexTally
{
    private const COLUMNS = ['numbers', 'artifacts', 'withEffects', 'apart'];
    private const FAMILY_COLUMNS = ['cards', 'effects', 'cardsAtEffectGrain'];

    /** @var array<string, array<string, int>> set => column => count */
    private array $sets = [];

    /** @var array<string, array<string, int>> set => family => cards */
    private array $setFamilies = [];

    /** @var array<string, array<string, int>> family => column => count */
    private array $byFamily = [];

    /** @var list<array{card: string, set: string, effects: list<string>|null}> */
    private array $apart = [];

    /** @var array<string, list<array<string, mixed>>> */
    private array $index = [];

    /** @param list<string> $families the family ids, in the dictionary's order */
    public function __construct(private readonly array $families)
    {
        foreach ($families as $family) {
            $this->byFamily[$family] = array_fill_keys(self::FAMILY_COLUMNS, 0);
            $this->index[$family] = [];
        }
    }

    public function openSet(string $set): void
    {
        $this->sets[$set] = array_fill_keys(self::COLUMNS, 0);
        $this->setFamilies[$set] = array_fill_keys($this->families, 0);
    }

    /** @param CardFamilies|null $card `null` when the number has no artifact */
    public function add(string $set, string $number, ?CardFamilies $card): void
    {
        $this->count($set, 'numbers', 1);
        if ($card === null) {
            $this->setApart($set, $number, null);

            return;
        }
        $this->count($set, 'artifacts', 1);
        $this->count($set, 'withEffects', $card->effects > 0 ? 1 : 0);
        $this->countEffectGrain($card);
        if ($card->unresolved !== []) {
            $this->setApart($set, $number, $card->unresolved);

            return;
        }
        foreach ($card->entries as $family => $entries) {
            $this->setFamilies[$set][$family] = ($this->setFamilies[$set][$family] ?? 0) + 1;
            $this->countFamily($family, 'cards', 1);
            $this->countFamily($family, 'effects', \count($entries));
            array_push($this->index[$family], ...$entries);
        }
    }

    /**
     * @return array{total: array<string, mixed>, bySet: array<string, mixed>, apart: list<mixed>,
     *     index: array<string, mixed>}
     */
    public function document(): array
    {
        $total = array_fill_keys(self::COLUMNS, 0);
        $bySet = [];
        foreach ($this->sets as $set => $line) {
            foreach (self::COLUMNS as $column) {
                $total[$column] += $line[$column] ?? 0;
            }
            $bySet[$set] = [...$line, 'families' => $this->setFamilies[$set]];
        }
        $total['byFamily'] = $this->byFamily;

        return ['total' => $total, 'bySet' => $bySet, 'apart' => $this->apart, 'index' => $this->index];
    }

    private function count(string $set, string $column, int $by): void
    {
        $this->sets[$set][$column] = ($this->sets[$set][$column] ?? 0) + $by;
    }

    private function countFamily(string $family, string $column, int $by): void
    {
        $this->byFamily[$family][$column] = ($this->byFamily[$family][$column] ?? 0) + $by;
    }

    /** @param list<string>|null $effects */
    private function setApart(string $set, string $number, ?array $effects): void
    {
        $this->count($set, 'apart', 1);
        $this->apart[] = ['card' => $number, 'set' => $set, 'effects' => $effects];
    }

    private function countEffectGrain(CardFamilies $card): void
    {
        foreach ($card->entries as $family => $entries) {
            foreach ($entries as $entry) {
                if (!\in_array($entry['effect'], $card->unresolved, true)) {
                    $this->countFamily($family, 'cardsAtEffectGrain', 1);
                    break;
                }
            }
        }
    }
}
