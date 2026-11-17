<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Cost;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Resolve\CardFilters;
use App\Plugin\OnePieceCardGame\Game\Resolve\Gap;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 8.3.1 — the activation cost of an effect (`Effect.cost`) read into the actions this engine pays (`CostPart`), in
 * printed order (8.3.1.1); any other form is a gap named « coût : … » at the grain of the form, and the effect is
 * skipped BEFORE anything is paid — a cost is never paid for an effect the engine could not apply.
 *
 * <a id="facultatif"></a>
 * **Who decides to pay.** An `[Activation : Principale]` cost is paid by activating (6.5.4.1: the player « peut »
 * activer): the activation is the decision — and so is the `[Contre]` of an Event (7.1.3.1.2), and the `[Principale]`
 * of an Event whose cost has no « You may » (ADR 0255: playing the Event IS the action, its effect's cost is owed in
 * full with the card's, 2.7.3 then 8.3.1 — `Play/EventMainCost`). Any other cost is settled when the effect
 * resolves, in two forms, and the player answers both by the same `choice` (`CostStage`):
 * - a cost the artefact marks `optional` (« You may », 8.3.1.4): the player pays or declines;
 * - <a id="action-facultative"></a>the cost `DON!! −X` alone of an AUTOMATIC effect (8.1.3.1, 8.3.1.6, 10.2.10.1):
 *   the ACTION is optional, its cost is not (ADR 0251) — the player of the card does the action or not, and doing it
 *   settles the cost in full (8.3.1.3).
 *
 * A cost with no « You may » there in any other form is a gap, of two kinds:
 * - the symbol ① (8.3.1.5): its printed reminder says « You may », but a reminder « n'influence pas la manière de
 *   jouer » (2.8.4.1) and its definition says « doit choisir », with no « peut »; ADR 0251 settles `DON!! −X` only,
 *   so the effect is skipped and the question is named;
 * - any other mandatory cost: no card of the decks prints one outside an activation.
 */
#[Draft]
final class CostReading
{
    public const string ACTIVATE_MAIN = 'activate_main';
    public const string COUNTER = 'counter';
    public const string MAIN = 'main';

    /** The symbol ① with no « You may » outside an activation: an open question, left open by ADR 0251. */
    public const string REST_SYMBOL
        = 'coût : ① sans « You may » hors d\'une activation, facultatif ou non (2.8.4.1, 8.3.1.5)';

    private const array INSTRUCTION = ['id', 'resolved', 'source', 'link', 'verb', 'target', 'from', 'to'];
    private const array SELECTOR = ['id', 'resolved', 'source', 'quantity', 'owner', 'categories', 'filters'];

    /** The gap of the effect's cost, or null when it has none or when every action is one this engine pays. */
    public static function gap(Node $effect): ?Gap
    {
        $cost = $effect->node('cost');
        if (null === $cost) {
            return null;
        }
        $parts = self::parts($cost);
        if ($parts instanceof Gap) {
            return $parts;
        }
        if (self::paidByActivation($effect) || true === ($cost->data['optional'] ?? false)
            || self::optionalAction($effect, $parts)) {
            return null;
        }
        $kinds = array_map(static fn (CostPart $part): string => $part->kind, $parts);
        $missing = in_array(CostPart::REST_DON, $kinds, true)
            ? self::REST_SYMBOL
            : 'coût : coût obligatoire hors d\'une activation';

        return Gap::engine($missing, $cost->id());
    }

    /**
     * ADR 0251 — an AUTOMATIC effect (8.1.3.1) whose cost is `DON!! −X` and nothing else, with no « You may »: the
     * action is optional, its cost is not. The player of the card is asked as for a « You may » (`CostStage`); doing
     * the action settles the cost in full, by origin (`ReturnChoices`).
     *
     * @param list<CostPart> $parts
     */
    public static function optionalAction(Node $effect, array $parts): bool
    {
        $returns = array_filter($parts, static fn (CostPart $part): bool => CostPart::RETURN_DON === $part->kind);

        return 'automatic' === $effect->string('category') && [] !== $parts && count($returns) === count($parts);
    }

    /**
     * Whether the cost is paid by activating the effect rather than when it resolves: an `[Activation : Principale]`
     * (6.5.4.1), the `[Contre]` of an Event, activated with the Event's own cost at the Counter step (7.1.3.1.2), or
     * the `[Principale]` of an Event (10.2.3.1) whose cost has no « You may »: paid with the Event played from the hand
     * (ADR 0255, 2.7.3, 8.3.1). A « You may » cost of a `[Principale]` stays settled when it resolves (8.3.1.4).
     */
    public static function paidByActivation(Node $effect): bool
    {
        $windows = self::windows($effect);
        $mandatory = true !== ($effect->node('cost')?->data['optional'] ?? false);
        $main = 'activated' === $effect->string('category') && in_array(self::MAIN, $windows, true);

        return [] !== array_filter($windows, self::activatedIn(...)) || ($main && $mandatory);
    }

    /** Whether an effect opened in `$window` was activated, its conditions read and its cost paid then (6.5.4.1). */
    public static function activatedIn(string $window): bool
    {
        return self::ACTIVATE_MAIN === $window || self::COUNTER === $window;
    }

    /** @return list<CostPart>|Gap the actions in printed order, or the first one this engine does not pay */
    public static function parts(Node $cost): array|Gap
    {
        $parts = [];
        foreach ($cost->nodes('actions') as $action) {
            $part = self::part($action, $cost->id());
            if ($part instanceof Gap) {
                return $part;
            }
            $parts[] = $part;
        }
        $choosing = array_filter($parts, static fn (CostPart $part): bool => $part->chooses());
        if ([] === $parts || count($choosing) > 1) {
            return Gap::engine([] === $parts ? 'coût : sans action' : 'coût : deux choix de cartes', $cost->id());
        }

        return $parts;
    }

    private static function part(Node $action, ?string $costId): CostPart|Gap
    {
        $value = $action->int('value');
        $symbol = $action->string('symbol') ?? $action->string('keyword');
        if (null !== $symbol) {
            return match (true) {
                null === $value || $value < 1 => Gap::engine('coût : symbole sans valeur', $costId),
                'don_rest_symbol' === $symbol => new CostPart(CostPart::REST_DON, $value),
                'don_minus_x' === $symbol => new CostPart(CostPart::RETURN_DON, $value),
                default => Gap::engine(sprintf('coût : symbole `%s`', $symbol), $costId),
            };
        }
        $instruction = $action->node('instruction')
            ?? throw new \UnexpectedValueException('A cost action is a symbol or an instruction.');

        return self::instruction($instruction);
    }

    private static function instruction(Node $instruction): CostPart|Gap
    {
        $id = $instruction->id();
        $verb = $instruction->string('verb') ?? '?';
        $extra = array_values(array_diff($instruction->filled(), self::INSTRUCTION));
        $target = $instruction->node('target');
        if ([] !== $extra || null === $target) {
            return Gap::engine(sprintf('coût : `%s` avec `%s`', $verb, implode('`, `', $extra ?: ['sans cible'])), $id);
        }
        $extra = array_values(array_diff($target->filled(), self::SELECTOR));
        if ([] !== $extra) {
            return Gap::engine(sprintf('coût : `%s` d\'un sélecteur de `%s`', implode('`, `', $extra), $verb), $id);
        }
        $part = null !== $instruction->node('to') && 'return' !== $verb ? null : match ($verb) {
            'rest' => self::rest($instruction, $target),
            'trash' => self::trash($instruction, $target),
            'reveal' => self::reveal($instruction, $target),
            'return' => self::returned($instruction, $target),
            default => null,
        };

        return $part ?? Gap::engine(sprintf('coût : `%s` %s', $verb, self::described($instruction, $target)), $id);
    }

    private static function rest(Node $instruction, Node $target): ?CostPart
    {
        if (null !== $instruction->node('from') || [] !== $target->nodes('filters')) {
            return null;
        }
        if ('this' === $target->string('owner') && null === $target->node('quantity')) {
            return new CostPart(CostPart::REST_THIS);
        }
        $count = self::exactly($target);

        return null !== $count && 'your' === $target->string('owner') && ['don_card'] === $target->strings('categories')
            ? new CostPart(CostPart::REST_DON, $count)
            : null;
    }

    private static function trash(Node $instruction, Node $target): CostPart|Gap|null
    {
        $from = $instruction->node('from');
        if ('this' === $target->string('owner')) {
            return null === $from && null === $target->node('quantity') && [] === $target->nodes('filters')
                ? new CostPart(CostPart::TRASH_THIS)
                : null;
        }
        $count = self::exactly($target);
        if (null === $count || null !== $target->string('owner') || 'your' !== $from?->string('owner')) {
            return null;
        }
        $zone = $from->string('zone');
        $position = $from->string('position');
        $plain = ['card'] === $target->strings('categories') && [] === $target->nodes('filters');

        return match (true) {
            'hand_zone' === $zone && null === $position => self::fromHand(CostPart::TRASH_HAND, $target, $count),
            'deck_zone' === $zone && 'top' === $position && $plain => new CostPart(CostPart::TRASH_DECK, $count),
            default => null,
        };
    }

    /** 11.2.2 — « reveal N cards from your hand »: the cards stay in the hand. */
    private static function reveal(Node $instruction, Node $target): CostPart|Gap|null
    {
        $from = $instruction->node('from');
        $count = self::exactly($target);
        $hand = 'hand_zone' === $from?->string('zone') && 'your' === $from->string('owner')
            && null === $from->string('position');

        return null !== $count && $hand && null === $target->string('owner')
            ? self::fromHand(CostPart::REVEAL_HAND, $target, $count)
            : null;
    }

    /**
     * « return N of your Characters to the owner's hand » (or to the top or the bottom of the deck): the player's own
     * Characters on the field (3.6.3: a Leader is never moved), their filters read on the field.
     */
    private static function returned(Node $instruction, Node $target): CostPart|Gap|null
    {
        $count = self::exactly($target);
        $to = $instruction->node('to');
        if (null === $count || null !== $instruction->node('from') || 'your' !== $target->string('owner')
            || ['character'] !== $target->strings('categories')
            || !in_array($to?->string('owner'), ['owners', 'your'], true)) {
            return null;
        }
        foreach ($target->nodes('filters') as $filter) {
            $gap = CardFilters::gap($filter);
            if (null !== $gap) {
                return Gap::engine('coût : ' . $gap, $target->id());
            }
        }
        $zone = $to->string('zone');
        $position = $to->string('position');

        return match (true) {
            'hand_zone' === $zone && null === $position
                => new CostPart(CostPart::RETURN_FIELD, $count, $target, ZoneKind::Hand),
            'deck_zone' === $zone && null === $position
                => Gap::ast('position absente sur `return` vers le deck', $instruction->id()),
            'deck_zone' === $zone && in_array($position, ['top', 'bottom'], true)
                => new CostPart(CostPart::RETURN_FIELD, $count, $target, ZoneKind::Deck, 'top' === $position),
            default => null,
        };
    }

    /** A choice of N cards of the hand, by the selector's printed category and filters (`Resolve/CardFilters`). */
    private static function fromHand(string $kind, Node $target, int $count): CostPart|Gap
    {
        $gap = CardFilters::categoryGap($target->strings('categories'));
        foreach ($target->nodes('filters') as $filter) {
            $gap ??= CardFilters::gap($filter, ZoneKind::Hand);
        }

        return null === $gap ? new CostPart($kind, $count, $target) : Gap::engine('coût : ' . $gap, $target->id());
    }

    private static function exactly(Node $target): ?int
    {
        $quantity = $target->node('quantity');
        $plain = null !== $quantity
            && [] === array_diff($quantity->filled(), ['quantity', 'value', 'resolved', 'source']);
        $value = $quantity?->int('value');

        return $plain && 'exactly_n' === $quantity->string('quantity') && null !== $value && $value > 0 ? $value : null;
    }

    private static function described(Node $instruction, Node $target): string
    {
        $filters = array_map(static fn (Node $f): string => (string) $f->string('filter'), $target->nodes('filters'));

        return sprintf(
            '%s depuis `%s`%s',
            implode('|', $target->strings('categories')) ?: ($target->string('owner') ?? '?'),
            $instruction->node('from')?->string('zone') ?? '—',
            [] === $filters ? '' : sprintf(' filtré `%s`', implode('`, `', $filters)),
        );
    }

    /** @return list<string> */
    private static function windows(Node $effect): array
    {
        return array_values(array_filter(array_map(
            static fn (Node $window): ?string => $window->string('keyword'),
            $effect->nodes('windows'),
        )));
    }
}
