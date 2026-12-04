<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Query;

use App\Core\Game\Entity\Game;

/**
 * The variables of `card/cyberpunk_tcg/_filters.html.twig` (cyberpunk E2/5.1): every criterion's options, each with
 * its value, its label, its number of cards and whether the url selects it.
 *
 * Every option shows its number of cards — of the GAME, not under the current filter ({@see CyberpunkCardVocabulary}).
 * A closed list (color, type, keyword, genre, verb) is listed in the order its source gives, an option no card carries
 * hidden unless the url selects it; an open list (classification, rarity, language) by number of cards. The ranges
 * carry the game's bounds and the count of cards without a value.
 */
final readonly class CyberpunkCardFiltersContext
{
    public function __construct(
        private CyberpunkCardVocabulary $vocabulary,
        private CyberpunkFacetDictionary $dictionary,
    ) {
    }

    /** @return array<string, mixed> */
    public function context(Game $game, CyberpunkCardFilter $filter): array
    {
        $gameId = (int) $game->getId();
        $counts = $this->vocabulary->counts($gameId);
        $bounds = $this->vocabulary->bounds($gameId);
        $tags = $this->vocabulary->tagNames($gameId);

        return [
            'colors' => self::options($counts['color'], $filter->colors, CyberpunkCardFilter::COLORS, true, true),
            'types' => self::options($counts['type'], $filter->types, CyberpunkCardFilter::TYPES, true, true),
            'tags' => self::byCount(self::options($counts['tag'], $filter->tags, $tags, false)),
            'rarities' => self::byCount(self::open($counts['rarity'], $filter->rarities)),
            'languages' => self::byCount(self::open($counts['language'], $filter->languages)),
            'cost' => self::range($bounds['costMin'], $bounds['costMax'], $bounds['noCost'], $filter->cost),
            'power' => self::range($bounds['powerMin'], $bounds['powerMax'], $bounds['noPower'], $filter->power),
            'ram' => self::range($bounds['ramMin'], $bounds['ramMax'], null, $filter->ram),
            'sellable' => [
                'yes' => $counts['sellable'][1] ?? 0,
                'no' => $counts['sellable'][0] ?? 0,
                'selected' => $filter->sellable,
            ],
            'sets' => array_map(
                static fn (array $set): array => [...$set, 'selected' => $set['value'] === $filter->setId],
                $this->vocabulary->sets($gameId),
            ),
            'printings' => [
                'cards' => $bounds['cards'],
                'all' => $bounds['printings'],
                'selected' => $filter->allPrintings,
            ],
            'keywords' => $this->facet(CyberpunkFacetDictionary::KEYWORD, $counts['keyword'], $filter->keywords),
            'genres' => $this->facet(CyberpunkFacetDictionary::GENRE, $counts['genre'], $filter->genres),
            'verbs' => self::byCount($this->facet(CyberpunkFacetDictionary::VERB, $counts['verb'], $filter->verbs)),
            'groups' => $this->groups($gameId, $filter),
            'discarded' => $filter->discarded(),
            'discardedLabels' => array_combine(
                array_keys($filter->discarded()),
                array_map(CyberpunkLabels::parameter(...), array_keys($filter->discarded())),
            ),
        ];
    }

    /**
     * The effect groups (ADR 0550), in the dictionary's order, each with its cards, its verbs (the screen's script
     * selects them) and whether it is chosen — all its verbs are.
     *
     * @return list<array{value: string, label: string, count: int, selected: bool, members: list<string>}>
     */
    private function groups(int $gameId, CyberpunkCardFilter $filter): array
    {
        $members = [];
        foreach ($this->dictionary->ids(CyberpunkFacetDictionary::GROUP) as $group) {
            $members[$group] = $this->dictionary->members($group);
        }
        $counts = $this->vocabulary->groupCounts($gameId, $members);
        $options = [];
        foreach ($members as $group => $verbs) {
            $options[] = [
                'value' => $group,
                'label' => $this->dictionary->label(CyberpunkFacetDictionary::GROUP, $group),
                'count' => $counts[$group] ?? 0,
                'selected' => \in_array($group, $filter->groups, true),
                'members' => $verbs,
            ];
        }

        return $options;
    }

    /**
     * @param array<int|string, int> $counts
     * @param list<string>       $selected
     * @return list<array{value: string, label: string, count: int, selected: bool, rule: ?string}>
     */
    private function facet(string $criterion, array $counts, array $selected): array
    {
        $entries = $this->dictionary->entries($criterion);
        $labels = array_map(static fn (array $entry): string => $entry['label'], $entries);
        $options = self::options($counts, $selected, $labels, false);
        foreach ($options as $index => $option) {
            $options[$index]['rule'] = $this->dictionary->entries($criterion)[$option['value']]['rule'] ?? null;
        }

        return $options;
    }

    /**
     * The values of a vocabulary (url value => label), hidden when no card carries them and the url does not select
     * them — unless `$all`, for a short closed list read whole (the four colors, the four types). `$byLabel`: the
     * counts are keyed by what the corpus prints (`Red`), not by the url value (`red`).
     *
     * @param array<int|string, int>    $counts keyed by the value the corpus prints
     * @param list<string>          $selected
     * @param array<string, string> $labels url value => label
     * @return list<array{value: string, label: string, count: int, selected: bool}>
     */
    private static function options(
        array $counts,
        array $selected,
        array $labels,
        bool $all,
        bool $byLabel = false,
    ): array {
        $options = [];
        foreach ($labels as $value => $label) {
            $count = $counts[$byLabel ? $label : $value] ?? 0;
            $chosen = \in_array($value, $selected, true);
            if ($all || $count > 0 || $chosen) {
                $options[] = ['value' => (string) $value, 'label' => $label, 'count' => $count, 'selected' => $chosen];
            }
        }

        return $options;
    }

    /**
     * @param array<int|string, int> $counts
     * @param list<string>       $selected
     * @return list<array{value: string, label: string, count: int, selected: bool}>
     */
    private static function open(array $counts, array $selected): array
    {
        $values = array_values(array_unique([...array_map('strval', array_keys($counts)), ...$selected]));

        return self::options($counts, $selected, array_combine($values, $values), true);
    }

    /**
     * @template T of array{label: string, count: int}
     * @param list<T> $options
     * @return list<T>
     */
    private static function byCount(array $options): array
    {
        usort($options, static fn (array $a, array $b): int
            => [$b['count'], $a['label']] <=> [$a['count'], $b['label']]);

        return $options;
    }

    /** @return array{min: ?int, max: ?int, none: ?int, selectedMin: ?int, selectedMax: ?int, selectedNone: bool} */
    private static function range(?int $min, ?int $max, ?int $none, CyberpunkRange $range): array
    {
        return [
            'min' => $min,
            'max' => $max,
            'none' => $none,
            'selectedMin' => $range->min,
            'selectedMax' => $range->max,
            'selectedNone' => $range->none,
        ];
    }
}
