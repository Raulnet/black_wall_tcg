<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Effect;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Cost\Restrictions;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Resolve\CardFilters;
use App\Plugin\OnePieceCardGame\Game\Resolve\FieldVerbForms;
use App\Plugin\OnePieceCardGame\Game\Resolve\KoGuards;
use App\Plugin\OnePieceCardGame\Game\Resolve\Prohibitions;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 8.1.3.3 — which PERMANENT effects of a card's text this engine reads in full, and what each gives: the one place
 * where « read » and « not read » are decided, so that a permanent is either applied whole or left off.
 *
 * <a id="lu"></a>
 * **Read** — a permanent effect of the text, resolved at every node, whose instructions are all the predicate `gains`
 * with nothing but a target, a modifier and keywords granted:
 * - the target `this` (the card itself, in its Leader, Character or Stage area — 8.1.3.3: a permanent is valid on the
 *   field), `your` `leader` with no quantity, or a GROUP of the field (`PermanentGroups`: « all of your {Navy} type
 *   Characters », « all of your opponent's Characters », « your [Blugori] »), relative to the card, read at each
 *   instant (ADR 0297) — a group filtered by a derived number never modifies a cost (`PermanentGroups#sans-boucle`);
 * - the predicate `gains`, or the verb `give_modifier` with no predicate (« Give all of your opponent's Characters
 *   −1 cost », « Give this Character −2000 power »): the same modification, worded from the giver;
 * - the modifier `power_*` / `cost_*` by a fixed signed value, or by a `Count` that `FieldCounts` counts;
 * - keywords granted among those the engine reads (`EffectKeyword`);
 * - its restrictions among those `Cost/Restrictions` reads; its condition (`Effect.condition`) read by `Conditions`;
 * - <a id="clause"></a>a condition of a CLAUSE (`Instruction.condition`, « This Character gains +12 cost, and if it is
 *   your opponent's turn, this Character gains +3000 power »): the instruction that carries the « si » and those
 *   linked to it by `and` form one clause (ADR 0259), which that condition governs alone — the instructions before
 *   it do not depend on it (4.10.1). Each modification read carries the condition of its clause, evaluated with the
 *   permanent's (`FieldPermanents`). Any other link (`then`) leaves the permanent off.
 *
 * <a id="avec-une-protection"></a>
 * **A permanent that also protects** (« This Character cannot be K.O.'d by your opponent's effects and gains
 * [Blocker] »): its prohibitions of `ko` / `leave` are `Resolve/KoGuards`' (`KoGuards::protects()`), applied where a
 * K.O. or a departure is tried; the other instructions are read here as if they stood alone — the two readers share
 * the effect's restrictions and condition, each applying its own part (8.1.3.3).
 *
 * <a id="hors-du-terrain"></a>
 * **Valid out of the field, where its text says** — 8.1.3.3 reads a permanent while its card is in play, and a card
 * whose text names ITS OWN zone is the exception that text carries (8.1.3.3.3 names the other: « selon les règles »):
 * « give this card in your hand −2 cost » (the verb `give_modifier` or the predicate `gains`, the target `this`
 * `card` in `your` `hand_zone`) is read on the card in its hand, a `cost_*` modifier only (`THIS_IN_HAND`). Its
 * condition must not read a cost — an existence, or a `has` filtered by a cost —, for the same reason as below; one
 * filtered by a power reads powers only.
 *
 * <a id="contre-accorde"></a>
 * **A Counter given to the cards of the hand** (2.10.3, `counters()`): « All Character cards in your hand without a
 * Counter have a +1000 Counter » — a permanent of a card IN PLAY, no condition, whose every instruction is the
 * predicate `has` on `all` the `character_card` of `your` `hand_zone`, filtered by `has_counter` at most, and the
 * modifier `counter_value` by a fixed value; or « The counter of all of your Character cards with 8000 power in your
 * hand becomes +2000 », the predicate `becomes` and the value `counter_symbol` (schema 1.7), the printed Counter
 * replaced, filtered by one power. Read by `Battle/CounterValues`, not here: a Counter is no power nor cost.
 *
 * <a id="non-lu"></a>
 * **Not read**, so OFF — named in fiche 3.6: a permanent with any other form (a `cannot`, a `negate`, a target on
 * another card or in the hand, a `Count` of another form); a condition `Conditions` does not read; and a COST
 * modification under a condition that reads a cost (an existence, « if there is a Character with a cost of… »): the
 * reader of the costs never asks a cost, so that no permanent takes part in its own condition (8.1.3.3.5 then has no
 * loop to order — none of the decks prints one).
 */
#[Draft]
final class PermanentReading
{
    public const string THIS = 'this';
    public const string YOUR_LEADER = 'your_leader';
    public const string THIS_IN_HAND = 'this_in_hand';
    public const string YOUR_CHARACTERS = 'your_characters';
    public const string GROUP = 'group';
    public const string GIVE = 'give_modifier';

    /** @var array<string, list<array<string, mixed>>|null> what `of()` read, by card number and effect */
    private static array $read = [];

    private const array EFFECT = ['id', 'resolved', 'source', 'category', 'condition', 'restrictions', 'instructions'];
    private const array INSTRUCTION = ['id', 'resolved', 'source', 'link', 'condition', 'predicate', 'target',
        'modifier', 'grants'];
    private const array IN_HAND = ['id', 'resolved', 'source', 'verb', 'predicate', 'target', 'modifier'];
    private const array COUNTER = ['id', 'resolved', 'source', 'predicate', 'target', 'modifier'];
    private const array COUNTER_SET = ['id', 'resolved', 'source', 'predicate', 'target', 'value'];
    private const array FIXED_BASE = ['id', 'resolved', 'source', 'predicate', 'target', 'value'];
    private const array HAND_TARGET = ['id', 'resolved', 'source', 'quantity', 'categories', 'filters', 'zone'];
    private const array YOUR_HAND = ['zone', 'owner', 'source'];
    /** The bases a count of a condition may filter on without reading a cost ([sur une base](#sur-une-base)). */
    private const array BASES = ['base_cost', 'base_power'];

    /**
     * What `$effect` gives, read — one entry per modification: its target (`THIS`, `YOUR_LEADER`, or
     * `YOUR_CHARACTERS` that its printed `filters` keep), what it modifies, its source instruction, and a signed
     * amount, a Count's node id or a keyword — or null when it is not read.
     *
     * @return list<array{target: string, modifies: ModifiedValue, source: string, amount: ?int, count: ?string,
     *     keyword: ?string, filters: list<array{0: string, 1: string, 2: int}>, condition: ?Node, unless?: ?Node,
     *     group: array{side: string, zones: list<ZoneKind>, filters: list<Node>, current: bool}|null}>|null
     */
    public static function of(CompiledEffect $effect): ?array
    {
        $key = $effect->number . ' ' . $effect->section . ' ' . $effect->id();
        if (!array_key_exists($key, self::$read)) {
            self::$read[$key] = self::reading($effect);
        }

        /** @var list<array{target: string, modifies: ModifiedValue, source: string, amount: ?int, count: ?string,
         *     keyword: ?string, filters: list<array{0: string, 1: string, 2: int}>, condition: ?Node, unless?: ?Node,
         *     group: array{side: string, zones: list<ZoneKind>, filters: list<Node>, current: bool}|null}>|null */
        return self::$read[$key];
    }

    /**
     * @return list<array{target: string, modifies: ModifiedValue, source: string, amount: ?int, count: ?string,
     *     keyword: ?string, filters: list<array{0: string, 1: string, 2: int}>, condition: ?Node, unless?: ?Node,
     *     group: array{side: string, zones: list<ZoneKind>, filters: list<Node>, current: bool}|null}>|null
     */
    private static function reading(CompiledEffect $effect): ?array
    {
        $node = $effect->node;
        if (CompiledEffect::TEXT !== $effect->section || 'permanent' !== $node->string('category')
            || null !== $node->firstUnread() || [] !== array_diff($node->filled(), self::EFFECT)
            || [] === $effect->instructions() || !self::restrictionsRead($node)) {
            return null;
        }
        $reads = [];
        $clause = null;
        foreach ($effect->instructions() as $instruction) {
            $link = $instruction->string('link');
            if (!in_array($link, [null, 'and', 'if'], true)
                || ('if' === $link && null === $instruction->node('condition'))) {
                return null; // `if`: a new clause, governed by its own « si » (4.10.1)
            }
            $clause = $instruction->node('condition') ?? ('and' === $link ? $clause : null);
            if (KoGuards::protects($instruction)) {
                continue; // #avec-une-protection: `Resolve/KoGuards`' to read and apply
            }
            $read = self::instruction($instruction, $node->node('condition'), $clause);
            if (null === $read) {
                return null;
            }
            array_push($reads, ...$read);
        }

        return [] === $reads ? null : $reads;
    }

    /**
     * 2.10.3 — the Counter values `$effect` gives the Character cards of its player's hand
     * ([above](#contre-accorde)), one per instruction: the value, and whether the card must have a printed Counter
     * (`true`), have none (`false`) or either (`null`) — or null when the effect is not that form.
     *
     * A Counter that « becomes » a value (`sets`) replaces the printed one, filtered by a printed power (`power`).
     *
     * @return list<array{value: int, printed: ?bool, sets: bool, power: array{0: string, 1: int}|null}>|null
     */
    public static function counters(CompiledEffect $effect): ?array
    {
        $node = $effect->node;
        if (CompiledEffect::TEXT !== $effect->section || 'permanent' !== $node->string('category')
            || null !== $node->firstUnread() || [] !== array_diff($node->filled(), self::EFFECT)
            || null !== $node->node('condition') || [] === $effect->instructions() || !self::restrictionsRead($node)) {
            return null;
        }
        $reads = [];
        foreach ($effect->instructions() as $instruction) {
            $read = self::counter($instruction);
            if (null === $read) {
                return null;
            }
            $reads[] = $read;
        }

        return $reads;
    }

    /** @return array{value: int, printed: ?bool, sets: bool, power: array{0: string, 1: int}|null}|null */
    private static function counter(Node $instruction): ?array
    {
        if (FieldVerbForms::BECOMES === $instruction->string('predicate')) {
            return self::counterSet($instruction);
        }
        $target = $instruction->node('target');
        $modifier = $instruction->node('modifier');
        $value = $modifier?->int('value');
        if ('has' !== $instruction->string('predicate') || null === $target || null === $value || $value < 1
            || [] !== array_diff($instruction->filled(), self::COUNTER)
            || 'counter_value' !== $modifier->string('modifier')
            || [] !== array_diff($modifier->filled(), ['modifier', 'value', 'source'])
            || [] !== array_diff($target->filled(), self::HAND_TARGET)
            || 'all' !== $target->node('quantity')?->string('quantity')
            || ['character_card'] !== $target->strings('categories') || !self::yourHand($target->node('zone'))) {
            return null;
        }
        $printed = null;
        foreach ($target->nodes('filters') as $filter) {
            if ('has_counter' !== $filter->string('filter') || null !== $printed
                || [] !== array_diff($filter->filled(), ['resolved', 'source', 'filter', 'negated'])) {
                return null;
            }
            $printed = true !== ($filter->data['negated'] ?? false);
        }

        return ['value' => $value, 'printed' => $printed, 'sets' => false, 'power' => null];
    }

    /**
     * 2.10.3, 2.10.4 — « The counter of all of your Character cards with 8000 power in your hand becomes +2000 »: the
     * predicate `becomes` with the value `counter_symbol` (schema 1.7) — the value REPLACES the printed one — on `all`
     * the `character_card` of `your` `hand_zone`, filtered by one power compared (`equal`, `or_more`, `or_less`) at
     * most: the power of a card in the hand is the one it prints.
     *
     * @return array{value: int, printed: ?bool, sets: bool, power: array{0: string, 1: int}|null}|null
     */
    private static function counterSet(Node $instruction): ?array
    {
        $target = $instruction->node('target');
        $value = $instruction->node('value');
        $number = $value?->int('value');
        if (null === $target || null === $number || $number < 1 || null !== $instruction->string('verb')
            || 'counter_symbol' !== $value->string('characteristic')
            || [] !== array_diff($instruction->filled(), self::COUNTER_SET)
            || [] !== array_diff($target->filled(), [...self::HAND_TARGET, 'owner'])
            || !in_array($target->string('owner'), [null, 'your'], true)
            || 'all' !== $target->node('quantity')?->string('quantity')
            || ['character_card'] !== $target->strings('categories') || !self::yourHand($target->node('zone'))) {
            return null;
        }
        $power = null;
        foreach ($target->nodes('filters') as $filter) {
            $compared = $filter->int('value');
            $comparator = (string) $filter->string('comparator');
            if ('power' !== $filter->string('filter') || null !== $power || null === $compared
                || !in_array($comparator, ['equal', 'or_more', 'or_less'], true)
                || [] !== array_diff($filter->filled(), ['resolved', 'source', 'filter', 'comparator', 'value'])) {
                return null;
            }
            $power = [$comparator, $compared];
        }

        return ['value' => $number, 'printed' => null, 'sets' => true, 'power' => $power];
    }

    private static function yourHand(?Node $zone): bool
    {
        return null !== $zone && 'hand_zone' === $zone->string('zone') && 'your' === $zone->string('owner')
            && [] === array_diff($zone->filled(), self::YOUR_HAND);
    }

    private static function restrictionsRead(Node $node): bool
    {
        foreach ($node->nodes('restrictions') as $restriction) {
            if (!in_array($restriction->string('keyword'), Restrictions::KEYWORDS, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return list<array{target: string, modifies: ModifiedValue, source: string, amount: ?int, count: ?string,
     *     keyword: ?string, filters: list<array{0: string, 1: string, 2: int}>, condition: ?Node, unless?: ?Node,
     *     group: array{side: string, zones: list<ZoneKind>, filters: list<Node>, current: bool}|null}>|null
     */
    private static function instruction(Node $instruction, ?Node $condition, ?Node $clause): ?array
    {
        $plain = null === $clause && null === $instruction->string('link');
        if (FieldVerbForms::BECOMES === $instruction->string('predicate')) {
            $joined = null === $clause && 'and' === $instruction->string('link'); // « … and this Character's … »

            return $plain || $joined ? self::fixedBase($instruction) : null;
        }
        if ('cannot' === $instruction->string('predicate') && Prohibitions::VERB === $instruction->string('verb')) {
            return self::cannotAttack($instruction, $clause);
        }
        if ('can' === $instruction->string('predicate') && Prohibitions::VERB === $instruction->string('verb')) {
            return self::canAttackActive($instruction, $clause);
        }
        $target = self::target($instruction->node('target'));
        if (self::THIS_IN_HAND === $target) {
            return $plain ? self::inHand($instruction, $condition) : null;
        }
        $readsCost = self::readsCost($condition, false) || self::readsCost($clause, false);
        $given = self::GIVE === $instruction->string('verb') && null === $instruction->string('predicate');
        $allowed = $given ? [...self::INSTRUCTION, 'verb'] : self::INSTRUCTION;
        if ((!$given && 'gains' !== $instruction->string('predicate')) || null === $target
            || [] !== array_diff($instruction->filled(), $allowed)) {
            return null;
        }
        $group = self::GROUP === $target ? PermanentGroups::of($instruction->node('target')) : null;
        $readsCost = $readsCost || true === ($group['current'] ?? false);
        $source = (string) $instruction->id();
        $reads = [];
        $modifier = $instruction->node('modifier');
        if (null !== $modifier) {
            $read = self::modifier($modifier, $target, $source);
            if (null === $read || ($readsCost && ModifiedValue::Cost === $read['modifies'])) {
                return null;
            }
            $reads[] = ['condition' => $clause, 'group' => $group] + $read;
        }
        foreach ($instruction->nodes('grants') as $grant) {
            $keyword = EffectKeyword::tryFrom((string) $grant->string('keyword'));
            $fields = ['id', 'resolved', 'source', 'keyword', 'longForm']; // ADR 0221: the long form is the keyword
            if (null === $keyword || [] !== array_diff($grant->filled(), $fields)) {
                return null;
            }
            $reads[] = ['target' => $target, 'modifies' => ModifiedValue::Keyword, 'source' => $source,
                'amount' => null, 'count' => null, 'keyword' => $keyword->value, 'filters' => [],
                'condition' => $clause, 'group' => $group];
        }

        return [] === $reads ? null : $reads;
    }

    /**
     * [Above](#hors-du-terrain) — « give this card in your hand −2 cost »: a cost modifier on the card in its hand.
     *
     * @return list<array{target: string, modifies: ModifiedValue, source: string, amount: ?int, count: ?string,
     *     keyword: ?string, filters: list<array{0: string, 1: string, 2: int}>, condition: ?Node, unless?: ?Node,
     *     group: array{side: string, zones: list<ZoneKind>, filters: list<Node>, current: bool}|null}>|null
     */
    private static function inHand(Node $instruction, ?Node $condition): ?array
    {
        $verb = $instruction->string('verb') ?? $instruction->string('predicate');
        $modifier = $instruction->node('modifier');
        if (!in_array($verb, ['give_modifier', 'gains'], true) || null === $modifier
            || [] !== array_diff($instruction->filled(), self::IN_HAND) || self::readsCost($condition, true)) {
            return null;
        }
        $read = self::modifier($modifier, self::THIS_IN_HAND, (string) $instruction->id());

        return null === $read || ModifiedValue::Cost !== $read['modifies'] ? null : [$read];
    }

    /**
     * <a id="ne-peut-pas-attaquer"></a>
     * 1.3.3, 7.1.1.1 — « This Leader cannot attack », « This Character cannot attack unless there is a Character with
     * 12000 base power or more »: the predicate `cannot`, the verb `attack`, the actor `this` — or a GROUP of the
     * field, of both sides when it names none (« all Characters with a cost of 3 or 4 cannot attack »,
     * `PermanentGroups`) —, no target and no circumstance, an `unless` at most — the prohibition holds while the
     * `unless` does not (`Battle/AttackRights`, through `CurrentKeywords::forbids()`).
     *
     * @return list<array{target: string, modifies: ModifiedValue, source: string, amount: null, count: null,
     *     keyword: string, filters: list<array{0: string, 1: string, 2: int}>, condition: ?Node, unless?: ?Node,
     *     group: array{side: string, zones: list<ZoneKind>, filters: list<Node>, current: bool}|null}>|null
     */
    private static function cannotAttack(Node $instruction, ?Node $clause): ?array
    {
        $fields = ['id', 'resolved', 'source', 'link', 'condition', 'actor', 'verb', 'predicate', 'unless'];
        $actor = self::target($instruction->node('actor'));
        $group = self::THIS === $actor ? null : PermanentGroups::of($instruction->node('actor'), true);
        $keyword = self::leaderOnPlay($instruction, $actor) ? Prohibitions::LEADER_ON_PLAY : Prohibitions::VERB;
        $fields = Prohibitions::VERB === $keyword ? $fields : [...$fields, 'target', 'circumstance'];
        if ([] !== array_diff($instruction->filled(), $fields) || (self::THIS !== $actor && null === $group)) {
            return null;
        }

        return [['target' => null === $group ? self::THIS : self::GROUP, 'modifies' => ModifiedValue::Cannot,
            'source' => (string) $instruction->id(), 'amount' => null, 'count' => null,
            'keyword' => $keyword, 'filters' => [], 'condition' => $clause,
            'unless' => $instruction->node('unless'), 'group' => $group]];
    }

    /**
     * <a id="pas-le-leader-le-tour-joue"></a>
     * 3.7.4, 10.1.1.1 — « This Character cannot attack a Leader on the turn in which it is played »: the actor `this`,
     * the target a Leader (no owner but the indefinite article, no filter), the circumstance `turn_played` — the card,
     * on the turn it arrived in its area, attacks only Characters, as [Initiative : Personnage] would let it
     * (`Battle/AttackRights::charactersOnly()`), whatever [Initiative] it gains.
     */
    private static function leaderOnPlay(Node $instruction, ?string $actor): bool
    {
        $target = $instruction->node('target');

        return self::THIS === $actor && 'turn_played' === $instruction->string('circumstance')
            && ['leader'] === $target?->strings('categories') && in_array($target->string('owner'), [null,
                'indefinite'], true) && [] === array_diff($target->filled(), ['id', 'resolved', 'source', 'owner',
                    'categories']);
    }

    /**
     * <a id="peut-aussi-attaquer"></a>
     * 7.1.1.2 « sauf indication contraire » — « [DON!! x1] This Character can also attack [your opponent's] active
     * Characters »: the predicate `can`, « also », the verb `attack`, the actor `this`, the target the opponent's
     * Characters filtered `active` and nothing else — the card may target an active Character of the opponent besides
     * the targets 7.1.1.2 gives it (`Battle/AttackRights::targets()`), while the permanent is valid (ADR 0341).
     *
     * @return list<array{target: string, modifies: ModifiedValue, source: string, amount: null, count: null,
     *     keyword: string, filters: list<array{0: string, 1: string, 2: int}>, condition: ?Node, group: null}>|null
     */
    private static function canAttackActive(Node $instruction, ?Node $clause): ?array
    {
        $fields = ['id', 'resolved', 'source', 'link', 'condition', 'actor', 'verb', 'predicate', 'target', 'also'];
        $target = $instruction->node('target');
        $filters = $target?->nodes('filters') ?? [];
        $active = 1 === count($filters) && 'state' === $filters[0]->string('filter')
            && 'active' === $filters[0]->node('value')?->string('state')
            && true !== ($filters[0]->data['negated'] ?? false);
        $read = [] === array_diff($instruction->filled(), $fields) && true === ($instruction->data['also'] ?? false)
            && self::THIS === self::target($instruction->node('actor'))
            && ['character'] === $target?->strings('categories')
            && in_array($target->string('owner'), [null, 'opponents'], true) && $active
            && [] === array_diff($target->filled(), ['id', 'resolved', 'source', 'owner', 'categories', 'filters']);

        return $read ? [['target' => self::THIS, 'modifies' => ModifiedValue::Can,
            'source' => (string) $instruction->id(), 'amount' => null, 'count' => null, 'keyword' => Prohibitions::VERB, 'filters' => [], 'condition' => $clause,
            'group' => null]] : null;
    }

    private static function target(?Node $target): ?string
    {
        $extra = array_diff($target?->filled() ?? [], ['id', 'resolved', 'source', 'owner', 'categories']);
        $zone = $target?->node('zone');
        if (null !== $target && null !== $zone && [] === array_diff($extra, ['zone'])) {
            $self = 'this' === $target->string('owner') && ['card'] === $target->strings('categories');

            return $self && self::yourHand($zone) ? self::THIS_IN_HAND : null;
        }
        if (null !== PermanentGroups::of($target)) {
            return self::GROUP;
        }
        if (null === $target || [] !== $extra) {
            return null;
        }
        $categories = $target->strings('categories');
        if ('this' === $target->string('owner') && 1 === count($categories)
            && in_array($categories[0], ['character', 'leader', 'stage', 'card'], true)) {
            return self::THIS;
        }

        return 'your' === $target->string('owner') && ['leader'] === $categories ? self::YOUR_LEADER : null;
    }

    /**
     * @return array{target: string, modifies: ModifiedValue, source: string, amount: ?int, count: ?string,
     *     keyword: null, filters: list<array{0: string, 1: string, 2: int}>, condition: ?Node, group: null}|null
     */
    private static function modifier(Node $modifier, string $target, string $source): ?array
    {
        $kind = (string) $modifier->string('modifier');
        if (!in_array($kind, ['power_increase', 'power_decrease', 'cost_increase', 'cost_decrease'], true)
            || [] !== array_diff($modifier->filled(), ['id', 'resolved', 'source', 'modifier', 'value'])) {
            return null;
        }
        $modifies = str_starts_with($kind, 'power') ? ModifiedValue::Power : ModifiedValue::Cost;
        $amount = $modifier->int('value');
        $count = null === $amount ? FieldCounts::countId($modifier->node('value')) : null;
        if (null === $amount && null === $count) {
            return null;
        }

        return ['target' => $target, 'modifies' => $modifies, 'source' => $source, 'amount' => $amount,
            'count' => $count, 'keyword' => null, 'filters' => [], 'condition' => null, 'group' => null];
    }

    /**
     * Whether a condition reads a cost: one of its leaves is an existence (`is` with no object) or a count whose
     * selector has filters (`Conditions`, « if you have 2 or more Characters with a cost of 8 or more ») — or, when
     * `$costFilters`, a filter on a cost (`cost`, `base_cost`): a count filtered by a power reads no cost.
     *
     * <a id="sur-une-base"></a>
     * **A count filtered on a BASE only** (« If you have 2 or more Characters with a base cost of 5 or more, this
     * Character gains +1 cost »): the base is the printed number or the one an effect FIXES (4.9.2, 4.9.2.1), and a
     * raise or a reduction of the cost never changes it (2.7.6) — the condition does not read the cost the permanent
     * modifies, and no loop can form.
     */
    /**
     * 4.9.2, 4.9.2.1 — « The base power of all of your Characters with a [Trigger] and 4000 base power becomes 8000 »:
     * the predicate `becomes`, the value `base_power` or `base_cost` (schema 1.7), on `all` the `character` of `your`
     * side, filtered by what the card PRINTS only — « de base » is the number as it appears on the card (4.9.2), and a
     * printed `[Trigger]` (10.1.5.1) — so that the permanent never reads the base it fixes.
     *
     * @return list<array{target: string, modifies: ModifiedValue, source: string, amount: ?int, count: ?string,
     *     keyword: ?string, filters: list<array{0: string, 1: string, 2: int}>, condition: ?Node, unless?: ?Node,
     *     group: array{side: string, zones: list<ZoneKind>, filters: list<Node>, current: bool}|null}>|null
     */
    private static function fixedBase(Node $instruction): ?array
    {
        $target = $instruction->node('target');
        $value = $instruction->node('value');
        $modifies = ModifiedValue::tryFrom(FieldVerbForms::FIXED[(string) $value?->string('characteristic')] ?? '');
        $number = $value?->int('value');
        if (null === $target || null === $modifies || null === $number || null !== $instruction->string('verb')
            || [] !== array_diff($instruction->filled(), [...self::FIXED_BASE, 'link'])) {
            return null;
        }
        if ('all' !== $target->node('quantity')?->string('quantity') || 'your' !== $target->string('owner')
            || ['character'] !== $target->strings('categories')
            || [] !== array_diff($target->filled(), ['id', 'resolved', 'source', 'quantity', 'owner', 'categories',
                'filters'])) {
            return self::fixedOn($instruction, $target, $modifies, $number);
        }
        $filters = [];
        foreach ($target->nodes('filters') as $filter) {
            $read = self::printedFilter($filter);
            if (null === $read) {
                return null;
            }
            $filters[] = $read;
        }

        return [['target' => self::YOUR_CHARACTERS, 'modifies' => $modifies, 'source' => (string) $instruction->id(),
            'amount' => $number, 'count' => null, 'keyword' => null, 'filters' => $filters, 'condition' => null,
            'group' => null]];
    }

    /**
     * <a id="base-fixee-ailleurs"></a>
     * 4.9.2, 4.9.2.1 — a base fixed on another target than « all of your Characters … » ([above](#lu)): `this` card,
     * `your` `leader`, a GROUP of the field (`PermanentGroups`: « All of your [Shura] cards' base power … becomes
     * 6000 »), or your Leader described by filters (« Your {Navy} type Leader's base power becomes 7000 ») — read at
     * each instant (ADR 0297), never by a filter on a derived number: the base it fixes is not read to designate it.
     *
     * @return list<array{target: string, modifies: ModifiedValue, source: string, amount: ?int, count: ?string,
     *     keyword: ?string, filters: list<array{0: string, 1: string, 2: int}>, condition: ?Node, unless?: ?Node,
     *     group: array{side: string, zones: list<ZoneKind>, filters: list<Node>, current: bool}|null}>|null
     */
    private static function fixedOn(Node $instruction, Node $target, ModifiedValue $modifies, int $number): ?array
    {
        $kind = self::target($target);
        $group = self::GROUP === $kind ? PermanentGroups::of($target) : self::filteredLeader($target);
        $kind = null === $kind && null !== $group ? self::GROUP : $kind;
        if (!in_array($kind, [self::THIS, self::YOUR_LEADER, self::GROUP], true)
            || (self::GROUP === $kind && (null === $group || $group['current']))) {
            return null;
        }

        return [['target' => $kind, 'modifies' => $modifies, 'source' => (string) $instruction->id(),
            'amount' => $number, 'count' => null, 'keyword' => null, 'filters' => [], 'condition' => null,
            'group' => self::GROUP === $kind ? $group : null]];
    }

    /**
     * [Above](#base-fixee-ailleurs) — `your` `leader` with filters `CardFilters` judges on the field, none on a derived
     * number: the group of one Leader area.
     *
     * @return array{side: string, zones: list<ZoneKind>, filters: list<Node>, current: bool}|null
     */
    private static function filteredLeader(Node $target): ?array
    {
        $filters = $target->nodes('filters');
        if ('your' !== $target->string('owner') || ['leader'] !== $target->strings('categories') || [] === $filters
            || [] !== array_diff($target->filled(), ['id', 'resolved', 'source', 'owner', 'categories', 'filters'])) {
            return null;
        }
        foreach ($filters as $filter) {
            if (null !== CardFilters::gap($filter, null, true)
                || in_array($filter->string('filter'), [...PermanentGroups::CURRENT, 'power'], true)) {
                return null;
            }
        }

        return ['side' => 'your', 'zones' => [ZoneKind::Leader], 'filters' => $filters, 'current' => false];
    }

    /** @return array{0: string, 1: string, 2: int}|null [filter, comparator, value]; `trigger`: a printed [Trigger] */
    private static function printedFilter(Node $filter): ?array
    {
        $name = (string) $filter->string('filter');
        if (true === ($filter->data['negated'] ?? false)) {
            return null;
        }
        if ('has_keyword' === $name && 'trigger' === $filter->node('value')?->string('keyword')) {
            return ['trigger', 'equal', 0];
        }
        $comparator = (string) $filter->string('comparator');
        $value = $filter->int('value');

        return in_array($name, ['base_power', 'base_cost'], true) && null !== $value
            && in_array($comparator, ['equal', 'or_more', 'or_less'], true) ? [$name, $comparator, $value] : null;
    }

    private static function readsCost(?Node $condition, bool $costFilters): bool
    {
        if (null === $condition) {
            return false;
        }
        foreach ($condition->nodes('operands') as $operand) {
            if (self::readsCost($operand, $costFilters)) {
                return true;
            }
        }
        $predicate = $condition->string('predicate');
        $filters = array_map(
            static fn (Node $filter): string => (string) $filter->string('filter'),
            'has' === $predicate ? ($condition->node('object')?->nodes('filters') ?? []) : [],
        );
        $costly = $costFilters ? array_intersect($filters, ['cost', 'base_cost'])
            : array_diff($filters, self::BASES); // #sur-une-base: a base is fixed, never raised nor reduced

        $existence = 'is' === $predicate && null === $condition->node('object') && null === $condition->string('turn');

        return $existence || [] !== $costly;
    }
}
