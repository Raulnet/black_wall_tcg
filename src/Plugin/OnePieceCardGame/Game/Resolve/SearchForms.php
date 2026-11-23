<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * The FORMS of a search in the deck, as the artefact writes them — « Look at 4 cards from the top of your deck; reveal
 * up to 1 card with the <Wisdom> attribute and add it to your hand. Then, place the rest at the bottom of your deck in
 * any order. » — and the gap for any other form. Applied by `Search`.
 *
 * <a id="les-formes-de-la-recherche"></a>
 * | instruction | form read | rule |
 * |---|---|---|
 * | `look_at` | `exactly_n` cards `from` the TOP of the player's deck, no filter | 11.3.1, 11.3.2 |
 * | `reveal` | `exactly_n` or `up_to_n` cards whose `refersTo` is the target of an earlier `look_at` of the effect, a printed category and filters (`CardFilters`) | 11.2.1, 8.4.4.4 |
 * | `add` | an anaphora (`refersTo`) to the target of an earlier `reveal`, `to` the player's hand | 3.2.3, 11.2.1 |
 * | `add` | `exactly_n` / `up_to_n` cards of an earlier `look_at` (`refersTo`), filtered, to the hand | 11.2.1 |
 * | `place` | `rest_of_cards` of an earlier `look_at`, `to` the BOTTOM of the player's deck, `any_order` | 3.1.7, 3.1.8 |
 * | `place` | « the rest » or « them » of a `look_at`, TOP OR BOTTOM of the deck, `perCard`, `any_order` | ADR 0277 |
 * | `place` | `exactly_n` cards `from` the hand, TOP OR BOTTOM of the deck, `perCard`, `any_order` | ADR 0308 |
 * | `return` | « them » of a `look_at`, TOP OR BOTTOM of the deck, `perCard`, `any_order`, as `place` | ADR 0277 |
 * | `trash` | `rest_of_cards` of an earlier `look_at`, no zone: to the player's trash | 3.1.7, 3.5.2 |
 *
 * **A `reveal` by a name alone** — « reveal up to 1 [Monkey.D.Luffy] », no category — designates among the cards
 * looked at the ones of that name, of any category (2.1.2): its zone is the anaphora's, not the field a name alone
 * designates elsewhere (`CardFilters::nameOnly()`, ADR 0256). A `reveal` in the branch of an
 * alternative (`Alternative`) is read the same; the `add` whose anaphora names the alternative adds what its branch
 * revealed.
 *
 * **The source of a `reveal` is read, never guessed**: a `reveal` after a `look_at` that has neither `refersTo` nor
 * `from` is the compiler's gap (`EffectCheck`, cause `ast`); one with a `from` is a gap here, the engine reading the
 * looked cards only through the anaphora. A `place` to the top only, or `top_or_bottom` not card by card, is a gap.
 */
#[Draft]
final class SearchForms
{
    public const array VERBS = ['look_at', 'reveal', 'place'];
    public const string REST = 'rest_of_cards';
    /** « … and return them to the top or bottom of the deck in any order »: the `place` card by card. */
    private const string RETURN = 'return';

    private const array INSTRUCTION = ['id', 'resolved', 'source', 'link', 'optional', 'condition', 'verb', 'target'];
    private const array SELECTOR = ['id', 'resolved', 'source', 'quantity', 'categories'];

    /** Whether `Search` applies the instruction: a search verb, or a `trash` / `add` of an anaphora. */
    public static function handles(Node $instruction): bool
    {
        $verb = $instruction->string('verb');

        return (in_array($verb, self::VERBS, true) && !FieldVerbForms::placedFromField($instruction))
            || (in_array($verb, ['trash', 'add'], true) && null !== $instruction->node('target')?->string('refersTo'))
            || (self::RETURN === $verb && self::topOrBottom($instruction));
    }

    /**
     * @param list<Node> $earlier the instructions of the same effect before this one
     */
    public static function gap(Node $instruction, array $earlier): ?string
    {
        $target = $instruction->node('target');
        if (null === $target) {
            return sprintf('`%s` sans cible', (string) $instruction->string('verb'));
        }

        if ('place' === $instruction->string('verb') && null !== $instruction->node('from')) {
            return self::fromHand($instruction) ? self::handPlaced($instruction, $target) : '`place` d\'une autre zone';
        }

        return match ($instruction->string('verb')) {
            'look_at' => self::lookAt($instruction, $target),
            'reveal' => self::reveal($instruction, $target, $earlier),
            'add' => self::added($instruction, $target, $earlier),
            default => self::rest($instruction, $target, $earlier),
        };
    }

