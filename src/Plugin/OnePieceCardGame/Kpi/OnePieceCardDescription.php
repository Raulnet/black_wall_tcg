<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;

/**
 * A card DESCRIBED by the compiled text, matched against a card of the deck — one-piece E3/2.9, documented in
 * `document/deck-analyse/kpi-search.md#description`.
 *
 * A description is the target of an instruction (`reveal up to 1 {Impel Down} type card`, `play up to 1 Character card
 * with a cost of 2 or less`): its categories and its filters. A card of the deck answers it on its PRINTED
 * characteristics as the corpus stores them, on its ENGLISH face for the name and the types (the compiled text is
 * English, ADR 0206): `name` (2.1.2), `name_including` (2.1.2.1), `type` (2.4.3), `type_including` (2.4.3.1),
 * `other_than`, `cost` and `base_cost` (2.7, 4.9.2), `power` and `base_power` (2.6, 4.9.2), `color` (2.3),
 * `attribute` (2.5), `has_keyword`, an `any` of those, negated or not. A category is `card` (any), `character_card`,
 * `event`, `stage_card`. **Anything else is unread** — {@see self::unread()} names it, and no card is said to match
 * or not to match it. The one modified value read is the card's own: a description of a `character` (on the field,
 * 2.2.4.1) reads `cost` and `power` with the card's own permanent effect ({@see OnePieceSelfModifiers}, ADR 0333,
 * amending ADR 0329); `base_cost` and `base_power` stay printed (4.9.2).
 */
final class OnePieceCardDescription
{
    /** The categories of a description and the category of the corpus each one names; `null` is any card. */
    private const CATEGORIES = [
        'card' => null,
        'character_card' => OnePieceCardCategory::Character,
        'character' => OnePieceCardCategory::Character,
        'event' => OnePieceCardCategory::Event,
        'event_card' => OnePieceCardCategory::Event,
        'stage_card' => OnePieceCardCategory::Stage,
        'stage' => OnePieceCardCategory::Stage,
    ];

    private const FILTERS = ['name', 'name_including', 'type', 'type_including', 'other_than', 'cost', 'base_cost',
        'power', 'base_power', 'color', 'attribute', 'has_keyword'];

    /**
     * Why this description is not read with certainty, or null when every category and filter is read.
     *
     * @param array<string, mixed> $target
     */
    public static function unread(array $target): ?string
    {
        foreach ((array) ($target['categories'] ?? []) as $category) {
            if (!\array_key_exists((string) $category, self::CATEGORIES)) {
                return 'category:' . (string) $category;
            }
        }
        if (true !== ($target['resolved'] ?? true)) {
            return 'unresolved';
        }
        foreach ((array) ($target['filters'] ?? []) as $filter) {
            $reason = \is_array($filter) ? self::unreadFilter($filter) : 'filter';
            if (null !== $reason) {
                return $reason;
            }
        }

        return null;
    }

