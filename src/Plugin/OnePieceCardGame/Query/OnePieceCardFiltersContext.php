<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Query;

use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardLanguage;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;

/**
 * The variables of `card/one_piece/_filters.html.twig` (5.1): every option of the bar with its French label, its
 * number of cards in the game and whether the filter ticks it — one-piece E1/3.2.
 *
 * **An option** is `{value, label, count, selected}` (a keyword adds `rule`, its number in the rulebook). `value` is
 * what the form sends, under the parameter names of 2.4.
 *
 * **Which options are offered**:
 * - the closed vocabularies (categories, colours, attributes, languages, keywords) are offered WHOLE, zero counts
 *   included — the vocabulary is the rulebook's, and a `DON!!` category at zero says that the corpus has none, not that
 *   it does not exist; the keywords are sorted by count descending, ties in the dictionary's order;
 * - the open ones (Counter values, blocks, rarities) are those REALLY present in the game, plus any value the filter
 *   ticks that is not (shown at zero, so that what the url asks is still visible); Counter values ascending, blocks
 *   ascending, rarities by count descending;
 * - the Sets of the game, by family then number (`OnePieceSetOrder`, 3.1.1), with their name.
 *
 * **Ranges** are `{min, max, selectedMin, selectedMax}`: `min`/`max` the real bounds in the game (`null` without
 * cards), the selected ones the filter's. `hasTrigger` is `{with, without, selected}`. `discarded` is
 * {@see OnePieceCardFilter::discarded()} as is — the screen SAYS what was set aside.
 */
final readonly class OnePieceCardFiltersContext
{
    public function __construct(
        private OnePieceCardVocabulary $vocabulary,
        private OnePieceKeywordDictionary $dictionary,
    ) {
    }

    /** @return array<string, mixed> */
    public function context(Game $game, OnePieceCardFilter $filter): array
    {
        $gameId = (int) $game->getId();
        $counts = $this->vocabulary->counts($gameId);
        $bounds = $this->vocabulary->bounds($gameId);

        return [
            'categories' => self::closed($counts['category'], $filter->categories, array_map(
                static fn (OnePieceCardCategory $c): array => [$c->value, OnePieceLabels::category($c)],
                OnePieceCardCategory::cases(),
            )),
            'colors' => self::closed($counts['color'], $filter->colors, array_map(
                static fn (OnePieceColor $c): array => [$c->value, OnePieceLabels::color($c)],
                OnePieceColor::cases(),
            )),
            'attributes' => self::closed($counts['attribute'], $filter->attributes, array_map(
                static fn (OnePieceAttribute $a): array => [$a->value, OnePieceLabels::attribute($a)],
                OnePieceAttribute::cases(),
            )),
            'cost' => self::range($bounds['costMin'], $bounds['costMax'], $filter->cost),
            'power' => self::range($bounds['powerMin'], $bounds['powerMax'], $filter->power),
            'counterValues' => self::open($counts['counter_value'], $filter->counterValues, 'value', true),
            'keywords' => $this->keywords($counts['keyword'], $filter->keywords),
            'hasTrigger' => [
                'with' => $bounds['withTrigger'],
                'without' => $bounds['cards'] - $bounds['withTrigger'],
                'selected' => $filter->hasTrigger,
            ],
            'sets' => array_map(
                static fn (array $set): array => [...$set, 'selected' => $set['value'] === $filter->setId],
                $this->vocabulary->sets($gameId),
            ),
            'blocks' => self::open($counts['block'], $filter->blocks, 'value', false),
            'rarities' => self::open($counts['rarity'], $filter->rarities, 'count', false),
            'languages' => self::closed($counts['language'], $filter->languages, array_map(
                static fn (OnePieceCardLanguage $l): array => [$l->value, OnePieceLabels::language($l)],
                OnePieceCardLanguage::cases(),
            )),
            'discarded' => $filter->discarded(),
        ];
    }

    /**
     * @param array<string, int>                 $counts
     * @param list<string>                       $selected
     * @return list<array{value: string, label: string, rule: string, count: int, selected: bool}>
     */
    private function keywords(array $counts, array $selected): array
    {
        $options = [];
        foreach ($this->dictionary->entries() as $id => $entry) {
            $options[] = [
                'value' => $id,
                'label' => $this->dictionary->criterion($id),
                'rule' => $entry['rule'],
                'count' => $counts[$id] ?? 0,
                'selected' => \in_array($id, $selected, true),
            ];
        }
        // usort is stable since PHP 8.0: equal counts keep the dictionary's order.
        usort($options, static fn (array $a, array $b): int => $b['count'] <=> $a['count']);

        return $options;
    }

    /**
     * @param array<string, int>                    $counts
     * @param list<\BackedEnum>                     $selected
     * @param list<array{0: string, 1: string}>     $cases    value, label — in the enum's order
     * @return list<array{value: string, label: string, count: int, selected: bool}>
     */
    private static function closed(array $counts, array $selected, array $cases): array
    {
        $chosen = array_map(static fn (\BackedEnum $case): string => (string) $case->value, $selected);

        return array_map(static fn (array $case): array => [
            'value' => $case[0],
            'label' => $case[1],
            'count' => $counts[$case[0]] ?? 0,
            'selected' => \in_array($case[0], $chosen, true),
        ], $cases);
    }

    /**
     * @param array<string, int>  $counts
     * @param list<int>|list<string> $selected
     * @param 'value'|'count'     $order
     * @return list<array{value: int|string, label: string, count: int, selected: bool}>
     */
    private static function open(array $counts, array $selected, string $order, bool $integer): array
    {
        $values = array_values(array_unique([...array_map('strval', array_keys($counts)), ...array_map(
            'strval',
            $selected,
        )]));
        $options = array_map(static fn (string $value): array => [
            'value' => $integer ? (int) $value : $value,
            'label' => $integer ? OnePieceLabels::counterValue((int) $value) : $value,
            'count' => $counts[$value] ?? 0,
            'selected' => \in_array($integer ? (int) $value : $value, $selected, true),
        ], $values);

        usort($options, static fn (array $a, array $b): int => $order === 'count'
            ? [$b['count'], $a['value']] <=> [$a['count'], $b['value']]
            : $a['value'] <=> $b['value']);

        return $options;
    }

    /** @return array{min: ?int, max: ?int, selectedMin: ?int, selectedMax: ?int} */
    private static function range(?int $min, ?int $max, OnePieceRange $range): array
    {
        return ['min' => $min, 'max' => $max, 'selectedMin' => $range->min, 'selectedMax' => $range->max];
    }
}
