<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Play\CurrentCost;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;

/**
 * 2.1 → 2.7, 4.4, 4.9.2 — the FILTERS of a selector, judged on a card of the field (`Selector.filters`): all of them
 * must hold (a selector's filters are joined by the conjunction, `document/ast/selector.md`).
 *
 * <a id="les-filtres"></a>
 * | filter | read on | rule |
 * |---|---|---|
 * | `cost` | the CURRENT cost (`Play/CurrentCost`, its permanents and effects in progress) | 2.7.6 |
 * | `power` | the CURRENT power (`Battle/CurrentPower`) — a power printed « - » satisfies no power filter | 2.6.3 |
 * | `base_cost`, `base_power` | the number as printed, or the base an effect in progress sets (the highest) | 4.9.2 |
 * | `state` | `rested` / `active`: the card's orientation | 4.4.1 |
 * | `name` | the English name the corpus prints, equal (the artefact's references are English, ADR 0208) | 2.1.2 |
 * | `type` | one of the English types printed, equal | 2.4 |
 * | `attribute` | one of the attributes printed (the corpus' identifiers) | 2.5 |
 *
 * A comparison is `or_less`, `or_more`, or none (exactly). A filter may be `negated`. Any other filter, comparator or
 * key is a gap (`gap()`): the effect is skipped, never executed on a filter this class does not judge.
 *
 * <a id="puissance-inconnue"></a>
 * **A power printed « - »** is an open question of rule (`Battle/PrintedPower`): it is neither above nor below a
 * number, so it satisfies NO power filter, negated or not, while the question is open; with no power filter, the card
 * is designated like any other.
 */
#[Draft]
final readonly class FieldFilters
{
    private const array NUMBERS = ['cost', 'power', 'base_cost', 'base_power'];
    private const array VALUES = ['state', 'name', 'type', 'attribute'];

    public function __construct(
        private PrintedCards $cards,
        private CurrentCost $cost,
        private CurrentPower $power,
    ) {
    }

    /** What keeps this class from judging `$filter`, or null. */
    public static function gap(Node $filter): ?string
    {
        $name = (string) $filter->string('filter');
        $read = ['id', 'resolved', 'source', 'filter', 'comparator', 'value', 'negated'];
        $extra = array_diff($filter->filled(), $read);
        if ([] !== $extra || null === self::wanted($filter)) {
            return sprintf('filtre `%s`', '' === $name ? '?' : $name);
        }
        $numeric = in_array($name, self::NUMBERS, true);
        if (!$numeric && null !== $filter->string('comparator')) {
            return sprintf('comparateur du filtre `%s`', $name);
        }

        return $numeric && !in_array($filter->string('comparator'), [null, 'or_less', 'or_more'], true)
            ? sprintf('comparateur `%s` du filtre `%s`', (string) $filter->string('comparator'), $name)
            : null;
    }

    /**
     * Whether every filter holds on `$card`, which belongs to `$seat` and stands in its Leader, Character or Stage
     * area — each filter read by `gap()` first.
     *
     * @param list<Node> $filters
     */
    public function hold(GameState $state, int $seat, CardInstance $card, array $filters): bool
    {
        foreach ($filters as $filter) {
            $held = $this->holds($state, $seat, $card, $filter);
            if (null === $held) {
                return false; // a power printed « - »: no answer, so not satisfied
            }
            if ($held === (true === ($filter->data['negated'] ?? false))) {
                return false;
            }
        }

        return true;
    }

    private function holds(GameState $state, int $seat, CardInstance $card, Node $filter): ?bool
    {
        $name = (string) $filter->string('filter');
        $wanted = self::wanted($filter);
        if (in_array($name, self::NUMBERS, true)) {
            $value = $this->number($state, $seat, $card, $name);

            return null === $value ? null : match ($filter->string('comparator')) {
                'or_less' => $value <= $wanted,
                'or_more' => $value >= $wanted,
                default => $value === $wanted,
            };
        }
        $printed = $this->cards->card($card->cardNumber);

        return match ($name) {
            'state' => $card->orientation === Orientation::from((string) $wanted),
            'name' => $printed->name === $wanted,
            'type' => in_array($wanted, $printed->types, true),
            default => in_array($wanted, $printed->attributes, true),
        };
    }

    private function number(GameState $state, int $seat, CardInstance $card, string $name): ?int
    {
        $printed = $this->cards->card($card->cardNumber);

        return match ($name) {
            'cost' => null === $printed->cost ? null : $this->cost->of($state, $card),
            'power' => $this->power->of($state, $seat, $card),
            'base_cost' => self::base($state, $card, $printed->cost, ModifiedValue::BaseCost),
            default => self::base($state, $card, $printed->power, ModifiedValue::BasePower),
        };
    }

    /** 4.9.2 — the number as printed, or the base an effect in progress sets, the highest of several (4.9.2.1). */
    private static function base(GameState $state, CardInstance $card, ?int $printed, ModifiedValue $kind): ?int
    {
        $bases = [];
        foreach ($state->effects->on($card->id) as $modification) {
            if ($kind === $modification->modifies && null !== $modification->amount) {
                $bases[] = $modification->amount;
            }
        }

        return [] === $bases ? $printed : max($bases);
    }

    /** The value a filter asks for — a number, an orientation, a name, a type, an attribute — or null. */
    private static function wanted(Node $filter): int|string|null
    {
        $name = (string) $filter->string('filter');
        if (in_array($name, self::NUMBERS, true)) {
            return $filter->int('value');
        }
        if (!in_array($name, self::VALUES, true)) {
            return null;
        }
        $value = $filter->node('value');

        return match ($name) {
            'state' => in_array($state = $value?->string('state'), ['rested', 'active'], true) ? $state : null,
            'name', 'type' => $name === $value?->string('reference') ? $value->string('text') : null,
            default => $value?->string('attribute'),
        };
    }
}