    /**
     * Whether a card of the deck answers the description; `$self` is the number of the card that prints it, which an
     * `other_than` without a name (« other than this card ») excludes. Only called on a description read whole.
     * A description of a `character` — a card in the Character area (2.2.4.1) — reads the `cost` and the `power`
     * modified by the card's own permanent effect (`$modifiers`, ADR 0333); any other reads the printed ones.
     *
     * @param array<string, mixed> $target
     */
    public static function matches(
        array $target,
        OnePiecePopulationCard $card,
        string $self,
        ?OnePieceSelfModifiers $modifiers = null,
    ): bool {
        $categories = (array) ($target['categories'] ?? []);
        $onField = null !== $modifiers && \in_array('character', $categories, true);
        $values = ['cost' => $onField ? $modifiers->cost($card) : $card->cost,
            'power' => $onField ? $modifiers->power($card) : $card->power];
        $wanted = array_map(static fn (mixed $c): ?OnePieceCardCategory => self::CATEGORIES[(string) $c], $categories);
        if ([] !== $wanted && !\in_array(null, $wanted, true) && !\in_array($card->category, $wanted, true)) {
            return false;
        }
        foreach (array_filter((array) ($target['filters'] ?? []), 'is_array') as $filter) {
            if (!self::filter($filter, $card, $self, $values)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The description in a few words, for the payload: `{categories, filters: ["type:Impel Down", "cost:or_less:2"]}`.
     *
     * @param array<string, mixed> $target
     *
     * @return array{categories: list<string>, filters: list<string>}
     */
    public static function summary(array $target): array
    {
        return [
            'categories' => array_values(array_map('strval', (array) ($target['categories'] ?? []))),
            'filters' => array_values(array_map(
                static fn (mixed $f): string => \is_array($f) ? self::label($f) : '?',
                (array) ($target['filters'] ?? []),
            )),
        ];
    }

    /** @param array<string, mixed> $filter */
    private static function unreadFilter(array $filter): ?string
    {
        if (isset($filter['any'])) {
            foreach (array_filter((array) $filter['any'], 'is_array') as $option) {
                $reason = self::unreadFilter($option);
                if (null !== $reason) {
                    return $reason;
                }
            }

            return null;
        }
        $id = (string) ($filter['filter'] ?? '');
        if (!\in_array($id, self::FILTERS, true) || true !== ($filter['resolved'] ?? true)) {
            return 'filter:' . ('' === $id ? '?' : $id);
        }
        if (\in_array($id, ['cost', 'base_cost', 'power', 'base_power'], true)
            && (!\is_int($filter['value'] ?? null)
            || !\in_array($filter['comparator'] ?? null, ['or_less', 'or_more', 'equal', null], true))) {
            return 'filter:' . $id . ':value';
        }
        if ('other_than' !== $id && [] === self::texts($filter) && !\is_int($filter['value'] ?? null)) {
            return 'filter:' . $id . ':value';
        }

        return null;
    }

    /**
     * @param array<string, mixed>                  $filter
     * @param array{cost: ?int, power: ?int}        $values the cost and power the description reads
     */
    private static function filter(array $filter, OnePiecePopulationCard $card, string $self, array $values): bool
    {
        if (isset($filter['any'])) {
            $options = array_filter((array) $filter['any'], 'is_array');

            return [] !== array_filter(
                $options,
                static fn (array $o): bool => self::filter($o, $card, $self, $values),
            );
        }
        $holds = self::holds((string) ($filter['filter'] ?? ''), $filter, $card, $self, $values);

        return true === ($filter['negated'] ?? false) ? !$holds : $holds;
    }

    /**
     * @param array<string, mixed>           $filter
     * @param array{cost: ?int, power: ?int} $values
     */
    private static function holds(
        string $id,
        array $filter,
        OnePiecePopulationCard $card,
        string $self,
        array $values,
    ): bool {
        $texts = self::texts($filter);
        $name = (string) $card->englishName;

        return match ($id) {
            'name' => \in_array($name, $texts, true),
            'name_including' => [] !== array_filter($texts, static fn (string $t): bool => str_contains($name, $t)),
            'other_than' => [] === $texts ? $card->number !== $self : !\in_array($name, $texts, true),
            'type' => [] !== array_intersect($texts, $card->englishTypes),
            'type_including' => [] !== array_filter($card->englishTypes, static fn (string $type): bool =>
                [] !== array_filter($texts, static fn (string $t): bool => str_contains($type, $t))),
            'cost' => self::compare($values['cost'], $filter),
            'base_cost' => self::compare($card->cost, $filter),
            'power' => self::compare($values['power'], $filter),
            'base_power' => self::compare($card->power, $filter),
            'color' => [] !== array_intersect($texts, array_map(
                static fn (OnePieceColor $c): string => $c->value,
                $card->colors,
            )),
            'attribute' => [] !== array_intersect($texts, array_map(static fn (OnePieceAttribute $a): string =>
                $a->value, $card->attributes)),
            'has_keyword' => [] !== array_filter($texts, static fn (string $k): bool => 'trigger' === $k
                ? $card->hasTrigger : \in_array($k, $card->keywords, true)),
            default => false,
        };
    }

    /** @param array<string, mixed> $filter */
    private static function compare(?int $printed, array $filter): bool
    {
        $value = (int) $filter['value'];

        return null !== $printed && match ($filter['comparator'] ?? null) {
            'or_less' => $printed <= $value,
            'or_more' => $printed >= $value,
            default => $printed === $value,
        };
    }

    /**
     * The texts a filter names: one, or the alternatives of an `any` written inside its value.
     *
     * @param array<string, mixed> $filter
     *
     * @return list<string>
     */
    private static function texts(array $filter): array
    {
        $value = $filter['value'] ?? null;
        if (!\is_array($value)) {
            return [];
        }
        $values = isset($value['any']) ? array_filter((array) $value['any'], 'is_array') : [$value];
        $texts = [];
        foreach ($values as $one) {
            $text = $one['text'] ?? $one['color'] ?? $one['attribute'] ?? $one['keyword'] ?? null;
            if (\is_string($text)) {
                $texts[] = $text;
            }
        }

        return $texts;
    }

    /** @param array<string, mixed> $filter */
    private static function label(array $filter): string
    {
        if (isset($filter['any'])) {
            return 'any(' . implode('|', array_map(
                static fn (mixed $o): string => \is_array($o) ? self::label($o) : '?',
                (array) $filter['any'],
            )) . ')';
        }
        $value = \is_int($filter['value'] ?? null) ? (string) $filter['value'] : implode('|', self::texts($filter));
        $comparator = \is_string($filter['comparator'] ?? null) ? $filter['comparator'] . ':' : '';

        return (true === ($filter['negated'] ?? false) ? '!' : '') . ($filter['filter'] ?? '?') . ':' . $comparator
            . $value;
    }
}
