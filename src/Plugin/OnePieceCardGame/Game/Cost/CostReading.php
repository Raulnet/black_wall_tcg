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
 * - <a id="action-facultative"></a>a cost of an AUTOMATIC effect (8.1.3.1) made of DON!! symbols alone, with no « You
 *   may »: `DON!! −X` (8.3.1.6, 10.2.10.1, ADR 0251) and the symbol ① (8.3.1.5, ADR 0294) — the ACTION is optional,
 *   its cost is not: the player of the card does the action or not, and doing it settles the cost in full (8.3.1.3).
 *   The symbol reads for any number it prints (①, ②…), as `DON!! −X` for any X.
 *
 * A Life card added to the hand (`CostPart#la-vie`) is one more form, `life_to_hand`, and a Life card turned face up
 * or face down (`CostPart#la-vie-retournee`) another, `turn_life`.
 *
 * <a id="une-action-facultative"></a>
 * **« You may » on one action of the cost** (« ① You may rest this Character: », « DON!! −1, You may rest this
 * Character: », the artefact marking the action `optional` rather than the cost): 8.3.1.4 makes the COST optional —
 * declined, the effect after « : » is not activated —, so it is read as a « You may » cost (`optional()`): paid in full
 * by the activation of an `[Activation : Principale]`, asked as one `choice` otherwise.
 *
 * Any other cost with no « You may » there — « rest N of your DON!! cards » written out, a card to trash… — is a gap,
 * « coût obligatoire hors d'une activation »: no card of the decks prints one outside an activation.
 */
#[Draft]
final class CostReading
{
    public const string ACTIVATE_MAIN = 'activate_main';
    public const string COUNTER = 'counter';
    public const string MAIN = 'main';

    /** The two DON!! symbols that make an automatic effect's cost an optional action (ADR 0251, ADR 0294). */
    private const array DON_SYMBOLS = ['don_minus_x', 'don_rest_symbol'];

    private const array INSTRUCTION = ['id', 'resolved', 'source', 'link', 'optional', 'verb', 'target', 'from',
        'to'];
    /** The faces a `turn_face` turns a Life card to (`CostPart#la-vie-retournee`). */
    private const array FACES = ['face_up' => true, 'face_down' => false];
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
        if (self::paidByActivation($effect) || self::optional($cost) || self::optionalAction($effect)) {
            return null;
        }