    /**
     * The verb of the earlier instruction whose target `$referent` names, or null.
     *
     * @param list<Node> $earlier
     */
    public static function referent(?string $referent, array $earlier): ?string
    {
        foreach ($earlier as $instruction) {
            if (null !== $referent && $instruction->node('target')?->id() === $referent) {
                return $instruction->string('verb');
            }
            if (null !== $referent && $instruction->id() === $referent && Alternative::is($instruction)) {
                return self::branchesVerb($instruction);
            }
        }

        return null;
    }

    /** The verb every branch of an alternative performs — each a single instruction —, or null. */
    private static function branchesVerb(Node $alternative): ?string
    {
        $verbs = [];
        foreach (Alternative::branches($alternative) as $branch) {
            $verbs[] = 1 === count($branch) ? $branch[0]->string('verb') : null;
        }
        $verbs = array_values(array_unique($verbs));

        return 1 === count($verbs) ? $verbs[0] : null;
    }

    private static function lookAt(Node $instruction, Node $target): ?string
    {
        $from = $instruction->node('from');
        $quantity = $target->node('quantity');

        return self::extra($instruction, [...self::INSTRUCTION, 'from'])
            ?? (self::top($from, 'deck_zone', 'top') && null === $from?->string('order')
                ? null : sprintf('`look_at` de `%s`', $from?->string('zone') ?? '?'))
            ?? self::extraSelector($target, self::SELECTOR, 'look_at')
            ?? (['card'] === $target->strings('categories') && 'exactly_n' === $quantity?->string('quantity')
                && null !== $quantity->int('value') ? null : 'cible ou quantité d\'un `look_at`');
    }

    /** @param list<Node> $earlier */
    private static function reveal(Node $instruction, Node $target, array $earlier): ?string
    {
        $from = $instruction->node('from');
        if (null !== $from) {
            return sprintf('source `from` d\'un `reveal` (`%s`)', $from->string('zone') ?? '?');
        }
        if ('look_at' !== self::referent($target->string('refersTo'), $earlier)) {
            return '`reveal` hors d\'une recherche';
        }
        $named = [] === $target->strings('categories') && CardFilters::nameOnly($target); // 2.1.2, any category
        $gap = self::extra($instruction, self::INSTRUCTION)
            ?? self::extraSelector($target, [...self::SELECTOR, 'filters', 'refersTo'], 'reveal')
            ?? ($named ? null : CardFilters::categoryGap($target->strings('categories')));
        foreach ($target->nodes('filters') as $filter) {
            $gap ??= CardFilters::gap($filter, ZoneKind::Deck);
        }
        $quantity = $target->node('quantity');

        return $gap ?? (in_array($quantity?->string('quantity'), ['exactly_n', 'up_to_n'], true)
            && null !== $quantity->int('value') ? null : 'quantité d\'un `reveal`');
    }

    /**
     * « … and add it to your hand » (the card revealed), or « look at 3 cards … and add up to 1 card to your hand » —
     * the cards looked at, chosen by their number and filters among those still in the deck; moved from the deck to
     * the hand, both secret zones, the card is revealed (11.2.1): the fact `respond_to_effect` names it.
     *
     * @param list<Node> $earlier
     */
    private static function added(Node $instruction, Node $target, array $earlier): ?string
    {
        $referent = self::referent($target->string('refersTo'), $earlier);
        if (!in_array($referent, ['reveal', 'look_at'], true)) {
            return 'anaphore sur `add`';
        }
        $read = ['id', 'resolved', 'source', 'categories', 'refersTo'];
        $gap = self::extra($instruction, [...self::INSTRUCTION, 'to'])
            ?? self::extraSelector($target, 'look_at' === $referent ? [...$read, 'quantity', 'filters'] : $read, 'add')
            ?? (self::top($instruction->node('to'), 'hand_zone', null) ? null : '`add` d\'une carte révélée hors de la main');
        if (null !== $gap || 'reveal' === $referent) {
            return $gap;
        }
        $gap = CardFilters::categoryGap($target->strings('categories'));
        foreach ($target->nodes('filters') as $filter) {
            $gap ??= CardFilters::gap($filter, ZoneKind::Deck);
        }
        $quantity = $target->node('quantity');

        return $gap ?? (in_array($quantity?->string('quantity'), ['exactly_n', 'up_to_n'], true)
            && null !== $quantity->int('value') ? null : 'quantité d\'un `add` des cartes regardées');
    }

