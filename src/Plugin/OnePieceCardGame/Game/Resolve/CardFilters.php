<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\Battle\PrintedPower;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Play\CurrentCost;
use App\Plugin\OnePieceCardGame\Game\Play\PrintedCost;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 2.1 → 2.7, 4.4, 4.9.2 — THE ONE READING of the FILTERS of a selector (`Selector.filters`), judged on one card: all of
 * them must hold (a selector's filters are joined by the conjunction, `document/ast/selector.md`). A filter is judged
 * the same wherever the card is; the ZONE only says which values can be read there (`gap()`): the field (the Leader,
 * Character and Stage areas — `$zone` null) or a zone of cards outside it (the hand, the trash).
 *
 * <a id="les-filtres"></a>
 * | filter | read on | rule |
 * |---|---|---|
 * | `cost` | the CURRENT cost (`Play/CurrentCost`, its permanents and effects in progress) | 2.7.6 |
 * | `power` | the CURRENT power (`Battle/CurrentPower`) — a power printed « - » is 0 | 2.6.3 |
 * | `base_cost`, `base_power` | as printed, or the base an effect or a permanent fixes (the highest) | 4.9.2 |
 * | `state` | `rested` / `active`: the card's orientation — on the field only | 4.4.1 |
 * | `name` | the English name the corpus prints, equal (the artefact's references are English, ADR 0208) — or the name its text gives it ([plus bas](#le-nom-du-texte)) | 2.1.2, 2.1.3 |
 * | `name` of a list | `value.any`, « [King], [Queen], or [Jack] »: the English name printed is ONE of them | 2.1.2 |
 * | `other_than` | a name (or a list): the English name printed is another one | 2.1.2 |
 * | `other_than`, no value | « other than this Character »: not the card the effect comes from | 8.4.4.3 |
 * | `type` | one of the English types printed, equal — or, a list (`value.any`), equal to one of them | 2.4 |
 * | `type_including` | one of the English types printed CONTAINS the quoted text (or one of a list) | 2.4.3.1 |
 * | `attribute` | one of the attributes printed (the corpus' identifiers) | 2.5 |
 * | `color` | one of the colours printed (`OnePieceColor`) | 2.3 |
 * | `multicolored` | no value: two colours printed or more | 2.3.6, 2.3.5 |
 * | `has_keyword` | `trigger` only, off the field: the card prints a `[Trigger]` (a `trigger` section) | 10.1.5 |
 *
 * <a id="autre-que-cette-carte"></a>
 * **`other_than` with no value** is « other than THIS card » by the convention of the compiler
 * (`document/ast/selector.md`): « K.O. all Characters other than this Character ». It is judged against the card the
 * effect comes from, which the reader passes (`$source`); a reader that does not know it — a condition, a cost — reads
 * it as a gap (`gap()` with `$source` false), never as « any card ».
 *
 * An ALTERNATIVE (`FilterAny`, « with the <Special> or <Wisdom> attribute ») holds when one of its filters does.
 * A comparison is `or_less`, `or_more`, `between` two numbers both included (« a cost of 3 to 5 », `valueMax`), or
 * exactly (`equal`, or none). A filter may be `negated`. Any other filter,
 * comparator or key is a gap (`gap()`): the effect is skipped, never executed on a filter this class does not judge.
 *
 * <a id="hors-du-terrain"></a>
 * **A card outside the field.** Its cost and its power are read by the same current readers, and they give the printed
 * number there: no DON!! is given to it, the effects in progress on a card fall when it leaves the field (3.1.6) and
 * none designates a card off it, and the permanents this engine reads modify the card on the field (`this`) or the
 * Leader. A card in the hand or the trash has no orientation that a rule reads (4.4.1): `state` is not judged there.
 * « Has [Trigger] » is the PRINTED text (10.1.5.1: the keyword heads a section of the card), never a keyword carried
 * now (`Effect/CurrentKeywords` reads that, on the field); any other keyword is a gap. ON THE FIELD, a Character
 * « with a [Trigger] » is one that prints it and whose effects are not invalidated: the FAQ (`qa_op05`, `qa_op09`,
 * `qa_op17`) — « If a Character with a [Trigger] is affected by an effect that states "negate the effect", it is no
 * longer treated as having a [Trigger] » (8.2.1.1, `Negations::cardNegated()`).
 * The printed CATEGORY of a card outside the field (`categoryGap()`) is the selector's `card`, `character_card`,
 * `event` or `stage_card` (2.2).
 *
 * <a id="le-nom-du-texte"></a>
 * **A name given by the text** (2.1.3, `alias()`): « Also treat this card's name as [Tony Tony.Chopper] according to
 * the rules » — the card has that name too, by default, in every zone (« y compris lors de la création du deck et quand
 * elles se trouvent dans une zone secrète »): a `name` filter holds for either name, an `other_than` for neither. It
 * is read from the card's own artefact, never from what is in play. The construction of a deck (E2) does not read it.
 *
 * <a id="la-valeur-comptee"></a>
 * **A number COUNTED** (`Count`, « with a cost equal to or less than the total of your and your opponent's Life
 * cards »): the value of a `cost` / `power` filter is the count of the cards its `counted` selector (and each `plus`)
 * designates — the Life cards (`life_card`), the Characters (`character`) or the DON!! of the field (`don_card`) of the
 * player of the effect (`your`) or of the opponent —, `intdiv(sum, divisor) × multiplier + offset`, read at the
 * instant the filter is judged (1.3.6 holds: a number compared, never a number an effect modifies). The player of the
 * effect is the owner of the card the effect comes from: a reader that does not know it (`$source` false) reads the
 * value as a gap, and a card judged without it satisfies nothing.
 *
 * <a id="sans-effet-de-base"></a>
 * **« with no base effect »** (`no_base_effect`, 4.9.2: « de base » is the card text as it is printed): the card prints
 * no effect — neither a text nor a [Trigger] (its artefact compiles none). FAQ `qa_promotion-cards`: a card with
 * only a [Trigger] has a base effect, one with only a [Counter +1000] none, and a power modified by an effect changes
 * nothing; `qa_op06`: a Character whose effect is negated still has its base effect — the printed text is
 * read, never what applies now.
 *
 * <a id="le-tiret"></a>
 * **A power or a cost printed « - » is 0** (`Battle/PrintedPower`, `Play/PrintedCost`, ADR 0253): « with 5000 power or
 * less » holds a Character printed « - », « cost of 1 or less » an Event printed « - ». A card of a category WITHOUT
 * the characteristic (an Event's power, 2.6.2; a Leader's cost, 2.7.5) satisfies no filter on it, negated or not.
 */
#[Draft]
final readonly class CardFilters
{
    /** The printed category each selector category names for a card outside the field; `card` names any (2.2). */
    public const array PRINTED = [
        'card' => null,
        'character_card' => OnePieceCardCategory::Character,
        'event' => OnePieceCardCategory::Event,
        'stage_card' => OnePieceCardCategory::Stage,
    ];

    private const array NUMBERS = ['cost', 'power', 'base_cost', 'base_power'];
    private const array COMPARATORS = [null, 'or_less', 'or_more', 'equal', 'between'];
    private const array NAMED = ['name', 'other_than'];
    private const array TYPED = ['type', 'type_including'];
    private const string MULTICOLORED = 'multicolored';
    private const string NO_BASE_EFFECT = 'no_base_effect';

    public function __construct(
        private PrintedCards $cards,
        private CompiledTexts $texts,
        private CurrentCost $cost,
        private CurrentPower $power,
    ) {
    }

    /**
     * What keeps this class from judging `$filter` on a card of `$zone` (null: the field), or null — `$source`: the
     * reader knows the card the effect comes from ([autre que cette carte](#autre-que-cette-carte)).
     */
    public static function gap(Node $filter, ?ZoneKind $zone = null, bool $source = false): ?string
    {
        if (isset($filter->data['any'])) {
            return self::anyGap($filter, $zone);
        }
        $name = (string) $filter->string('filter');
        if (self::thisOne($filter)) {
            return $source ? null : 'filtre `other_than` sans valeur, la carte de l\'effet inconnue de cette lecture';
        }
        $read = ['id', 'resolved', 'source', 'filter', 'comparator', 'value', 'negated'];
        if ('between' === $filter->string('comparator')) { // « with a cost of 3 to 5 »: both bounds included
            $read[] = 'valueMax';
            $extra = null === $filter->int('valueMax') || null === $filter->int('value') ? ['valueMax'] : [];
        }
        $extra = [...($extra ?? []), ...array_diff($filter->filled(), $read)];
        $counted = in_array($name, self::NUMBERS, true) && null !== self::counted($filter);
        $known = match (true) {
            in_array($name, self::NAMED, true) => null !== self::names($filter),
            in_array($name, self::TYPED, true) => null !== self::types($filter),
            $counted => $source, // #la-valeur-comptee: the player of the effect is known
            self::NO_BASE_EFFECT === $name => null === ($filter->data['value'] ?? null), // #sans-effet-de-base
            default => null !== self::wanted($filter),
        };
        if ([] !== $extra || !$known) {
            return sprintf('filtre `%s`', '' === $name ? '?' : $name);
        }
        if ('state' === $name && null !== $zone) {
            return 'filtre `state` hors du terrain';
        }
        $numeric = in_array($name, self::NUMBERS, true);
        if (!$numeric && null !== $filter->string('comparator')) {
            return sprintf('comparateur du filtre `%s`', $name);
        }

        return $numeric && !in_array($filter->string('comparator'), self::COMPARATORS, true)
            ? sprintf('comparateur `%s` du filtre `%s`', (string) $filter->string('comparator'), $name)
            : null;
    }

    /**
     * A `FilterAny` (« with the <Special> or <Wisdom> attribute »): the card satisfies at least one of its filters,
     * each read by `gap()` for the same zone.
     */
    private static function anyGap(Node $filter, ?ZoneKind $zone): ?string
    {
        if ([] !== array_diff($filter->filled(), ['any', 'resolved', 'source']) || [] === $filter->nodes('any')) {
            return 'filtre `any`';
        }
        foreach ($filter->nodes('any') as $alternative) {
            $gap = self::gap($alternative, $zone);
            if (null !== $gap) {
                return $gap;
            }
        }

        return null;
    }

    /** `other_than` with no value: « other than this card » (selector.md), judged against the effect's card. */
    private static function thisOne(Node $filter): bool
    {
        $plain = [] === array_diff($filter->filled(), ['id', 'resolved', 'source', 'filter', 'negated']);

        return $plain && 'other_than' === $filter->string('filter') && null === ($filter->data['value'] ?? null);
    }

    /**
     * <a id="nom-seul"></a>
     * Whether `$selector` designates by a NAME alone — « If you have [Antlerkov] », « Up to 1 of your [Buggy] gains
     * … »: no category, no zone of its own, a `name` filter. 2.1.2 says which cards « [X] » designates, of any
     * category; ADR 0256 says WHERE: on the field (3.1.2 — the Leader, Character and Stage areas hold the cards of the
     * field, the cost area its DON!!), in a condition as in a target (`Conditions`, `FieldTargets`). A `from` of its
     * instruction names another zone (« Play up to 1 [King] … from your hand », `PlayForms`).
     */
    public static function nameOnly(Node $selector): bool
    {
        $names = array_filter(
            $selector->nodes('filters'),
            static fn (Node $filter): bool => 'name' === $filter->string('filter'),
        );

        return [] === $selector->strings('categories') && null === $selector->node('zone') && [] !== $names;
    }

    /** @param list<string> $categories What keeps a selector of a card OUTSIDE the field from being read, or null. */
    public static function categoryGap(array $categories): ?string
    {
        return 1 === count($categories) && array_key_exists($categories[0], self::PRINTED)
            ? null
            : sprintf('cible `%s` hors du terrain', implode('`, `', $categories));
    }

    /**
     * Whether every filter holds on `$card`, which belongs to `$seat` — each filter read by `gap()` first, for the
     * zone the card is in; `$source` is the identity of the card the effect comes from, when the reader knows it.
     *
     * @param list<Node> $filters
     */
    public function hold(GameState $state, int $seat, CardInstance $card, array $filters, ?string $source = null): bool
    {
        foreach ($filters as $filter) {
            $held = self::thisOne($filter)
                ? (null === $source ? null : $card->id !== $source)
                : $this->holds($state, $seat, $card, $filter, $source);
            if (null === $held) {
                return false; // no such characteristic (an Event's power, a Leader's cost): not satisfied
            }
            if ($held === (true === ($filter->data['negated'] ?? false))) {
                return false;
            }
        }

        return true;
    }

    /**
     * <a id="plusieurs-descriptions"></a>
     * What keeps the DESCRIPTIONS of a selector off the field (`Selector.any`, 8.4.4 — « reveal up to 1 [Sanji] or
     * Event card ») from being read in `$zone`, or null: each a printed category (`categoryGap()`) or a name alone
     * (2.1.2, any category), its filters judged there, no side of its own. The selector designates the cards ANY of
     * them designates, each once (`candidates()`).
     */
    public static function descriptionsGap(Node $target, ZoneKind $zone): ?string
    {
        foreach ($target->nodes('any') as $description) {
            $named = [] === $description->strings('categories') && self::nameOnly($description);
            $gap = [] === array_diff($description->filled(), ['id', 'resolved', 'source', 'categories', 'filters'])
                ? ($named ? null : self::categoryGap($description->strings('categories')))
                : 'champ d\'une description';
            foreach ($description->nodes('filters') as $filter) {
                $gap ??= self::gap($filter, $zone);
            }
            if (null !== $gap) {
                return $gap;
            }
        }

        return [] === $target->nodes('any') ? 'filtre `any`' : null;
    }

    /**
     * The cards of the seat's `$zone` (outside the field) that `$target` designates — its printed category
     * (`categoryGap()` read first), then every filter —, in zone order; [several descriptions](#plusieurs-descriptions)
     * designate the cards any of them does; `$source` the card of the effect, when the reader knows it.
     *
     * @return list<string>
     */
    public function candidates(
        GameState $state,
        int $seat,
        ZoneKind $zone,
        Node $target,
        ?string $source = null,
    ): array {
        if (isset($target->data['any'])) { // #plusieurs-descriptions: the cards of any of them, each once
            $ids = [];
            foreach ($target->nodes('any') as $description) {
                $ids = [...$ids, ...array_diff($this->candidates($state, $seat, $zone, $description, $source), $ids)];
            }
            $order = $state->seat($seat)->zone($zone)->ids();

            return array_values(array_intersect($order, $ids));
        }
        $category = self::PRINTED[$target->strings('categories')[0] ?? 'card'] ?? null;
        $ids = [];
        foreach ($state->seat($seat)->zone($zone)->cards as $card) {
            $printed = $this->cards->card($card->cardNumber)->category;
            if ((null === $category || $category === $printed)
                && $this->hold($state, $seat, $card, $target->nodes('filters'), $source)) {
                $ids[] = $card->id;
            }
        }

        return $ids;
    }

    /**
     * [Le nom du texte](#le-nom-du-texte) — the name `$effect` gives its card, or null: a permanent of the text whose
     * one instruction is `treat_name_as` « also », on the card itself (`this` `card`), a name.
     */
    public static function alias(CompiledEffect $effect): ?string
    {
        $instructions = $effect->instructions();
        $instruction = $instructions[0] ?? null;
        $target = $instruction?->node('target');
        $name = $instruction?->node('name');
        $read = CompiledEffect::TEXT === $effect->section && 1 === count($instructions)
            && 'treat_name_as' === $instruction?->string('verb') && true === ($instruction->data['also'] ?? false)
            && 'this' === $target?->string('owner') && ['card'] === $target->strings('categories')
            && null === $effect->node->node('condition') && [] === $effect->node->nodes('restrictions')
            && 'name' === $name?->string('reference');

        return $read ? $name->string('text') : null;
    }

    /** The printed category of `$card` (2.2). */
    public function category(CardInstance $card): OnePieceCardCategory
    {
        return $this->cards->card($card->cardNumber)->category;
    }

    /**
     * The CURRENT `cost` or `power` of `$card`, which belongs to `$seat` — the one reading of a filter on a number
     * (`Play/CurrentCost`, `Battle/CurrentPower`), that a sum on the cards chosen reads too (`FieldTargets#somme`);
     * null when its category has none.
     */
    public function characteristic(GameState $state, int $seat, CardInstance $card, string $name): ?int
    {
        return $this->number($state, $seat, $card, $name);
    }

    private function holds(GameState $state, int $seat, CardInstance $card, Node $filter, ?string $source): ?bool
    {
        if (isset($filter->data['any'])) {
            $any = array_filter(
                $filter->nodes('any'),
                fn (Node $alternative): bool => $this->hold($state, $seat, $card, [$alternative], $source),
            );

            return [] !== $any;
        }
        $name = (string) $filter->string('filter');
        $wanted = self::wanted($filter);
        if (in_array($name, self::NUMBERS, true)) {
            $counts = self::counted($filter);
            $wanted = null === $counts ? $wanted : $this->countedValue($state, $filter, $counts, $source);
            $value = null === $wanted ? null : $this->number($state, $seat, $card, $name);

            return null === $value ? null : match ($filter->string('comparator')) {
                'between' => $value >= $wanted && $value <= (int) $filter->int('valueMax'),
                'or_less' => $value <= $wanted,
                'or_more' => $value >= $wanted,
                default => $value === $wanted,
            };
        }
        $printed = $this->cards->card($card->cardNumber);
        $colours = array_map(static fn ($colour): string => $colour->value, $printed->colors);

        return match ($name) {
            'state' => $card->orientation === Orientation::from((string) $wanted),
            'name' => [] !== array_intersect($this->cardNames($card->cardNumber), self::names($filter) ?? []),
            'other_than' => [] === array_intersect($this->cardNames($card->cardNumber), self::names($filter) ?? []),
            'type' => [] !== array_intersect(self::types($filter) ?? [], $printed->types),
            'type_including' => [] !== array_filter(
                $printed->types,
                static fn (string $type): bool => [] !== array_filter(
                    self::types($filter) ?? [],
                    static fn (string $text): bool => str_contains($type, $text),
                ),
            ),
            'color' => in_array($wanted, $colours, true),
            self::MULTICOLORED => count(array_unique($colours)) >= 2, // 2.3.6, 2.3.4: several printed colours
            'has_keyword' => $this->printsTrigger($card->cardNumber) && !Negations::cardNegated($state, $card->id),
            self::NO_BASE_EFFECT => [] === $this->texts->effects($card->cardNumber), // #sans-effet-de-base
            default => in_array($wanted, $printed->attributes, true),
        };
    }

    private function number(GameState $state, int $seat, CardInstance $card, string $name): ?int
    {
        $printed = $this->cards->card($card->cardNumber);

        return match ($name) {
            'cost' => null === PrintedCost::value($printed) ? null : $this->cost->of($state, $card),
            'power' => $this->power->of($state, $seat, $card),
            'base_cost' => null === PrintedCost::value($printed) ? null : $this->cost->base($state, $card),
            default => $this->power->base($state, $card),
        };
    }

    /**
     * [La valeur comptée](#la-valeur-comptee) — the selectors a counted value adds (`counted`, then each `plus`), or
     * null when the value is a plain number or a `Count` this class does not read.
     *
     * @return list<Node>|null
     */
    private static function counted(Node $filter): ?array
    {
        $value = $filter->node('value');
        $first = $value?->node('counted');
        if (null === $first || [] !== array_diff($value->filled(), ['counted', 'plus', 'divisor', 'multiplier',
            'offset', 'source']) || (int) ($value->int('divisor') ?? 1) < 1 || null === $value->int('multiplier')) {
            return null;
        }
        $selectors = [$first, ...$value->nodes('plus')];
        foreach ($selectors as $selector) {
            $zone = $selector->node('zone');
            $field = null === $zone || ('field' === $zone->string('zone')
                && [] === array_diff($zone->filled(), ['zone', 'owner', 'source']));
            $plain = [] === array_diff($selector->filled(), ['id', 'resolved', 'source', 'owner', 'categories', 'zone'])
                && $field && in_array(self::countedOwner($selector), ['your', 'opponents'], true)
                && 1 === count($selector->strings('categories'))
                && in_array($selector->strings('categories')[0], ['life_card', 'character', 'don_card'], true);
            if (!$plain) {
                return null;
            }
        }

        return $selectors;
    }

    /**
     * [La valeur comptée](#la-valeur-comptee) — the number now, for the player who owns the card the effect comes
     * from (`$filter`'s `source` card), or null when it is not known.
     *
     * @param list<Node> $selectors
     */
    private function countedValue(GameState $state, Node $filter, array $selectors, ?string $source): ?int
    {
        $owner = null;
        foreach ($state->seats as $side) {
            $owner = null !== $source && isset($side->cardsById()[$source]) ? $side->seat : $owner;
        }
        if (null === $owner) {
            return null;
        }
        $sum = 0;
        foreach ($selectors as $selector) {
            $side = $state->seat('your' === self::countedOwner($selector) ? $owner : 1 - $owner);
            $sum += match ($selector->strings('categories')[0]) {
                'life_card' => $side->zone(ZoneKind::Life)->count(),
                'character' => $side->zone(ZoneKind::Character)->count(),
                default => count($side->dons) - count($side->donsIn(DonState::Deck)),
            };
        }
        $value = $filter->node('value');

        return intdiv($sum, (int) ($value?->int('divisor') ?? 1)) * (int) $value?->int('multiplier')
            + (int) ($value?->int('offset') ?? 0);
    }

    /** The player a counted selector names: its own `owner`, or its zone's (« DON!! cards on your field »). */
    private static function countedOwner(Node $selector): ?string
    {
        return $selector->string('owner') ?? $selector->node('zone')?->string('owner');
    }

    /**
     * 2.4 — the types a `type` / `type_including` filter asks for: one, or each of a list (`value.any`, « {Fish-Man}
     * or {Merfolk} type »), or null when the value is not a type.
     *
     * @return list<string>|null
     */
    private static function types(Node $filter): ?array
    {
        $value = $filter->node('value');
        $listed = null === $value ? [] : $value->nodes('any');
        $types = [];
        foreach ([] === $listed ? [$value] : $listed as $type) {
            $text = 'type' === $type?->string('reference') ? $type->string('text') : null;
            if (null === $text) {
                return null;
            }
            $types[] = $text;
        }

        return $types;
    }

    /** @return list<string> the names of the card numbered `$number`: printed, then given by its text (2.1.3) */
    private function cardNames(string $number): array
    {
        $names = [(string) $this->cards->card($number)->name];
        foreach ($this->texts->effects($number) as $effect) {
            $alias = self::alias($effect);
            if (null !== $alias) {
                $names[] = $alias;
            }
        }

        return $names;
    }

    /** 10.1.5.1 — whether the card prints a `[Trigger]`: its artefact has an effect in the `trigger` section. */
    private function printsTrigger(string $number): bool
    {
        foreach ($this->texts->effects($number) as $effect) {
            if (CompiledEffect::TRIGGER === $effect->section) {
                return true;
            }
        }

        return false;
    }

    /**
     * 2.1.2 — the names a `name` / `other_than` filter asks for: one name, or each of a list (`value.any`, « [King],
     * [Queen], or [Jack] »), or null when the value is not a name.
     *
     * @return list<string>|null
     */
    private static function names(Node $filter): ?array
    {
        $value = $filter->node('value');
        $listed = null === $value ? [] : $value->nodes('any');
        $names = [];
        foreach ([] === $listed ? [$value] : $listed as $name) {
            $text = 'name' === $name?->string('reference') ? $name->string('text') : null;
            if (null === $text) {
                return null;
            }
            $names[] = $text;
        }

        return $names;
    }

    /** The value a filter asks for — a number, an orientation, a type, an attribute, a colour — or null. */
    private static function wanted(Node $filter): int|string|null
    {
        $name = (string) $filter->string('filter');
        if (in_array($name, self::NUMBERS, true)) {
            return $filter->int('value');
        }
        $value = $filter->node('value');
        $state = $value?->string('state');
        $reference = $value?->string('reference');
        $text = $value?->string('text');

        return match (true) {
            'state' === $name => in_array($state, ['rested', 'active'], true) ? $state : null,
            in_array($name, self::TYPED, true) => 'type' === $reference ? $text : null,
            'attribute' === $name => $value?->string('attribute'),
            'color' === $name => $value?->string('color'),
            'has_keyword' === $name => 'trigger' === $value?->string('keyword') ? 'trigger' : null,
            self::MULTICOLORED === $name => null === $value ? self::MULTICOLORED : null,
            default => null,
        };
    }
}
