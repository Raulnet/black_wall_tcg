<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Cost\Restrictions;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\SeatState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 4.10.1, 8.3.3 — the « si » of an instruction (`Instruction.condition`), read on the state at the moment its clause
 * is reached. A condition is a leaf or an `and` / `or` of conditions (`document/ast/schema.md`).
 *
 * <a id="les-feuilles"></a>
 * The leaves this engine evaluates, and only them — any other is a gap (`gap()`), and the effect is skipped:
 * - **a player HAS a number of cards** (`self_player has 2 or less life_card`): the subject a player (`self_player` is
 *   the player of the effect, 8.4.4.3), the object a selector counted — `life_card` (the Life, 3.10),
 *   `character` (the Character area, 3.7), `card` in a named zone of that player (hand, trash, deck, Life), `don_card`
 *   on the field (every DON!! not in the DON!! deck, given ones included, 3.1.2, ADR 0230), `card` of the field in one
 *   orientation ([cartes épuisées](#cartes-epuisees)); the counted selector may name the player's own side
 *   (« the number of YOUR Characters »); its comparison
 *   `or_less`, `or_more`, or none (exactly) — to a printed number, or to a number computed from a second count
 *   ([deux comptes](#deux-comptes), `Count.offset`);
 * - <a id="compte-filtre"></a>**with FILTERS** (« if you have 2 or more Characters with a cost of 8 or more »): only
 *   the cards of the counted zone that satisfy every filter are counted, each judged by `CardFilters` — the one
 *   reading of the filters, the cost read CURRENT — for `character` (a « Personnage » is a card of the Character area,
 *   2.2.4.1) and `card` in the hand or the trash, the open zones a filter reads; read only when a field reader is
 *   given, like an existence. A filter `CardFilters` does not judge there stays a gap that names it;
 * - <a id="carte-nommee"></a>**a card named alone** (« If you have [Antlerkov] »): no category, no zone, no number —
 *   at least one card of that name (2.1.2) among the player's cards ON THE FIELD (ADR 0256): the Leader, Character
 *   and Stage areas, the cards of the field (3.1.2; its cost area holds DON!! only). A card in the hand, the deck or
 *   the trash does not satisfy it. Read only when a field reader is given, like the filters of a count;
 * - **your Leader HAS an attribute or a type** (`your leader has attribute=sagesse`, `type={X}`): the attribute
 *   (2.5) among the printed ones, the type (2.4) equal to one printed on the English face, the artefact's references
 *   being English (ADR 0208).
 * - <a id="tour"></a>**a turn** (`ConditionLeaf.turn`, schema 1.8 — « and if it is your opponent's turn »): no
 *   subject, no object, the predicate `is`; `your_turn` holds during the turn of the effect's player (10.2.11.1),
 *   `opponents_turn` during the other's (10.2.12.1) — read by `Cost/Restrictions::turn()`, the reading of
 *   `[Your Turn]` and `[Opponent's Turn]`;
 * - **an `is`**: the existence of a Character on the field, the Leader's name and « this Character was played on
 *   this turn », `IsConditions'` — the last needs the card of the effect (`holds()`'s `$card`).
 * - **a battle already happened** (ADR 0306, « If this Leader battles your opponent's Character during this turn »):
 *   `BattledCondition`, the card of the effect needed too.
 * - **what the effect has done** — the card an earlier instruction designated (« If the revealed card has a cost of 4
 *   or more »), and « If you do » (`did`): `DesignatedConditions`.
 * A leaf may be `negated`.
 */
#[Draft]
final readonly class Conditions
{
    private const array COUNTED = ['life_card', 'character', 'card', 'don_card'];
    /** The comparisons of a count with a number computed ([deux comptes](#deux-comptes)): `equal` written as such. */
    private const array COMPARED = ['or_less', 'or_more', 'equal'];
    /** The counted zones whose cards a filter is judged in (`CardFilters`): null is the field (the Character area). */
    private const array FILTERED = [ZoneKind::Character->value => null, ZoneKind::Hand->value => ZoneKind::Hand,
        ZoneKind::Trash->value => ZoneKind::Trash];
    /** The areas of the field that hold cards (3.1.2), where a card named alone is had (ADR 0256). */
    private const array FIELD = [ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage];
    /** [Les cartes épuisées](#cartes-epuisees): the cards of a player's field in one orientation, DON!! included. */
    private const string FIELD_CARDS = 'field_cards';

    private IsConditions $is;
    private DesignatedConditions $designated;

    /**
     * `$field`: what reads an existence condition (`IsConditions`) and the filters of a counted selector; with none,
     * both are gaps.
     */
    public function __construct(private PrintedCards $cards, private ?CardFilters $field = null)
    {
        $this->is = new IsConditions($cards, $field);
        $this->designated = new DesignatedConditions($field);
    }

    public function gap(Node $condition): ?Gap
    {
        $operator = $condition->string('operator');
        if (null !== $operator) {
            return $this->operandsGap($condition, $operator);
        }
        $node = $condition->id();
        if (null !== $condition->string('turn')) {
            return self::turnGap($condition);
        }
        if (BattledCondition::PREDICATE === $condition->string('predicate')) {
            return BattledCondition::gap($condition);
        }
        if (DesignatedConditions::handles($condition) || DesignatedConditions::did($condition)) {
            return $this->designated->gap($condition);
        }
        $read = ['id', 'resolved', 'source', 'subject', 'predicate', 'object', 'negated'];
        $extra = array_diff($condition->filled(), $read);
        if ([] !== $extra) {
            return Gap::engine(sprintf('champ `%s` d\'une condition', implode('`, `', $extra)), $node);
        }
        $predicate = $condition->string('predicate');
        if ('is' === $predicate) {
            return $this->is->gap($condition);
        }
        if (IsConditions::INCLUDES === $predicate) {
            return $this->is->includesGap($condition);
        }
        if ('has' !== $predicate) {
            return Gap::engine(sprintf('condition `%s`', $predicate ?? 'sans prédicat'), $node);
        }

        if (HasValueConditions::handles($condition)) { // « If this Character has 7000 power or more »
            $form = null === $this->field ? 'condition « a » d\'une valeur sans lecteur du terrain'
                : HasValueConditions::gap($condition);

            return null === $form ? null : Gap::engine($form, $node);
        }

        return null !== $this->player($condition) ? $this->countGap($condition) : $this->leaderGap($condition);
    }

    /** `$card`: the card of the effect, when the reader knows it (« this Character was played on this turn »). */
    public function holds(GameState $state, int $seat, Node $condition, ?string $card = null): bool
    {
        $operator = $condition->string('operator');
        if (null !== $operator) {
            $values = array_map(
                fn (Node $operand): bool => $this->holds($state, $seat, $operand, $card),
                $condition->nodes('operands'),
            );

            return 'and' === $operator ? !in_array(false, $values, true) : in_array(true, $values, true);
        }
        $player = $this->player($condition);
        $turn = $condition->string('turn');
        $held = match (true) {
            null !== $turn => null === Restrictions::turn($state, $seat, $turn),
            BattledCondition::PREDICATE === $condition->string('predicate')
                => BattledCondition::holds($state, $seat, $card),
            DesignatedConditions::handles($condition) => $this->designated->holds($state, $condition),
            DesignatedConditions::did($condition) => throw new \LogicException('« If you do » is the executor\'s.'),
            in_array($condition->string('predicate'), ['is', IsConditions::INCLUDES], true)
                => $this->is->holds($state, $seat, $condition, $card),
            HasValueConditions::handles($condition) && null !== $this->field
                => HasValueConditions::holds($this->field, $state, $seat, $condition, $card),
            null === $player => $this->leaderHas($state, $seat, $condition),
            default => $this->counts($state, $seat, $player, $condition, $card),
        };

        return $held !== (true === ($condition->data['negated'] ?? false));
    }

    /** [Above](#tour) — the leaf of a turn, read in full: `is`, no subject, no object, a turn the engine reads. */
    private static function turnGap(Node $condition): ?Gap
    {
        $read = ['id', 'resolved', 'source', 'predicate', 'turn', 'negated'];

        return 'is' !== $condition->string('predicate') || [] !== array_diff($condition->filled(), $read)
            || !in_array($condition->string('turn'), ['your_turn', 'opponents_turn'], true)
            ? Gap::engine(sprintf('condition de tour `%s`', (string) $condition->string('turn')), $condition->id())
            : null;
    }

    private function operandsGap(Node $condition, string $operator): ?Gap
    {
        if (!in_array($operator, ['and', 'or'], true)) {
            return Gap::engine(sprintf('opérateur `%s` d\'une condition', $operator), $condition->id());
        }
        foreach ($condition->nodes('operands') as $operand) {
            $gap = DesignatedConditions::did($operand)
                ? Gap::engine('« if you do » dans une condition composée', $operand->id())
                : $this->gap($operand);
            if (null !== $gap) {
                return $gap;
            }
        }

        return null;
    }

    /**
     * « If your opponent has A Character with 10000 power or more »: the article `indefinite` and no number — one or
     * more of the counted cards (the count is the one of the selector, at least 1).
     */
    private static function indefinite(Node $object): bool
    {
        return 'indefinite' === $object->string('owner') && null === $object->node('quantity');
    }

    /** « If you have ANY DON!! cards given »: the quantity `any_number`, no number — one or more counted cards. */
    private static function any(?Node $quantity): bool
    {
        return 'any_number' === $quantity?->string('quantity') && null === $quantity->int('value')
            && null === $quantity->string('comparator');
    }

    /**
     * <a id="les-don-comptees"></a>
     * **The DON!! counted** — « If you have 2 or more active DON!! cards », « If your opponent has any DON!! cards
     * given »: the DON!! of the player's field, printed with or without « on your field », and with one `state` filter
     * the ones in that state — `active` or `rested` in the cost area (4.4.1), `given` to a card (6.5.5). The state of
     * the one filter, or null when the filters are not that.
     *
     * @param list<Node> $filters
     */
    private static function donState(array $filters): ?DonState
    {
        $filter = $filters[0] ?? null;
        $state = DonState::tryFrom((string) $filter?->node('value')?->string('state'));
        $plain = 1 === count($filters) && 'state' === $filter?->string('filter')
            && true !== ($filter->data['negated'] ?? false);

        return $plain && in_array($state, [DonState::Active, DonState::Rested, DonState::Given], true) ? $state : null;
    }

    /**
     * <a id="cartes-epuisees"></a>
     * **« If you have 8 or more rested cards »** — the category `card`, no zone, one `state` filter (4.4.1): the cards
     * of the player's FIELD in that orientation — its Leader, Characters and Stage, and its DON!! of the cost area
     * (3.1.2: the cost area is of the field). FAQ `qa_op06`: « 7 rested cards on my field » and one DON!!
     * rested to pay make 8. A DON!! given to a card is in no orientation of its own (6.5.5): not counted. The
     * orientation of the one filter, or null when the filters are not that.
     *
     * @param list<Node> $filters
     */
    private static function orientation(array $filters): ?Orientation
    {
        $filter = $filters[0] ?? null;
        $plain = 1 === count($filters) && 'state' === $filter?->string('filter')
            && true !== ($filter->data['negated'] ?? false)
            && [] === array_diff($filter->filled(), ['resolved', 'source', 'filter', 'value']);

        return $plain ? Orientation::tryFrom((string) $filter->node('value')?->string('state')) : null;
    }

    /** [Above](#cartes-epuisees) — how many cards of `$side`'s field are in `$orientation`, its cost area too. */
    private static function inOrientation(SeatState $side, Orientation $orientation): int
    {
        $count = count($side->donsIn(Orientation::Rested === $orientation ? DonState::Rested : DonState::Active));
        foreach (self::FIELD as $zone) {
            foreach ($side->zone($zone)->cards as $card) {
                $count += $orientation === $card->orientation ? 1 : 0;
            }
        }

        return $count;
    }

    /** `self_player` or `opponent_player` when the subject is a player, null otherwise. */
    private function player(Node $condition): ?string
    {
        $categories = $condition->node('subject')?->strings('categories') ?? [];

        return 1 === count($categories) && in_array($categories[0], ['self_player', 'opponent_player'], true)
            ? $categories[0]
            : null;
    }

    private function countGap(Node $condition): ?Gap
    {
        $object = $condition->node('object');
        $node = $condition->id();
        $subjectKeys = array_diff(
            $condition->node('subject')?->filled() ?? [],
            ['id', 'resolved', 'source', 'categories'],
        );
        if (null === $object || [] !== $subjectKeys) {
            return Gap::engine('condition « a » sans sélecteur compté', $node);
        }
        $categories = $object->strings('categories');
        if ([] === $categories && CardFilters::nameOnly($object)) {
            return $this->namedGap($object, $node);
        }
        if (1 !== count($categories) || !in_array($categories[0], self::COUNTED, true)) {
            return Gap::engine(sprintf('compte de `%s` dans une condition', implode('`, `', $categories)), $node);
        }
        $indefinite = self::indefinite($object);
        $read = ['id', 'resolved', 'source', 'quantity', 'categories', 'zone', 'filters'];
        $side = 'self_player' === $this->player($condition) ? 'your' : 'opponents'; // « the number of YOUR Characters »
        $read = $indefinite || $side === $object->string('owner') ? [...$read, 'owner'] : $read;
        $givenTo = $object->node(GivenDons::FIELD); // GivenDons#donnees-a-une-carte: DON!! given to a card designated
        $given = DonState::Given === self::donState($object->nodes('filters'));
        if (null !== $givenTo && null !== $this->field && $given) {
            $form = GivenDons::gap($givenTo, $side);
            $read = null === $form ? [...$read, GivenDons::FIELD] : $read;
        }
        $extra = array_diff($object->filled(), $read);
        if ([] !== $extra) {
            return Gap::engine(sprintf('`%s` d\'un sélecteur compté', implode('`, `', $extra)), $node);
        }
        $owner = $object->node('zone')?->string('owner');
        $own = 'self_player' === $this->player($condition) ? 'your' : 'their';
        $counted = $this->zoneCounted($categories[0], $object->node('zone'));
        $unoriented = self::FIELD_CARDS === $counted && null === self::orientation($object->nodes('filters'));
        if (null === $counted || $unoriented || !in_array($owner, [null, $own], true)) {
            return Gap::engine(sprintf('zone du compte de `%s`', $categories[0]), $node);
        }
        $filters = $this->filtersGap($object, $counted);
        if (null !== $filters) {
            return Gap::engine($filters, $node);
        }
        $quantity = $object->node('quantity');
        $comparator = $quantity?->string('comparator');
        if ($indefinite || self::any($quantity)) {
            return null;
        }
        $computed = $quantity?->node('value');
        if ('exactly_n' === $quantity?->string('quantity') && null !== $computed) {
            return null === $this->computedCount($computed) || !in_array($comparator, [null, ...self::COMPARED], true)
                ? Gap::engine('quantité calculée d\'un sélecteur compté', $node)
                : null;
        }
        if ('exactly_n' !== $quantity?->string('quantity') || null === $quantity->int('value')
            || !in_array($comparator, [null, 'or_less', 'or_more'], true)) {
            return Gap::engine('quantité d\'un sélecteur compté', $node);
        }

        return null;
    }

    /**
     * <a id="deux-comptes"></a>1.3.6 — a quantity COMPUTED from a second count (`Count`, schema 1.8: « the number of
     * DON!! cards on your field is at least 6 less than the number on your opponent's field »): the counted selector
     * — one category this class counts, no filter, in a zone of `your` or `opponents` it reads, or with no zone the
     * selector's own owner (« If you have less Life cards than your opponent ») — then
     * `intdiv(count, divisor) × multiplier + offset`, never clamped: it is a number compared, not a number of a card
     * that an effect modifies (1.3.6 makes such a number 0 only « sauf dans les cas où les informations sont ajoutées
     * ou soustraites »). The DON!! of a field are all of its DON!! out of the DON!! deck, given ones included
     * (ADR 0230). The counted selector's category, zone and owner, or null when this class does not read it.
     *
     * @return array{0: string, 1: ?Node, 2: string}|null
     */
    private function computedCount(Node $value): ?array
    {
        $counted = $value->node('counted');
        $zone = $counted?->node('zone');
        $categories = $counted?->strings('categories') ?? [];
        $owner = (string) ($zone?->string('owner') ?? $counted?->string('owner')); // « than your opponent »
        $fields = ['id', 'resolved', 'source', 'categories', null === $zone ? 'owner' : 'zone'];
        $plain = [] === array_diff($value->filled(), ['counted', 'divisor', 'multiplier', 'offset', 'source'])
            && [] === array_diff($counted?->filled() ?? [], $fields)
            && [] === array_diff($zone?->filled() ?? [], ['zone', 'owner', 'source'])
            && (int) ($value->int('divisor') ?? 1) > 0 && null !== $value->int('multiplier');
        if (!$plain || 1 !== count($categories) || !in_array($categories[0], self::COUNTED, true)
            || !in_array($owner, ['your', 'opponents'], true)
            || in_array($this->zoneCounted($categories[0], $zone), [null, self::FIELD_CARDS], true)) {
            return null;
        }

        return [$categories[0], $zone, $owner];
    }

    /** [Above](#deux-comptes) — the number the count compares to, on the state now. */
    private function computedValue(GameState $state, int $seat, Node $value): int
    {
        [$category, $zone, $owner] = $this->computedCount($value)
            ?? throw new \LogicException('A computed quantity is read before it is counted.');
        $side = $state->seat('your' === $owner ? $seat : 1 - $seat);
        $counted = $this->counted($state, $side, $category, $zone, [], null);

        return intdiv($counted, (int) ($value->int('divisor') ?? 1)) * (int) $value->int('multiplier')
            + (int) ($value->int('offset') ?? 0);
    }

    /** « If you have [X] » (ADR 0256): a name alone, no number, its filters judged on the field (`CardFilters`). */
    private function namedGap(Node $object, ?string $node): ?Gap
    {
        $extra = array_diff($object->filled(), ['id', 'resolved', 'source', 'filters']);
        if (null === $this->field) {
            return Gap::engine('carte désignée par son nom, sans lecteur du terrain', $node);
        }
        if ([] !== $extra) {
            return Gap::engine(sprintf('`%s` d\'une carte désignée par son nom', implode('`, `', $extra)), $node);
        }
        foreach ($object->nodes('filters') as $filter) {
            $gap = CardFilters::gap($filter);
            if (null !== $gap) {
                return Gap::engine(sprintf('%s d\'une carte désignée par son nom', $gap), $node);
            }
        }

        return null;
    }

    /** What keeps the filters of a counted selector from being judged in the zone `$counted`, or null. */
    private function filtersGap(Node $object, string $counted): ?string
    {
        $filters = $object->nodes('filters');
        if ([] === $filters) {
            return null;
        }
        if ('field' === $counted) { // #les-don-comptees: one state of a DON!!, nothing else
            return null === self::donState($filters) ? '`filters` d\'un compte de DON!!' : null;
        }
        if (self::FIELD_CARDS === $counted) { // #cartes-epuisees: one orientation, nothing else
            return null === self::orientation($filters) ? '`filters` d\'un compte des cartes du terrain' : null;
        }
        if (null === $this->field || !array_key_exists($counted, self::FILTERED)) {
            return '`filters` d\'un sélecteur compté';
        }
        foreach ($filters as $filter) {
            $gap = CardFilters::gap($filter, self::FILTERED[$counted], true); // the card of the effect: `holds()`
            if (null !== $gap) {
                return sprintf('%s d\'un sélecteur compté', $gap);
            }
        }

        return null;
    }

    /** The zone the count reads (`field` for the DON!! on the field), or null when this engine does not read it. */
    private function zoneCounted(string $category, ?Node $zone): ?string
    {
        $named = $zone?->string('zone');

        return match ($category) {
            'life_card' => null === $zone ? ZoneKind::Life->value : null,
            'character' => null === $zone ? ZoneKind::Character->value : null,
            'don_card' => 'field' === $named || null === $zone ? 'field' : null, // #les-don-comptees
            default => match ($named) {
                null => 'card' === $category ? self::FIELD_CARDS : null, // #cartes-epuisees
                'hand_zone' => ZoneKind::Hand->value,
                'trash_zone' => ZoneKind::Trash->value,
                'deck_zone' => ZoneKind::Deck->value,
                'life_zone' => ZoneKind::Life->value,
                default => null,
            },
        };
    }

    /** `$card`: the card of the effect, for « no other [King] Characters » (`other_than` with no value, 8.4.4.3). */
    private function counts(GameState $state, int $seat, string $player, Node $condition, ?string $card): bool
    {
        $object = $condition->node('object') ?? throw new \LogicException('A count condition has its object.');
        $side = $state->seat('self_player' === $player ? $seat : 1 - $seat);
        if ([] === $object->strings('categories')) {
            return $this->hasNamed($state, $side, $object->nodes('filters'));
        }
        $category = $object->strings('categories')[0];
        $givenTo = $object->node(GivenDons::FIELD);
        $count = null !== $givenTo && null !== $this->field // GivenDons#donnees-a-une-carte
            ? GivenDons::count($state, $side, $givenTo, $this->field, $card)
            : $this->counted($state, $side, $category, $object->node('zone'), $object->nodes('filters'), $card);
        if (self::indefinite($object) || self::any($object->node('quantity'))) {
            return $count >= 1;
        }
        $quantity = $object->node('quantity') ?? throw new \LogicException('A count condition has its quantity.');
        $computed = $quantity->node('value');
        $value = null === $computed ? (int) $quantity->int('value') : $this->computedValue($state, $seat, $computed);

        return match ($quantity->string('comparator')) {
            'or_less' => $count <= $value,
            'or_more' => $count >= $value,
            default => $count === $value,
        };
    }

    /**
     * How many cards of `$category` `$side` has in the zone counted — the DON!! of its field are every DON!! out of its
     * DON!! deck, in its cost area or given (3.1.2, ADR 0230) —, those that hold every filter.
     *
     * @param list<Node> $filters
     */
    private function counted(
        GameState $state,
        SeatState $side,
        string $category,
        ?Node $zoneNode,
        array $filters,
        ?string $card,
    ): int {
        $zone = $this->zoneCounted($category, $zoneNode);
        $field = $this->field;

        $don = 'field' === $zone ? self::donState($filters) : null;
        $orientation = self::FIELD_CARDS === $zone ? self::orientation($filters) : null;

        return match (true) {
            null !== $orientation => self::inOrientation($side, $orientation),
            null !== $don => count($side->donsIn($don)),
            'field' === $zone => count($side->dons) - count($side->donsIn(DonState::Deck)),
            [] === $filters || null === $field => $side->zone(ZoneKind::from((string) $zone))->count(),
            default => count(array_filter(
                $side->zone(ZoneKind::from((string) $zone))->cards,
                static fn (CardInstance $here): bool => $field->hold($state, $side->seat, $here, $filters, $card),
            )),
        };
    }

    /**
     * ADR 0256 — at least one card of `$side`'s field (`FIELD`) holds every filter.
     *
     * @param list<Node> $filters
     */
    private function hasNamed(GameState $state, SeatState $side, array $filters): bool
    {
        $field = $this->field ?? throw new \LogicException('A card named alone is read by a field reader.');
        foreach (self::FIELD as $zone) {
            foreach ($side->zone($zone)->cards as $card) {
                if ($field->hold($state, $side->seat, $card, $filters)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function leaderGap(Node $condition): ?Gap
    {
        $subject = $condition->node('subject');
        $object = $condition->node('object');
        $node = $condition->id();
        $subjectKeys = array_diff($subject?->filled() ?? [], ['id', 'resolved', 'source', 'categories', 'owner']);
        if (null === $subject || ['leader'] !== $subject->strings('categories') || 'your' !== $subject->string('owner')
            || [] !== $subjectKeys) {
            return Gap::engine('sujet d\'une condition « a »', $node);
        }
        $filter = $object?->string('filter');
        if (null === $object || !in_array($filter, ['attribute', 'type'], true)
            || [] !== array_diff($object->filled(), ['filter', 'value', 'resolved', 'source'])) {
            return Gap::engine(sprintf('filtre `%s` dans une condition', $filter ?? 'sans filtre'), $node);
        }

        return null === $this->wanted($condition) ? Gap::engine('valeur d\'un filtre de condition', $node) : null;
    }

    /**
     * The attribute id, or the English type texts — one, or each of a list (`value.any`, « If your Leader has the
     * {Fish-Man} or {Merfolk} type »: one of them is enough, 2.4) — the condition asks the Leader for, or null.
     *
     * @return list<string>|null
     */
    private function wanted(Node $condition): ?array
    {
        $value = $condition->node('object')?->node('value');
        if ('attribute' === $condition->node('object')?->string('filter')) {
            $attribute = $value?->string('attribute');

            return null === $attribute ? null : [$attribute];
        }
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

    private function leaderHas(GameState $state, int $seat, Node $condition): bool
    {
        $leader = $state->seat($seat)->zone(ZoneKind::Leader)->cards[0] ?? null;
        if (null === $leader) {
            return false;
        }
        $printed = $this->cards->card($leader->cardNumber);
        $wanted = $this->wanted($condition) ?? [];

        return [] !== array_intersect($wanted, 'attribute' === $condition->node('object')?->string('filter')
            ? $printed->attributes
            : $printed->types);
    }
}