    /**
     * ADR 0277, 0280, 0308 — a `place` to the top or the bottom of the player's deck, card by card, in any order:
     * « your deck », or « the deck » the cards were looked at in (ADR 0280), which is the player's.
     */
    public static function topOrBottom(Node $instruction): bool
    {
        $to = $instruction->node('to');

        return in_array($instruction->string('verb'), ['place', self::RETURN], true)
            && 'deck_zone' === $to?->string('zone')
            && in_array($to->string('owner'), ['your', null], true) && 'top_or_bottom' === $to->string('position')
            && 'any_order' === $to->string('order') && true === ($to->data['perCard'] ?? false);
    }

    /** ADR 0308 — a `place` of cards of the player's hand. */
    public static function fromHand(Node $instruction): bool
    {
        return self::top($instruction->node('from'), 'hand_zone', null);
    }

    /** ADR 0308 — « place 2 cards from your hand at the top or bottom of your deck in any order ». */
    private static function handPlaced(Node $instruction, Node $target): ?string
    {
        $quantity = $target->node('quantity');

        return self::extra($instruction, [...self::INSTRUCTION, 'from', 'to'])
            ?? self::extraSelector($target, self::SELECTOR, 'place')
            ?? (['card'] === $target->strings('categories') && 'exactly_n' === $quantity?->string('quantity')
                && null !== $quantity->int('value') ? null : 'cible ou quantité d\'un `place` de la main')
            ?? (self::topOrBottom($instruction) ? null : '`place` de la main hors du dessus ou du dessous du deck');
    }

    /** @param list<Node> $earlier */
    private static function rest(Node $instruction, Node $target, array $earlier): ?string
    {
        $verb = (string) $instruction->string('verb');
        $pronoun = ['pronoun'] === $target->strings('categories') && self::topOrBottom($instruction);
        if (([self::REST] !== $target->strings('categories') && !$pronoun)
            || 'look_at' !== self::referent($target->string('refersTo'), $earlier)) {
            return sprintf('anaphore sur `%s`', $verb);
        }
        $selector = self::extraSelector($target, ['id', 'resolved', 'source', 'categories', 'refersTo', 'owner'], $verb);
        if ('trash' === $verb) {
            return self::extra($instruction, self::INSTRUCTION) ?? $selector;
        }
        $to = $instruction->node('to');

        $placed = (self::top($to, 'deck_zone', 'bottom') && 'any_order' === $to?->string('order'))
            || self::topOrBottom($instruction);

        return self::extra($instruction, [...self::INSTRUCTION, 'to']) ?? $selector
            ?? ($placed ? null : sprintf(
                '`place` vers `%s` `%s` `%s`',
                $to?->string('zone') ?? '?',
                $to?->string('position') ?? '-',
                $to?->string('order') ?? '-',
            ));
    }

    /** A zone of the player's own, at the position given. */
    private static function top(?Node $zone, string $kind, ?string $position): bool
    {
        return $kind === $zone?->string('zone') && 'your' === $zone->string('owner')
            && $position === $zone->string('position');
    }

    /** @param list<string> $read */
    private static function extra(Node $instruction, array $read): ?string
    {
        $extra = array_values(array_diff($instruction->filled(), $read));

        return [] === $extra
            ? null
            : sprintf('champ `%s` sur `%s`', implode('`, `', $extra), (string) $instruction->string('verb'));
    }

    /** @param list<string> $read */
    private static function extraSelector(Node $target, array $read, string $verb): ?string
    {
        $extra = array_values(array_diff($target->filled(), $read));

        return [] === $extra ? null : sprintf('`%s` d\'un sélecteur de `%s`', implode('`, `', $extra), $verb);
    }
}
