<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 8.4.4, 4.8.1, 3.1.2 — what a selector DESIGNATES ON THE FIELD when its instruction applies: the cards of the Leader,
 * Character and Stage areas, and the DON!! cards of the cost area.
 *
 * <a id="le-cote"></a>
 * **The side** (`Selector.owner`): `your` — the seat of the effect; `opponents` — the other; absent — BOTH fields
 * (`document/engine/decks.md`, rule 3: « your » and « your opponent's » are the only restrictions of side); `this` —
 * the card the effect comes from, when it stands in an area of the selector's category (8.4.4.3).
 *
 * <a id="la-categorie"></a>
 * **The category**: `leader` (the Leader area), `character` (the Character area), `leader_or_character` or the pair
 * `leader`, `character` (both), `stage` (the Stage area), `card` — « your [Monkey.D.Luffy] cards » — the three areas
 * (a card of the field, fiche 3.6.5: what an effect in progress applies to never follows a card off the field, 3.1.6,
 * so « cards » of the hand are not read), `don_card` (the seat's own DON!! of the cost area — a DON!! given is
 * neither active nor rested, 4.4.2, and is not designated) — or the opponent's, « Rest up to 1 of your opponent's DON!!
 * cards », chosen like theirs by the player of the effect (8.4.4.3). A NAME alone — « Up to 1 of your [Buggy] gains … », no
 * category — is read as `card`: the three areas, the cards of that name (2.1.2, ADR 0256, `CardFilters::nameOnly()`).
 * An anaphora (`pronoun` with `refersTo`, or a demonstrative « that Character ») designates
 * what the selector it names designated earlier in the same resolution, still on the field.
 *
 * <a id="combien"></a>
 * **How many** (`Selector.quantity`, `Pick`): `exactly_n` — as many as possible up to n (8.4.4.1); `up_to_n` — from 0
 * to n (4.8.1); `all` — every card, no choice; none — the one card `this` or the one Leader, or the anaphora's cards.
 * No legal card is not a skip: the instruction is not carried out (1.3.2).
 *
 * <a id="somme"></a>
 * **A sum on the cards chosen** (`Selector.total`, schema 1.8, with the quantity `chosen`, ADR 0229 — « K.O. your
 * opponent's Characters with a total cost of 4 or less »): the player of the effect DESIGNATES the cards (8.4.4), one
 * at a time — each step offers the cards that still fit in what is left of the total, their characteristic read
 * CURRENT like any filter of a cost or a power (`CardFilters::characteristic()`), never the combinations at once.
 * Lecture B of 8.4.4.1 (« autant que possible »): « Ne rien choisir » — finishing the designation — is offered only
 * once one card is designated; while one card is designable, the first step must designate one. With none, nothing is
 * designated and the instruction is not carried out (1.3.2). The cards designated so far are kept in the resolution
 * under `{selector}.chosen` (`ResolvingEffect::$designated`), the selector designated when the player finishes or
 * nothing fits any more. Whether the player may designate none at all is a question recorded for Raulnet (fiche
 * 3.6.15): the text prints no « up to ».
 *
 * The filters are `CardFilters`', the card of the effect known to them (« other than this Character »). Any other
 * side, category, quantity or key is a gap named by `gap()`.
 */
#[Draft]
final readonly class FieldTargets
{
    private const array SELECTOR = ['id', 'resolved', 'source', 'quantity', 'owner', 'categories', 'filters',
        'total'];
    /** The suffix of the key under which the cards designated so far under a sum are kept ([la somme](#somme)). */
    public const string CHOSEN = '.chosen';
    private const array CATEGORIES = [
        'leader' => [ZoneKind::Leader],
        'character' => [ZoneKind::Character],
        'leader_or_character' => [ZoneKind::Leader, ZoneKind::Character],
        'leader,character' => [ZoneKind::Leader, ZoneKind::Character],
        'stage' => [ZoneKind::Stage],
        'card' => [ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage],
        // #carte-personnage: « your … Character cards » on the field are its Characters (2.2, 3.7.3)
        'character_card' => [ZoneKind::Character],
    ];

    public function __construct(private CardFilters $filters)
    {
    }

    /** What keeps this class from designating `$target` for `$verb`, or null. */
    public static function gap(Node $target, string $verb): ?string
    {
        if (null !== $target->string('refersTo')) {
            return self::anaphora($target)
                ? null
                : sprintf('anaphore `%s` sur `%s`', implode('`, `', $target->strings('categories')), $verb);
        }
        if (isset($target->data['any'])) {
            return self::anyGap($target, $verb);
        }
        if (BattleCards::is($target)) { // BattleCards#carte-du-combat: one card, the rest of the selector read
            return BattleCards::gap($target) ?? self::gap(BattleCards::rest($target), $verb);
        }
        $extra = array_values(array_diff($target->filled(), self::SELECTOR));
        if ([] !== $extra) {
            return sprintf('`%s` d\'un sélecteur de `%s`', implode('`, `', $extra), $verb);
        }

        return self::describedGap($target, $verb)
            ?? (null === $target->node('total') ? self::quantityGap($target, $verb) : self::totalGap($target, $verb));
    }

    /**
     * <a id="plusieurs-descriptions"></a>
     * **Several descriptions** (`Selector.any`, 8.4.4 — « Up to 1 of your Characters or [Silvers Rayleigh] », « Rest up
     * to 1 of your opponent's DON!! cards or Characters with a cost of 4 or less »): ONE quantity, on the cards any of
     * its descriptions designates — each read as a selector of its own (its side, its category, its filters), the
     * cards designated by two of them counted once, in the order of the descriptions. A DON!! among them is chosen
     * like a card, by its identity. Each description must be read whole, or the selector is a gap.
     */
    private static function anyGap(Node $target, string $verb): ?string
    {
        $descriptions = $target->nodes('any');
        $fields = ['id', 'resolved', 'source', 'quantity', 'any'];
        if ([] === $descriptions || [] !== array_diff($target->filled(), $fields)
            || null !== self::quantityGap($target, $verb)) {
            return sprintf('`any` d\'un sélecteur de `%s`', $verb);
        }
        foreach ($descriptions as $description) {
            $plain = [] === array_diff($description->filled(), ['id', 'resolved', 'source', 'owner', 'categories',
                'filters']) && in_array($description->string('owner'), ['your', 'opponents'], true);
            $gap = $plain ? self::describedGap($description, $verb) : '`any` d\'un sélecteur';
            if (null !== $gap) {
                return sprintf('`any` d\'un sélecteur de `%s` (%s)', $verb, $gap);
            }
        }

        return null;
    }

    /** The side, the category and the filters of a selector or of one of its descriptions: their gap, or null. */
    private static function describedGap(Node $target, string $verb): ?string
    {
        $category = self::category($target);
        $owner = $target->string('owner');
        $don = 'don_card' === $category && in_array($owner, ['your', 'opponents'], true)
            && in_array($verb, ['rest', 'set_active'], true);
        if (!$don && !isset(self::CATEGORIES[$category])) {
            return sprintf('cible `%s` de `%s`', $category, $verb);
        }
        if (!in_array($owner, [null, 'your', 'opponents', 'this'], true)) {
            return sprintf('propriétaire `%s` d\'une cible de `%s`', $owner, $verb);
        }
        foreach ($target->nodes('filters') as $filter) {
            $gap = CardFilters::gap($filter, null, true);
            if (null !== $gap) {
                return sprintf('%s sur `%s`', $gap, $verb);
            }
        }

        return null;
    }

    /** [La somme](#somme) — a total read: the quantity `chosen`, a cost or a power `or_less` a number, cards. */
    private static function totalGap(Node $target, string $verb): ?string
    {
        $total = $target->node('total');
        $quantity = $target->node('quantity');
        $read = null !== $total && in_array($total->string('characteristic'), ['cost', 'power'], true)
            && 'or_less' === $total->string('comparator') && null !== $total->int('value')
            && [] === array_diff($total->filled(), ['characteristic', 'comparator', 'value', 'source'])
            && 'chosen' === $quantity?->string('quantity')
            && [] === array_diff($quantity->filled(), ['quantity', 'implicit', 'source'])
            && 'don_card' !== self::category($target);

        return $read ? null : sprintf('`total` d\'un sélecteur de `%s`', $verb);
    }

    /**
     * [La somme](#somme) — the next step of a designation under a sum: the cards that fit in what is left, one at a
     * time; « Ne rien choisir » once one is chosen; nothing when none fits.
     *
     * @param list<string> $candidates the cards the selector designates, filters held
     */
    private function totalPick(GameState $state, ResolvingEffect $current, Node $target, array $candidates): Pick
    {
        $total = $target->node('total') ?? throw new \LogicException('A sum has its total.');
        $characteristic = (string) $total->string('characteristic');
        $chosen = self::chosen($current, $target);
        $left = (int) $total->int('value');
        foreach ($chosen as $id) {
            $left -= (int) $this->value($state, $id, $characteristic);
        }
        $fitting = array_values(array_filter(
            array_diff($candidates, $chosen),
            fn (string $id): bool => ($this->value($state, $id, $characteristic) ?? $left + 1) <= $left,
        ));

        return [] === $chosen ? Pick::exactly(1, $fitting, false) : Pick::upTo(1, $fitting, false);
    }

    /**
     * [La somme](#somme) — what the selector designates after the answer `$ids` to a step: the next card kept with the
     * others (`{selector}.chosen`), or, on « Ne rien choisir » or when nothing more fits, the cards chosen.
     *
     * @param list<string> $ids
     */
    public static function designating(
        ResolvingEffect $current,
        Node $target,
        string $asked,
        array $ids,
    ): ResolvingEffect {
        if (null === $target->node('total') || $asked !== $target->id()) {
            return $current->designating($asked, $ids);
        }
        $chosen = self::chosen($current, $target);

        return [] === $ids
            ? $current->designating($asked, $chosen)
            : $current->designating($asked . self::CHOSEN, [...$chosen, ...$ids]);
    }

    /** @return list<string> the cards designated so far under the sum of `$target` */
    private static function chosen(ResolvingEffect $current, Node $target): array
    {
        return $current->designated[$target->id() . self::CHOSEN] ?? [];
    }

    private function value(GameState $state, string $id, string $characteristic): ?int
    {
        foreach ($state->seats as $side) {
            $card = $side->cardsById()[$id] ?? null;
            if (null !== $card) {
                return $this->filters->characteristic($state, $side->seat, $card, $characteristic);
            }
        }

        return null;
    }

    /**
     * An anaphora read: a pronoun (« it », « them »), or a demonstrative of a category of the field (« that
     * Character », `owner: demonstrative`), or a definite one (« the selected Character », `owner: definite`, after a
     * `choose`) — each designates what the selector it names designated, nothing it would filter.
     */
    private static function anaphora(Node $target): bool
    {
        $read = ['id', 'resolved', 'source', 'categories', 'refersTo'];
        if (in_array($target->string('owner'), ['demonstrative', 'definite'], true)) { // « that » / « the selected »
            return isset(self::CATEGORIES[self::category($target)])
                && [] === array_diff($target->filled(), [...$read, 'owner']);
        }

        return ['pronoun'] === $target->strings('categories') && [] === array_diff($target->filled(), $read);
    }

    /** The cards (or DON!!) `$target` may designate now for the effect resolving: what to choose from. */
    public function pick(GameState $state, ResolvingEffect $current, Node $target, string $verb): Pick
    {
        $referent = $target->string('refersTo');
        if (null !== $referent) {
            $still = array_values(array_intersect($current->designated[$referent] ?? [], self::onField($state)));

            return Pick::exactly(count($still), $still, false);
        }
        $categories = isset($target->data['any']) ? 'any' : self::category($target);
        $candidates = [];
        foreach ('any' === $categories ? $target->nodes('any') : [$target] as $description) {
            $candidates = [...$candidates, ...array_diff(
                $this->described($state, $current, $description, $verb),
                $candidates,
            )];
        }
        if (null !== $target->node('total')) {
            return $this->totalPick($state, $current, $target, $candidates);
        }
        $quantity = $target->node('quantity');
        $value = $quantity?->int('value');

        return match ($quantity?->string('quantity')) {
            'up_to_n' => Pick::upTo((int) $value, $candidates, 'don_card' === $categories),
            'exactly_n' => Pick::exactly((int) $value, $candidates, 'don_card' === $categories),
            default => Pick::exactly(count($candidates), $candidates, false),
        };
    }

    /**
     * The cards (or DON!!) one selector — or one of its descriptions
     * ([plusieurs descriptions](#plusieurs-descriptions)) — designates now.
     *
     * @return list<string>
     */
    private function described(GameState $state, ResolvingEffect $current, Node $target, string $verb): array
    {
        $seat = $current->effect->seat;
        $categories = self::category($target);

        return 'don_card' === $categories
            ? self::dons($state, 'opponents' === $target->string('owner') ? 1 - $seat : $seat, $verb)
            : $this->cards($state, $current, $target, self::CATEGORIES[$categories] ?? []);
    }

    /** The categories of a selector, joined; a name alone (ADR 0256) is `card`, a card of the field of any category. */
    private static function category(Node $target): string
    {
        return CardFilters::nameOnly($target) ? 'card' : implode(',', $target->strings('categories'));
    }

    private static function quantityGap(Node $target, string $verb): ?string
    {
        $quantity = $target->node('quantity');
        $owner = $target->string('owner');
        if (null === $quantity) {
            $one = 'this' === $owner || (['leader'] === $target->strings('categories') && null !== $owner);

            return $one ? null : sprintf('quantité absente sur `%s`', $verb);
        }
        $kind = $quantity->string('quantity');
        $plain = [] === array_diff($quantity->filled(), ['quantity', 'value', 'resolved', 'source', 'implicit']);
        $counted = in_array($kind, ['exactly_n', 'up_to_n'], true) && null !== $quantity->int('value');
        if (!$plain || !($counted || 'all' === $kind) || 'this' === $owner) {
            return sprintf('quantité `%s` sur `%s`', $kind ?? '?', $verb);
        }

        return null;
    }

    /**
     * @param list<ZoneKind> $zones
     *
     * @return list<string>
     */
    private function cards(GameState $state, ResolvingEffect $current, Node $target, array $zones): array
    {
        $seat = $current->effect->seat;
        $owner = $target->string('owner');
        $battle = BattleCards::is($target) ? (BattleCards::card($state, $current->effect->card, $target) ?? '') : null;
        $seats = match ($owner) {
            'your', 'this' => [$seat],
            'opponents' => [1 - $seat],
            default => [0, 1],
        };
        $designated = [];
        foreach ($seats as $side) {
            foreach ($zones as $zone) {
                foreach ($state->seat($side)->zone($zone)->cards as $card) {
                    $mine = ('this' !== $owner || $card->id === $current->effect->card)
                        && (null === $battle || $card->id === $battle); // BattleCards#carte-du-combat
                    $filters = $target->nodes('filters');
                    if ($mine && $this->filters->hold($state, $side, $card, $filters, $current->effect->card)) {
                        $designated[] = $card->id;
                    }
                }
            }
        }

        return $designated;
    }

    /**
     * The seat's DON!! of the cost area that the verb would change: `rest` the active ones, `set_active` the rested
     * ones (1.3.2.1: one already in that state does not change) — interchangeable, in identity order (3.9.2).
     *
     * @return list<string>
     */
    private static function dons(GameState $state, int $seat, string $verb): array
    {
        $from = 'set_active' === $verb ? DonState::Rested : DonState::Active;

        return array_map(static fn (DonCard $don): string => $don->id, $state->seat($seat)->donsIn($from));
    }

    /** @return list<string> both fields' cards of the Leader, Character and Stage areas, and DON!! not in a deck */
    private static function onField(GameState $state): array
    {
        $ids = [];
        foreach ($state->seats as $side) {
            foreach ([ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage] as $zone) {
                array_push($ids, ...$side->zone($zone)->ids());
            }
            foreach ($side->dons as $don) {
                if (DonState::Deck !== $don->state) {
                    $ids[] = $don->id;
                }
            }
        }

        return $ids;
    }
}