        return Gap::engine('coût : coût obligatoire hors d\'une activation', $cost->id());
    }

    /**
     * ADR 0251, ADR 0294 — an AUTOMATIC effect (8.1.3.1) whose cost is made of DON!! symbols alone — `DON!! −X`, the
     * symbol ① — with no « You may »: the action is optional, its cost is not. The player of the card is asked as for
     * a « You may » (`CostStage`); doing the action settles the cost in full — the DON!! rested, or returned by origin
     * (`ReturnChoices`). With too few DON!! to pay, nothing is asked (8.3.1.3).
     */
    public static function optionalAction(Node $effect): bool
    {
        $actions = $effect->node('cost')?->nodes('actions') ?? [];
        $symbols = array_filter($actions, static fn (Node $action): bool => in_array(
            $action->string('symbol') ?? $action->string('keyword'),
            self::DON_SYMBOLS,
            true,
        ) || true === ($action->node('instruction')?->data['optional'] ?? false));

        return 'automatic' === $effect->string('category') && [] !== $actions && count($symbols) === count($actions);
    }

    /**
     * [Une action facultative](#une-action-facultative) — the cost is a « You may » one (8.3.1.4): the artefact marks
     * the cost, or one of its actions.
     */
    public static function optional(Node $cost): bool
    {
        if (true === ($cost->data['optional'] ?? false)) {
            return true;
        }
        foreach ($cost->nodes('actions') as $action) {
            if (true === ($action->node('instruction')?->data['optional'] ?? false)) {
                return true;
            }
        }

        return false;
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
        $cost = $effect->node('cost');
        $mandatory = null === $cost || !self::optional($cost);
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
        $parts = self::withThis($parts, $cost);
        if ($parts instanceof Gap) {
            return $parts;
        }
        $choosing = array_filter($parts, static fn (CostPart $part): bool => $part->chooses());
        if ([] === $parts || count($choosing) > 1) {
            return Gap::engine([] === $parts ? 'coût : sans action' : 'coût : deux choix de cartes', $cost->id());
        }

        return $parts;
    }

    /**
     * <a id="avec-cette-carte"></a>
     * ADR 0348 — « place this card and 1 card from your hand at the bottom of your deck in any order »: a `place_hand`
     * printed « in any order » (`withThis`, provisional) and a `leave_this` to the bottom of the deck are ONE action,
     * the card itself ordered with the cards of the hand (`CostPart#avec-cette-carte`). With no such `leave_this`,
     * « in any order » orders the cards of the hand alone, and for ONE card it speaks of an order with a card this
     * reading does not see: a gap.
     *
     * @param list<CostPart> $parts
     *
     * @return list<CostPart>|Gap
     */
    private static function withThis(array $parts, Node $cost): array|Gap
    {
        $leaving = static fn (CostPart $part): bool => FieldCosts::LEAVE_THIS === $part->kind
            && ZoneKind::Deck === $part->to;
        $leaves = [] !== array_filter($parts, $leaving);
        $folded = false;
        $read = [];
        foreach ($parts as $part) {
            if ($part->withThis && !$leaves && 1 === $part->count) {
                return Gap::engine('coût : `place` card depuis `hand_zone`', $cost->id());
            }
            $folded = $folded || ($part->withThis && $leaves);
            $read[] = $part->withThis
                ? new CostPart(CostPart::PLACE_HAND, $part->count, $part->target, withThis: $leaves)
                : $part;
        }

        return $folded
            ? array_values(array_filter($read, static fn (CostPart $part): bool => !$leaving($part)))
            : $read;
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
        $target = $instruction->node('target');
        if ('turn_face' === $verb && null !== $target) {
            return self::turned($instruction, $target)
                ?? Gap::engine(sprintf('coût : `turn_face` %s', self::described($instruction, $target)), $id);
        }
        $given = in_array($verb, [FieldCosts::GIVE_DON, FieldCosts::GIVE_MODIFIER], true) && null !== $target
            ? FieldCosts::read($instruction, $target, null) : null; // FieldCosts#donner
        if (null !== $given) {
            return $given;
        }
        $extra = array_values(array_diff($instruction->filled(), self::INSTRUCTION));
        if ([] !== $extra || null === $target) {
            return Gap::engine(sprintf('coût : `%s` avec `%s`', $verb, implode('`, `', $extra ?: ['sans cible'])), $id);
        }
        $extra = array_values(array_diff($target->filled(), self::SELECTOR));
        if ([] !== $extra) {
            return Gap::engine(sprintf('coût : `%s` d\'un sélecteur de `%s`', implode('`, `', $extra), $verb), $id);
        }
        $part = null !== $instruction->node('to') && !in_array($verb, ['return', 'add'], true) ? null : match ($verb) {
            'rest' => self::rest($instruction, $target),
            'trash' => self::trash($instruction, $target),
            'reveal' => self::reveal($instruction, $target),
            'return' => self::returned($instruction, $target),
            'add' => self::lifeToHand($instruction, $target),
            default => null,
        };

        $part ??= 'place' === $verb ? self::placedFromHand($instruction, $target) : null;
        $part ??= FieldCosts::read($instruction, $target, self::exactly($target)); // FieldCosts#les-formes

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

        $life = 'life_zone' === $zone && null === $from->string('order') && $plain
            && ('top' === $position || ('top_or_bottom' === $position && 1 === $count));

        return match (true) {
            'hand_zone' === $zone && null === $position => self::fromHand(CostPart::TRASH_HAND, $target, $count),
            'deck_zone' === $zone && 'top' === $position && $plain => new CostPart(CostPart::TRASH_DECK, $count),
            $life => new CostPart(CostPart::TRASH_LIFE, $count, $target, either: 'top_or_bottom' === $position),
            default => null,
        };
    }

    /**
     * <a id="placer-de-la-main"></a>
     * 3.1.5, 3.1.7 — « You may place 1 card from your hand at the bottom of your deck », « … 2 cards from your hand at
     * the bottom of your deck in any order », « … 1 card from your hand at the top of your deck »: N cards of the
     * player's hand that the player chooses go to that end of its deck — several stacked in the order of their
     * selection (ADR 0302), the last selected the bottom card. « In any order » marks the part `withThis` until the
     * cost is read whole ([avec cette carte](#avec-cette-carte), ADR 0348).
     */
    private static function placedFromHand(Node $instruction, Node $target): CostPart|Gap|null
    {
        $from = $instruction->node('from');
        $to = $instruction->node('to');
        $count = self::exactly($target);
        $position = $to?->string('position');
        $order = $to?->string('order');
        $read = null !== $count && null !== $from && null !== $to && null === $target->string('owner')
            && 'hand_zone' === $from->string('zone') && 'your' === $from->string('owner')
            && null === $from->string('position') && 'deck_zone' === $to->string('zone')
            && in_array($to->string('owner'), ['your', null], true) && in_array($position, ['bottom', 'top'], true)
            && (null === $order || ('any_order' === $order && 'bottom' === $position))
            && [] === array_diff($to->filled(), ['zone', 'owner', 'position', 'order', 'source']);
        if (!$read) {
            return null;
        }
        $part = self::fromHand(CostPart::PLACE_HAND, $target, $count);

        return match (true) {
            !$part instanceof CostPart => $part,
            'top' === $position => new CostPart(CostPart::PLACE_HAND, $count, $target, toTop: true),
            'any_order' === $order => new CostPart(CostPart::PLACE_HAND, $count, $target, withThis: true),
            default => $part,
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
        if (['don_card'] === $target->strings('categories')) { // CostPart#don-redressees
            return self::activeDons($instruction, $target, $count);
        }
        if (null === $count || null !== $instruction->node('from') || 'your' !== $target->string('owner')
            || ['character'] !== $target->strings('categories')
            || !in_array($to?->string('owner'), ['owners', 'your'], true)) {
            return null;
        }
        foreach ($target->nodes('filters') as $filter) {
            $gap = CardFilters::gap($filter, null, true); // « other than this Character »: the effect's card known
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

    /**
     * [Les DON!! redressées](CostPart.php#don-redressees) — « return N of your active DON!! cards to your DON!!
     * deck »; « return 1 or more DON!! cards from your field » is a number the player chooses, a gap named.
     */
    private static function activeDons(Node $instruction, Node $target, ?int $count): CostPart|Gap|null
    {
        $quantity = $target->node('quantity');
        $toDeck = 'don_deck_zone' === $instruction->node('to')?->string('zone')
            && 'your' === $instruction->node('to')?->string('owner');
        if ($toDeck && 'or_more' === $quantity?->string('comparator')) {
            return Gap::engine('coût : `return` de « N or more » DON!! (un nombre choisi)', $target->id());
        }
        $filters = $target->nodes('filters');
        $state = $filters[0] ?? null;
        $active = 1 === count($filters) && 'state' === $state?->string('filter')
            && 'active' === $state->node('value')?->string('state') && true !== ($state->data['negated'] ?? false);

        return null !== $count && $toDeck && $active && 'your' === $target->string('owner')
            && null === $instruction->node('from') ? new CostPart(CostPart::RETURN_ACTIVE_DON, $count) : null;
    }

    /**
     * [La Vie](CostPart.php#la-vie) — « add 1 card from the top [or bottom] of your Life cards to your hand »: one
     * card, the top one (3.10.2, also when no position is printed), or the top or the bottom one (`top_or_bottom`).
     */
    private static function lifeToHand(Node $instruction, Node $target): ?CostPart
    {
        $from = $instruction->node('from');
        $to = $instruction->node('to');
        $position = $from?->string('position');
        $life = 'life_zone' === $from?->string('zone') && 'your' === $from->string('owner')
            && in_array($position, [null, 'top', 'top_or_bottom'], true) && null === $from->string('order');
        $hand = 'hand_zone' === $to?->string('zone') && 'your' === $to->string('owner')
            && null === $to->string('position');
        $plain = ['card'] === $target->strings('categories') && [] === $target->nodes('filters')
            && null === $target->string('owner') && 1 === self::exactly($target);

        return $life && $hand && $plain
            ? new CostPart(CostPart::LIFE_TO_HAND, 1, $target, either: 'top_or_bottom' === $position)
            : null;
    }

    /**
     * [La Vie retournée](CostPart.php#la-vie-retournee) — « turn N cards from the top [or bottom] of your Life cards
     * face-up / face-down », or « turn 1 of your face-up Life cards face-down »: N of the player's Life cards, turned
     * to the face `state` names.
     */
    private static function turned(Node $instruction, Node $target): ?CostPart
    {
        $face = self::FACES[(string) $instruction->string('state')] ?? null;
        $count = self::exactly($target);
        $extra = array_diff($instruction->filled(), [...self::INSTRUCTION, 'state']);
        if (null === $face || null === $count || [] !== $extra || null !== $instruction->node('to')
            || [] !== array_diff($target->filled(), self::SELECTOR)) {
            return null;
        }
        $from = $instruction->node('from');
        $position = $from?->string('position');
        $life = 'life_zone' === $from?->string('zone') && 'your' === $from->string('owner')
            && in_array($position, ['top', 'top_or_bottom'], true) && null === $from->string('order')
            && null === $target->string('owner') && [] === $target->nodes('filters')
            && ['card'] === $target->strings('categories') && ('top' === $position || 1 === $count);

        return $life || self::otherFace($instruction, $target, $face)
            ? new CostPart(CostPart::TURN_LIFE, $count, $target, either: 'top_or_bottom' === $position, faceUp: $face)
            : null;
    }

    /** « turn 1 of your face-up Life cards face-down »: no `from`, the Life cards of the other face, `your`. */
    private static function otherFace(Node $instruction, Node $target, bool $face): bool
    {
        $filters = $target->nodes('filters');
        $state = $filters[0] ?? null;
        $faced = 1 === count($filters) && 'state' === $state?->string('filter')
            && ($face ? 'face_down' : 'face_up') === $state->node('value')?->string('state')
            && true !== ($state->data['negated'] ?? false);

        return null === $instruction->node('from') && 'your' === $target->string('owner') && $faced
            && ['life_card'] === $target->strings('categories');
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
