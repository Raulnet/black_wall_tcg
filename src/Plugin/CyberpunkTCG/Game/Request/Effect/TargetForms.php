<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Effect;

/**
 * <a id="les-formes"></a>
 * The forms of a target node the engine reads, said before any game — cyberpunk E8/2.14: what {@see PrintedTargets}
 * and {@see PieceFilter} read at a resolution, and what a verb handler designates by itself (`ref`, the top of a
 * deck). A verb handler's `unread()` asks it of each of its roles, so that a line whose target the engine would throw
 * on (`UnreadTarget`) stays skipped with the cause `form` instead of being said executed.
 *
 * **Read**:
 *
 * - a `ref` among `opposing` (the opposing Unit of the fight a trigger heard, E8/2.23.1), `this` (the source,
 *   10.1.4; a Gear's « this Unit », `designates: equipped_card`, its holder), `it`, `them`, `that`, `their` (an
 *   antecedent's binding — the pieces chosen there, else the pieces its instruction acted on), `the_rest` (the cards
 *   searched still in the deck);
 * - the top of a deck: `position: top`, `zone: deck`, a `count` (« the top 3 cards of your deck », 11.17.1.1);
 * - else the keys {@see PrintedTargets} reads, each value within what {@see PieceFilter} compares: the `types`,
 *   `states`, `filters` it names; a filter's `reference` in a form [`Reference`](Reference.php#la-reference) reads (the
 *   values of Gigs, « not shared » only by them, E8/2.16; a Unit's power, a d20, the card discarded, E8/2.23.1); the
 *   type `eddie` (5.8.1.1, E8/2.23.1); and an area named (`zone`,
 *   `from`), a `source`, a discard's hand or one of the types it places.
 */
final class TargetForms
{
    private const array REFS = ['this', 'it', 'them', 'that', 'their', 'the_rest', 'its', 'opposing'];
    private const array KEYS = [
        'text', 'quantifier', 'count', 'types', 'allegiance', 'owner', 'states', 'filters', 'other', 'zone', 'dice',
        'tags',
    ];
    private const array TYPES = ['card', 'unit', 'legend', 'gear', 'program', 'gig', 'eddie'];
    private const array STATES = [
        'ready', 'spent', 'face_up', 'face_down', 'equipped', 'unequipped', 'min', 'max', 'lowest_power',
    ];
    private const array COMPARISONS = ['le', 'ge', 'lt', 'gt', 'eq', 'even', 'odd', 'not_shared'];
    private const array PLACED = [['gig'], ['unit'], ['legend'], ['gear'], ['unit', 'legend'], ['eddie']];
    private const array ZONES = ['hand', 'deck', 'trash', 'field', 'legends_area', 'fixer_area', 'gig_area'];

    /**
     * What of this target node is not read, `null` when all of it is.
     *
     * @param array<mixed>|null $target
     * @param bool              $placed whether the instruction names where its pieces lie (`from`, `source`, a discard)
     */
    public static function unread(?array $target, bool $placed = false): ?string
    {
        if (null === $target) {
            return null;
        }
        if (isset($target['ref'])) {
            return self::referred($target);
        }
        if (isset($target['position'])) {
            return 'top' === $target['position'] && 'deck' === ($target['zone'] ?? null)
                && \is_int($target['count'] ?? null) ? null : 'the position of its target';
        }
        $extra = array_diff(array_map('strval', array_keys($target)), self::KEYS);
        if ([] !== $extra) {
            return sprintf('its target: « %s »', implode(', ', $extra));
        }

        return self::values($target, $placed || isset($target['zone']));
    }

    /** @param array<mixed> $target */
    private static function referred(array $target): ?string
    {
        if (!\in_array($target['ref'], self::REFS, true)) {
            return sprintf('its target « %s »', \is_string($target['ref']) ? $target['ref'] : '?');
        }
        $extra = array_diff(array_map('strval', array_keys($target)), ['ref', 'text', 'antecedent', 'types', 'zone']);
        if ('opposing' === $target['ref']) { // E8/2.23.1: « the opposing rival Unit » of the fight its trigger heard
            return ['allegiance'] === array_values($extra) || [] === $extra ? null : 'its target « opposing »';
        }
        if ('its' === $target['ref']) { // E8/2.21: « its "DEADMAN TRANSMITTER" », a Gear its antecedent holds, named
            $named = ['name'] === array_values($extra) && \is_string($target['name']);
            // E8/2.23.1: « each of its equipped Gear » (Dum Dum), every Gear its antecedent holds
            $each = ['quantifier', 'states'] === array_values($extra) && 'each' === $target['quantifier']
                && ['equipped'] === $target['states'] && ['gear'] === ($target['types'] ?? null);

            return ($named || $each) && \is_string($target['antecedent']['at'] ?? null) ? null : 'its target « its »';
        }
        if (['designates'] === array_values($extra) && 'this' === $target['ref']
            && 'equipped_card' === $target['designates']) {
            return null; // E8/2.15: « this Unit » of a Gear's line, its holder (`Effect\Handler\Designated#this`)
        }

        return [] === $extra ? null : sprintf('its target: « %s »', implode(', ', $extra));
    }

    /** @param array<mixed> $target */
    private static function values(array $target, bool $placed): ?string
    {
        $types = array_values((array) ($target['types'] ?? ['card']));
        foreach ($types as $type) {
            if (!\in_array($type, self::TYPES, true)) {
                return sprintf('the type « %s »', \is_string($type) ? $type : '?');
            }
        }
        if (!$placed && !\in_array($types, self::PLACED, true)) {
            return sprintf('the areas of [%s]', implode(', ', array_map('strval', $types)));
        }
        if (isset($target['zone']) && !\in_array($target['zone'], self::ZONES, true)) {
            return 'its area';
        }
        foreach ((array) ($target['states'] ?? []) as $state) {
            if (!\in_array($state, self::STATES, true)) {
                return sprintf('the state « %s »', \is_string($state) ? $state : '?');
            }
        }
        foreach ((array) ($target['filters'] ?? []) as $filter) {
            $unread = self::filter((array) $filter);
            if (null !== $unread) {
                return $unread;
            }
        }

        return null;
    }

    /** @param array<mixed> $filter */
    private static function filter(array $filter): ?string
    {
        $text = sprintf('the filter « %s »', \is_string($filter['text'] ?? null) ? $filter['text'] : '?');
        if (!\in_array($filter['property'] ?? null, ['cost', 'power', 'value'], true)) {
            return $text;
        }
        if (!\in_array($filter['comparison'] ?? null, self::COMPARISONS, true)) {
            return $text;
        }
        if (!isset($filter['reference'])) {
            return 'not_shared' === $filter['comparison'] ? $text : null;
        }
        if (null !== GigValues::referred($filter['reference'])) { // E8/2.21: « cost equal to that Gig's value »
            return 'eq' === $filter['comparison'] ? null : $text;
        }

        $form = Reference::form($filter['reference']); // E8/2.23.1: a Unit's power, a d20, the card discarded

        return null === $form || ('not_shared' === $filter['comparison'] && 'gigs' !== $form) ? $text : null;
    }
}
