<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction\Report;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationCard;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkCardInteractions;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkInteractionDemand;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkInteractionIndex;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkInteractionProvision;

/**
 * The counts of `cyberpunk:interactions:report` — cyberpunk E5/2.9, the shape of the 0.2 survey's table
 * (`#mesures-formes`) so that the two can be confronted: per key, the corpus cards that demand it (own, self, rival),
 * that provide it by their text (for the deck, to the rival) and by a printed characteristic; per deck list, the
 * demanding and the providing copies (Legends and main deck). A key is a row when a card demands it or a text
 * provides it: a tag that nothing asks for is not one. The cards the index cannot read are listed, never counted.
 */
final readonly class CyberpunkInteractionReport
{
    public function __construct(private CyberpunkInteractionIndex $index)
    {
    }

    /**
     * @param array<string, CyberpunkPopulationCard> $corpus
     * @param array<string, CyberpunkDeckPopulation> $decks  slug => population
     *
     * @return array{corpus: array<string, int>, keys: list<array<string, mixed>>, unread: list<array<string, string>>}
     */
    public function build(array $corpus, array $decks): array
    {
        $read = [];
        foreach ($corpus as $cardId => $card) {
            $read[$cardId] = $this->index->of($card);
        }
        $deckReads = [];
        foreach ($decks as $slug => $population) {
            foreach ([...$population->legends, ...$population->main] as $card) {
                $deckReads[$slug][] = [$card->copies, $read[$card->cardId] ?? $this->index->of($card)];
            }
        }
        $rows = [];
        foreach ($this->keys($read) as $key) {
            $rows[] = $this->row($key, $read, $deckReads);
        }

        return ['corpus' => self::totals($read), 'keys' => $rows, 'unread' => self::unread($read)];
    }

    /**
     * @param array<string, CyberpunkCardInteractions> $read
     *
     * @return list<string> the keys a card demands or a text provides, in the vocabulary's family order
     */
    private function keys(array $read): array
    {
        $keys = [];
        foreach ($read as $card) {
            foreach ($card->demands as $demand) {
                $keys[$demand->key] = true;
            }
            foreach ($card->provisions as $provision) {
                $known = $this->index->vocabulary()->knows($provision->key);
                if ($known && CyberpunkInteractionProvision::TEXT === $provision->by) {
                    $keys[$provision->key] = true;
                }
            }
        }
        $order = array_flip($this->index->vocabulary()->familyOrder());
        $keys = array_keys($keys);
        usort($keys, fn (string $a, string $b): int => [$order[$this->index->vocabulary()->family($a)] ?? 99, $a]
            <=> [$order[$this->index->vocabulary()->family($b)] ?? 99, $b]);

        return $keys;
    }

    /**
     * @param array<string, CyberpunkCardInteractions>                         $read
     * @param array<string, list<array{0: int, 1: CyberpunkCardInteractions}>> $deckReads
     *
     * @return array<string, mixed>
     */
    private function row(string $key, array $read, array $deckReads): array
    {
        $sides = ['own' => 0, 'self' => 0, 'rival' => 0];
        $provide = ['text' => 0, 'text_to_rival' => 0, 'characteristic' => 0];
        foreach ($read as $card) {
            foreach (array_unique(array_map(
                static fn (CyberpunkInteractionDemand $demand): string => $demand->side->value,
                $card->demandsOf($key),
            )) as $side) {
                ++$sides[$side];
            }
            $provide['text'] += self::provides($card, $key, CyberpunkInteractionProvision::TEXT) ? 1 : 0;
            $provide['text_to_rival'] += [] !== $card->provisionsOf($key, true) ? 1 : 0;
            $characteristic = self::provides($card, $key, CyberpunkInteractionProvision::CHARACTERISTIC);
            $provide['characteristic'] += $characteristic ? 1 : 0;
        }
        $decks = [];
        foreach ($deckReads as $slug => $cards) {
            $decks[$slug] = ['demand' => 0, 'provide' => 0];
            foreach ($cards as [$copies, $card]) {
                $decks[$slug]['demand'] += [] !== $card->demandsOf($key) ? $copies : 0;
                $decks[$slug]['provide'] += [] !== $card->provisionsOf($key) ? $copies : 0;
            }
        }

        return [
            'key' => $key,
            'family' => $this->index->vocabulary()->family($key),
            'demand' => $sides,
            'provide' => $provide,
            'decks' => $decks,
        ];
    }

    private static function provides(CyberpunkCardInteractions $card, string $key, string $by): bool
    {
        foreach ($card->provisionsOf($key) as $provision) {
            if ($by === $provision->by) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, CyberpunkCardInteractions> $read
     *
     * @return array<string, int>
     */
    private static function totals(array $read): array
    {
        $totals = ['cards' => \count($read), 'own' => 0, 'self' => 0, 'rival' => 0, 'text' => 0, 'none' => 0];
        foreach ($read as $card) {
            $sides = array_unique(array_map(
                static fn (CyberpunkInteractionDemand $demand): string => $demand->side->value,
                $card->demands,
            ));
            foreach ($sides as $side) {
                ++$totals[$side];
            }
            $text = array_filter(
                $card->provisions,
                static fn (CyberpunkInteractionProvision $p): bool => CyberpunkInteractionProvision::TEXT === $p->by
                    && !$p->toRival,
            );
            $totals['text'] += [] !== $text ? 1 : 0;
            $totals['none'] += [] === $sides && [] === $text && [] === $card->unread ? 1 : 0;
        }

        return $totals;
    }

    /**
     * @param array<string, CyberpunkCardInteractions> $read
     *
     * @return list<array<string, string>>
     */
    private static function unread(array $read): array
    {
        $rows = [];
        foreach ($read as $card) {
            foreach ($card->unread as $unread) {
                $rows[] = [
                    'card' => $card->name,
                    'reason' => $unread->reason,
                    'key' => $unread->key,
                    'printed' => $unread->printed,
                    'need' => $unread->need(),
                ];
            }
        }
        usort($rows, static fn (array $a, array $b): int => [$a['card'], $a['key']] <=> [$b['card'], $b['key']]);

        return $rows;
    }
}
