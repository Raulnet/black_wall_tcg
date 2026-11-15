<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Query;

use App\Core\Card\Query\CardFilterChip;
use App\Core\Game\Entity\CardSet;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardLanguage;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The active criteria of a {@see OnePieceCardFilter} as removable chips — one-piece E1/3.2.
 *
 * **One chip per VALUE of a list** (the union of 2.4, the reason `CardFilterChip::fromFilter()` gives for domains:
 * each value is removed alone), one per range (both bounds go together: « Coût 3–5 »), one for the text, the trigger
 * and the Set. Its cross is the filter's own `toQuery()` without that value — every other criterion kept, `game`
 * kept: `game` chose this catalogue and is not a criterion here (`OnePieceCardFilter::isActive()`), so it has no chip.
 *
 * A Set whose `seriesId` is not a Set of the game keeps its id as label (`#622116`) rather than vanishing: a missing
 * chip would be a filtered list without explanation. One query at most, for that name.
 */
final readonly class OnePieceCardChips
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private OnePieceKeywordDictionary $dictionary,
    ) {
    }

    /** @return list<CardFilterChip> */
    public function chips(Game $game, OnePieceCardFilter $filter): array
    {
        $query = $filter->toQuery();
        $keywords = $this->dictionary->entries();

        return [
            ...$this->single($query, 'q', OnePieceLabels::SEARCH, $filter->search),
            ...$this->each($query, 'category', OnePieceLabels::CATEGORY, array_map(
                static fn (OnePieceCardCategory $c): array => [$c->value, OnePieceLabels::category($c)],
                $filter->categories,
            )),
            ...$this->each($query, 'color', OnePieceLabels::COLOR, array_map(
                static fn (OnePieceColor $c): array => [$c->value, OnePieceLabels::color($c)],
                $filter->colors,
            )),
            ...$this->each($query, 'attribute', OnePieceLabels::ATTRIBUTE, array_map(
                static fn (OnePieceAttribute $a): array => [$a->value, OnePieceLabels::attribute($a)],
                $filter->attributes,
            )),
            ...$this->range($query, 'cost', OnePieceLabels::COST, $filter->cost),
            ...$this->range($query, 'power', OnePieceLabels::POWER, $filter->power),
            ...$this->each($query, 'counter_value', OnePieceLabels::COUNTER_VALUE, array_map(
                static fn (int $v): array => [$v, OnePieceLabels::counterValue($v)],
                $filter->counterValues,
            )),
            ...$this->each($query, 'keyword', OnePieceLabels::KEYWORD, array_map(
                static fn (string $id): array => [$id, $keywords[$id]['printed'] ?? $id],
                $filter->keywords,
            )),
            ...$this->single($query, 'has_trigger', OnePieceLabels::HAS_TRIGGER, match ($filter->hasTrigger) {
                null => null,
                true => OnePieceLabels::YES,
                false => OnePieceLabels::NO,
            }),
            ...$this->single($query, 'set', OnePieceLabels::SET, $this->setName($game, $filter->setId)),
            ...$this->each($query, 'block', OnePieceLabels::BLOCK, self::same($filter->blocks)),
            ...$this->each($query, 'rarity', OnePieceLabels::RARITY, self::same($filter->rarities)),
            ...$this->each($query, 'language', OnePieceLabels::LANGUAGE, array_map(
                static fn (OnePieceCardLanguage $l): array => [$l->value, OnePieceLabels::language($l)],
                $filter->languages,
            )),
        ];
    }

    /**
     * @param array<string, int|string|list<int|string>> $query
     * @return list<CardFilterChip>
     */
    private function single(array $query, string $parameter, string $key, ?string $value): array
    {
        if ($value === null) {
            return [];
        }
        unset($query[$parameter]);

        return [new CardFilterChip($key, $value, $query)];
    }

    /**
     * @param array<string, int|string|list<int|string>> $query
     * @param list<array{0: int|string, 1: string}>      $values value => its label
     * @return list<CardFilterChip>
     */
    private function each(array $query, string $parameter, string $key, array $values): array
    {
        $chips = [];
        foreach ($values as [$value, $label]) {
            $without = $query;
            $remaining = array_values(array_filter(
                (array) ($query[$parameter] ?? []),
                static fn (int|string $kept): bool => $kept !== $value,
            ));
            if ($remaining === []) {
                unset($without[$parameter]);
            } else {
                $without[$parameter] = $remaining;
            }
            $chips[] = new CardFilterChip($key, $label, $without);
        }

        return $chips;
    }

    /**
     * @param array<string, int|string|list<int|string>> $query
     * @return list<CardFilterChip>
     */
    private function range(array $query, string $prefix, string $key, OnePieceRange $range): array
    {
        $label = OnePieceLabels::range($range);
        if ($label === null) {
            return [];
        }
        unset($query[$prefix . '_min'], $query[$prefix . '_max']);

        return [new CardFilterChip($key, $label, $query)];
    }

    private function setName(Game $game, ?string $setId): ?string
    {
        if ($setId === null) {
            return null;
        }
        $name = $this->entityManager->createQueryBuilder()
            ->select('cs.name')
            ->from(CardSet::class, 'cs')
            ->where('cs.game = :game')
            ->andWhere('cs.originId = :setId')
            ->setParameter('game', $game->getId())
            ->setParameter('setId', $setId)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult(\Doctrine\ORM\AbstractQuery::HYDRATE_SINGLE_SCALAR);

        return \is_string($name) ? $name : '#' . $setId;
    }

    /**
     * @param list<string> $values
     * @return list<array{0: string, 1: string}>
     */
    private static function same(array $values): array
    {
        return array_map(static fn (string $v): array => [$v, $v], $values);
    }
}
