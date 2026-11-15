<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

/**
 * The groups of a measured deck — one-piece E3/2.3, ⚖️ E3-4: the groups are those the corpus carries, and no role
 * (« finisher », « removal ») is invented before the compiler (E4).
 *
 * A group key is `{dimension}:{value}`, five dimensions, each read from one column of the card as stored:
 *
 * | Key | Read from | Example |
 * |---|---|---|
 * | `category:{value}` | the category (2.2), its enum value | `category:personnage` |
 * | `cost:{n}` | the printed cost (2.7), absent when the card prints none | `cost:3` |
 * | `counter:{n}` | the printed (Symbol) Counter (2.10), absent when the card prints none | `counter:1000` |
 * | `keyword:{id}` | each keyword of the plugin's closed dictionary the card prints | `keyword:blocker` |
 * | `type:{name}` | each printed type (2.4), as stored | `type:Équipage de Barbe Blanche` |
 *
 * A group weighs the SUM of the copies of the cards that carry it; a card carries one category, at most one cost and
 * one Counter, and as many keywords and types as it prints — so the groups of one dimension may overlap, and a
 * group is never a partition of the deck. Keys are sorted in natural order (`cost:2` before `cost:10`).
 */
final class OnePiecePopulationGroups
{
    /**
     * Every group of the deck and its copies, sorted by key.
     *
     * @return array<string, int>
     */
    public function of(OnePiecePopulation $population): array
    {
        $groups = [];
        foreach ($population->cards as $card) {
            foreach ($this->keys($card) as $key) {
                $groups[$key] = ($groups[$key] ?? 0) + $card->copies;
            }
        }
        ksort($groups, \SORT_NATURAL);

        return $groups;
    }

    /**
     * The group keys one card carries, each once, sorted.
     *
     * @return list<string>
     */
    public function keys(OnePiecePopulationCard $card): array
    {
        $keys = [];
        if (null !== $card->category) {
            $keys[] = 'category:' . $card->category->value;
        }
        if (null !== $card->cost) {
            $keys[] = 'cost:' . $card->cost;
        }
        if (null !== $card->counter) {
            $keys[] = 'counter:' . $card->counter;
        }
        foreach ($card->keywords as $keyword) {
            $keys[] = 'keyword:' . $keyword;
        }
        foreach ($card->types as $type) {
            $keys[] = 'type:' . $type;
        }

        $keys = array_values(array_unique($keys));
        sort($keys, \SORT_NATURAL);

        return $keys;
    }
}
