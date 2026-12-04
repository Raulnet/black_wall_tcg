<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Query;

use App\Core\Card\Query\CardFilterChip;
use App\Core\Game\Entity\Game;

/**
 * The active criteria of the Cyberpunk TCG catalogue as removable chips (cyberpunk E2/5.1), in the order of the form.
 *
 * **One chip PER VALUE of a list criterion**, the contract of `CardFilterChip::fromFilter()`: each value is a criterion
 * of its own in the union, so each goes on its own — the cross of « Color: Red » keeps Blue. A range is one chip, its
 * cross takes its bounds and its « none » together. The label of a value is resolved here: the name of a Set or of a
 * classification for its id, the dictionary's label for a keyword, a genre or a verb.
 *
 * **A chosen effect group is ONE chip** (ADR 0550), in place of its verbs': its cross takes all its verbs away, and
 * the verbs of a group no longer complete come back as one chip each.
 */
final readonly class CyberpunkCardChips
{
    public function __construct(
        private CyberpunkFacetDictionary $dictionary,
        private CyberpunkCardVocabulary $vocabulary,
    ) {
    }

    /** @return list<CardFilterChip> */
    public function chips(Game $game, CyberpunkCardFilter $filter): array
    {
        $query = $filter->toQuery();
        $tags = $this->vocabulary->tagNames((int) $game->getId());
        $sets = array_column($this->vocabulary->sets((int) $game->getId()), 'label', 'value');
        $facet = fn (string $criterion): \Closure
            => fn (string $id): string => $this->dictionary->label($criterion, $id);
        $printed = static fn (array $values): \Closure => static fn (string $v): string => $values[$v] ?? $v;

        return [
            ...self::single($query, 'q', $filter->search),
            ...self::each($query, 'color', $filter->colors, $printed(CyberpunkCardFilter::COLORS)),
            ...self::each($query, 'type', $filter->types, $printed(CyberpunkCardFilter::TYPES)),
            ...self::each($query, 'tag', $filter->tags, $printed($tags)),
            ...self::each($query, 'rarity', $filter->rarities, $printed([])),
            ...self::each($query, 'language', $filter->languages, static fn (string $v): string => strtoupper($v)),
            ...self::range($query, 'cost', $filter->cost),
            ...self::range($query, 'power', $filter->power),
            ...self::range($query, 'ram', $filter->ram),
            ...self::single($query, 'sellable', match ($filter->sellable) {
                null => null,
                true => CyberpunkLabels::YES,
                false => CyberpunkLabels::NO,
            }),
            ...self::single($query, 'number', $filter->number),
            ...self::single($query, 'set', $filter->setId === null ? null : ($sets[$filter->setId] ?? $filter->setId)),
            ...self::single($query, 'printing', $filter->allPrintings ? CyberpunkLabels::EVERY_PRINTING : null),
            ...self::each($query, 'keyword', $filter->keywords, $facet(CyberpunkFacetDictionary::KEYWORD)),
            ...self::each($query, 'genre', $filter->genres, $facet(CyberpunkFacetDictionary::GENRE)),
            ...$this->groups($query, $filter),
            ...self::each(
                $query,
                'verb',
                array_values(array_diff($filter->verbs, $this->grouped($filter))),
                $facet(CyberpunkFacetDictionary::VERB),
                $filter->verbs,
            ),
        ];
    }

    /**
     * One chip per chosen group, its cross the url without the group's verbs.
     *
     * @param array<string, int|string|list<int|string>> $query
     * @return list<CardFilterChip>
     */
    private function groups(array $query, CyberpunkCardFilter $filter): array
    {
        $chips = [];
        foreach ($filter->groups as $group) {
            $without = $query;
            $remaining = array_values(array_diff($filter->verbs, $this->dictionary->members($group)));
            if ($remaining === []) {
                unset($without['verb']);
            } else {
                $without['verb'] = $remaining;
            }
            $label = $this->dictionary->label(CyberpunkFacetDictionary::GROUP, $group);
            $chips[] = new CardFilterChip(CyberpunkLabels::CRITERIA['group'], $label, $without);
        }

        return $chips;
    }

    /** @return list<string> the verbs of the chosen groups, which their group's chip stands for */
    private function grouped(CyberpunkCardFilter $filter): array
    {
        $verbs = [];
        foreach ($filter->groups as $group) {
            $verbs = [...$verbs, ...$this->dictionary->members($group)];
        }

        return $verbs;
    }

    /**
     * @param array<string, int|string|list<int|string>> $query
     * @return list<CardFilterChip>
     */
    private static function single(array $query, string $parameter, ?string $value): array
    {
        if ($value === null) {
            return [];
        }
        unset($query[$parameter]);

        return [new CardFilterChip(CyberpunkLabels::CRITERIA[$parameter], $value, $query)];
    }

    /**
     * @param array<string, int|string|list<int|string>> $query
     * @param list<string>                               $values the values that get a chip
     * @param \Closure(string): string                   $label
     * @param list<string>|null                          $all    every value of the criterion, when some get no chip
     * @return list<CardFilterChip>
     */
    private static function each(
        array $query,
        string $parameter,
        array $values,
        \Closure $label,
        ?array $all = null,
    ): array {
        $chips = [];
        foreach ($values as $value) {
            $without = $query;
            $remaining = array_values(array_filter(
                $all ?? $values,
                static fn (string $kept): bool => $kept !== $value,
            ));
            if ($remaining === []) {
                unset($without[$parameter]);
            } else {
                $without[$parameter] = $remaining;
            }
            $chips[] = new CardFilterChip(CyberpunkLabels::CRITERIA[$parameter], $label($value), $without);
        }

        return $chips;
    }

    /**
     * @param array<string, int|string|list<int|string>> $query
     * @return list<CardFilterChip>
     */
    private static function range(array $query, string $prefix, CyberpunkRange $range): array
    {
        $label = CyberpunkLabels::range($range);
        if ($label === null) {
            return [];
        }
        unset($query[$prefix.'_min'], $query[$prefix.'_max'], $query[$prefix.'_none']);

        return [new CardFilterChip(CyberpunkLabels::CRITERIA[$prefix], $label, $query)];
    }
}
