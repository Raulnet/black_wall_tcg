<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Interaction\Reading;

use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionSide;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionUnread;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionVocabulary;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceCardDescription;

/**
 * The demands of one DESCRIPTION — the target, recipient, subject or object that designates cards — one-piece E8/2.1,
 * `document/deck-analyse/interactions.md#composition`.
 *
 * The filters of `composition.separate` make their own key first: a rested state is `rested` (`opponent_rested` on the
 * opponent's side), DON!! given is `opponent_don_given`. Then the description makes ONE characteristic key: the first
 * form of the precedence it carries, not negated, names it; the key is the COMPLETE description (ADR 0612), read by
 * {@see OnePieceCardDescription} as the KPI read it — a description it does not read makes no key and is named. On the
 * opponent's side, a printed characteristic is a `withoutKey` and only a bound makes a key, `opponent_bound`; on the
 * card itself, no characteristic key at all (ADR 0614). A description of DON!!, Life, a pronoun or a player is not
 * read here: the zone and condition readers read those.
 */
final class OnePieceDescriptionDemands
{
    private const array NOT_DESCRIBED = ['don_card', 'life_card', 'pronoun', 'rest_of_cards', 'effect', 'self_player',
        'opponent_player'];
    private const array SEPARATE = ['state', 'given_don'];

    /** @var array{filters: array<string, string>, categories: array<string, string>} */
    private array $forms;

    /** @var list<string> */
    private array $precedence;

    public function __construct(OnePieceInteractionVocabulary $vocabulary)
    {
        $this->forms = $vocabulary->describedForms();
        $this->precedence = $vocabulary->precedence();
    }

    /** @param array<string, mixed> $description */
    public function read(
        array $description,
        OnePieceInteractionSide $side,
        OnePieceAstSpot $spot,
        OnePieceDemandCollector $demands,
    ): void {
        $categories = array_map('strval', (array) ($description['categories'] ?? []));
        if ([] !== array_intersect($categories, self::NOT_DESCRIBED)) {
            return;
        }
        $filters = array_values(array_filter((array) ($description['filters'] ?? []), 'is_array'));
        $kept = [];
        foreach ($filters as $filter) {
            if (\in_array($filter['filter'] ?? null, self::SEPARATE, true)) {
                self::separate($filter, $side, $spot, $demands);
                continue;
            }
            $kept[] = $filter;
        }
        if (OnePieceInteractionSide::Self === $side) {
            return;
        }
        $this->characteristic(['categories' => $categories, 'filters' => $kept] + $description, $side, $spot, $demands);
    }

    /** @param array<string, mixed> $description its separate filters removed */
    private function characteristic(
        array $description,
        OnePieceInteractionSide $side,
        OnePieceAstSpot $spot,
        OnePieceDemandCollector $demands,
    ): void {
        $present = $this->present($description);
        $form = array_values(array_intersect($this->precedence, array_keys($present)))[0] ?? null;
        if (null === $form) {
            return;
        }
        $reason = OnePieceCardDescription::unread($description);
        if (null !== $reason) {
            $demands->unread($spot, OnePieceInteractionUnread::DESCRIPTION, $form, $reason);

            return;
        }
        $key = self::key($description);
        if (OnePieceInteractionSide::Opponent !== $side) {
            $demands->demand($spot, $form, $side, implode(' & ', $present[$form]), $description, $form . ':' . $key);

            return;
        }
        if ('bound' !== $form) {
            $demands->unread($spot, OnePieceInteractionUnread::OPPONENT_CHARACTERISTIC, $form, $key);
        }
        if (isset($present['bound'])) {
            $value = implode(' & ', $present['bound']);
            $demands->demand($spot, 'opponent_bound', $side, $value, $description, 'opponent_bound:' . $key);
        }
    }

    /**
     * The forms a description carries, not negated, each with the labels of what names it.
     *
     * @param array<string, mixed> $description
     *
     * @return array<string, list<string>>
     */
    private function present(array $description): array
    {
        $present = [];
        $summary = OnePieceCardDescription::summary($description);
        foreach ((array) $description['filters'] as $i => $filter) {
            $id = \is_array($filter) ? self::filterId($filter) : null;
            if (null !== $id && true !== ($filter['negated'] ?? false) && isset($this->forms['filters'][$id])) {
                $present[$this->forms['filters'][$id]][] = $summary['filters'][$i] ?? $id;
            }
        }
        foreach ((array) $description['categories'] as $category) {
            if (isset($this->forms['categories'][$category])) {
                $present[$this->forms['categories'][$category]][] = (string) $category;
            }
        }

        return $present;
    }

    /** @param array<string, mixed> $filter the filter's identifier, the first option's for an `any` */
    private static function filterId(array $filter): ?string
    {
        if (isset($filter['any'])) {
            $options = array_values(array_filter((array) $filter['any'], 'is_array'));

            return [] === $options ? null : self::filterId($options[0]);
        }

        return \is_string($filter['filter'] ?? null) ? $filter['filter'] : null;
    }

    /**
     * The complete description, canonical: its categories, then its filters, each sorted.
     *
     * @param array<string, mixed> $description
     */
    private static function key(array $description): string
    {
        $summary = OnePieceCardDescription::summary($description);
        sort($summary['categories']);
        sort($summary['filters']);

        return implode(',', $summary['categories']) . '|' . implode('&', $summary['filters']);
    }

    /** @param array<string, mixed> $filter */
    private static function separate(
        array $filter,
        OnePieceInteractionSide $side,
        OnePieceAstSpot $spot,
        OnePieceDemandCollector $demands,
    ): void {
        $opponent = OnePieceInteractionSide::Opponent === $side;
        if ('given_don' === $filter['filter']) {
            if ($opponent) {
                $demands->demand($spot, 'opponent_don_given', $side, self::bound($filter));
            } else {
                $demands->unread($spot, OnePieceInteractionUnread::OUTSIDE, 'given_don', $side->value);
            }

            return;
        }
        $state = \is_array($filter['value'] ?? null) ? (string) ($filter['value']['state'] ?? '') : '';
        if ('rested' !== $state || true === ($filter['negated'] ?? false)) {
            $demands->unread($spot, OnePieceInteractionUnread::OUTSIDE, 'state', $state);

            return;
        }
        $demands->demand($spot, $opponent ? 'opponent_rested' : 'rested', $side);
    }

    /** @param array<string, mixed> $filter « or_more:2 », the bound a count filter names */
    public static function bound(array $filter): ?string
    {
        $value = $filter['value'] ?? null;
        if (!\is_int($value)) {
            return null;
        }

        return (\is_string($filter['comparator'] ?? null) ? $filter['comparator'] . ':' : '') . $value;
    }
}
