<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Event;

use App\Plugin\CyberpunkTCG\Game\Ability\AbilityTrigger;
use App\Plugin\CyberpunkTCG\Game\Card\Characteristics;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="entendre"></a>
 * Whether a trigger written in words is met by an event — cyberpunk E8/2.18, 10.16.1: its verb, then its actor and its
 * target read for the copy that waits ([`Listener`](Listener.php)) — « friendly » its seat, « this » what it names,
 * « another » not it —, on what the pieces WERE ([`Seen`](Seen.php), 10.10.1).
 *
 * **Once per occurrence** (10.16.3): a target « a Gig » (« a d6 ») is met once per Gig the event moved or changed
 * (11.5.1.6.2, FAQ A26, A162), each time binding its own Gig; « 1 or more Gigs » once for the event (FAQ A101, A174).
 * Each time binds what the event names at its place (`triggers.N.event.actor`, `…target`), so that « increase it »,
 * « ready it », « its value » read the Gig or the piece of THAT occurrence.
 *
 * [`unread()`](#ce-qui-n-est-pas-lu) names every form this class does not read: the line stays skipped, its cause
 * `form` (E8/2.13).
 */
final readonly class EventMatch
{
    /** The moments of a trigger that waits for an event (10.17). */
    public const array EVENTS = ['when', 'first_time_each_turn'];

    /** The moments of a turn a trigger waits for (8.6.2.2, 8.16.1). */
    public const array MOMENTS = ['start_of_your_turn', 'end_of_your_turn'];

    private const array PIECE_KEYS = [
        'ref', 'quantifier', 'allegiance', 'types', 'tags', 'designates', 'states', 'colors', 'text',
    ];
    private const array DICE_KEYS = [
        'quantifier', 'count', 'allegiance', 'types', 'dice', 'filters', 'states', 'zone', 'text',
    ];

    /** E8/2.23.3, 6.3.1: « a min or max value on a Gig » — the faces a Gig rolled may show. */
    private const array FACES = ['min', 'max'];

    public function __construct(private CharacteristicsReader $cards)
    {
    }

    /**
     * Each time the trigger `$index` of a line is met by the event, for the copy `$listener`, with what it binds.
     *
     * @return list<list<Binding>>
     */
    public function times(AbilityTrigger $trigger, int $index, Occurrence $event, Listener $listener): array
    {
        if (!\in_array($event->verb, $trigger->eventVerbs(), true)
            || ($trigger->event['keyword'] ?? null) !== $event->keyword) {
            return [];
        }
        $at = sprintf('triggers.%d.event', $index);
        $bound = [];
        $actor = self::node($trigger->event['actor'] ?? null);
        if (null !== $actor) {
            if (!$this->actor($actor, $event, $listener)) {
                return [];
            }
            if (null !== $event->actor) {
                $bound[] = new Binding($at . '.actor', [$event->actor->id]);
            }
        }
        $target = self::node($trigger->event['target'] ?? null);
        if (null === $target) { // E8/2.23.1: a fight binds the opposing Unit, what « the opposing rival Unit » names
            $fight = \in_array($event->verb, ['fight', 'win_fight', 'lose_fight'], true) && null !== $event->target;

            return [$fight ? [...$bound, new Binding($at . '.target', [$event->target->id])] : $bound];
        }
        if (self::dice($target)) {
            return self::gigs($target, $event, $listener, $at . '.target', $bound);
        }
        if (null === $event->target || !$this->piece($target, $event->target, $listener)) {
            return [];
        }

        return [[...$bound, new Binding($at . '.target', [$event->target->id])]];
    }

    /**
     * The piece « this » names when the event is the copy's own (« The first time this Unit … »), the identity a mark
     * of the first time keeps ([`TurnMark::$about`](../../State/Effect/TurnMark.php)); `null` for a class of pieces.
     */
    public static function about(AbilityTrigger $trigger, Listener $listener): ?string
    {
        foreach (['actor', 'target'] as $role) {
            if ('this' === (self::node($trigger->event[$role] ?? null)['ref'] ?? null)) {
                return $listener->self;
            }
        }

        return null;
    }

    /**
     * <a id="ce-qui-n-est-pas-lu"></a>
     * What of this trigger no code reads, `null` when all of it is: a moment outside {@see EVENTS} and {@see MOMENTS},
     * a verb the engine does not emit (`trash`), a keyword or a duration of the
     * event — but « uses {Blocker} » (E8/2.22), the one keyword a piece uses —, an actor or a target whose words
     * are not read (a zone other than the fixer area a Gig is rolled in from, a state other than « equipped » — or
     * « min », « max » of a Gig rolled —, a
     * filter other than a Gig's value against its actor's Power).
     */
    public static function unread(AbilityTrigger $trigger): ?string
    {
        $timing = (string) $trigger->timing;
        if (\in_array($timing, self::MOMENTS, true)) {
            return null === $trigger->event ? null : sprintf('the moment « %s » with an event', $timing);
        }
        $event = $trigger->event;
        if (!\in_array($timing, self::EVENTS, true) || null === $event) {
            return sprintf('the moment « %s »', $timing);
        }
        $verbs = $trigger->eventVerbs();
        if ([] === $verbs || [] !== array_diff($verbs, Occurrence::VERBS)) {
            return sprintf('the event « %s »', implode(', ', $verbs));
        }
        $keys = ['use'] === $verbs ? ['kind', 'verbs', 'actor', 'keyword', 'text'] // E8/2.22: « uses {Blocker} »
            : ['kind', 'verbs', 'actor', 'target', 'passive', 'text'];
        $used = ['use'] !== $verbs || 'blocker' === ($event['keyword'] ?? null);
        if ([] !== array_diff(array_keys($event), $keys) || !$used) {
            return sprintf('the event « %s »: a keyword or a duration', (string) ($event['text'] ?? '?'));
        }

        return self::roleUnread(self::node($event['actor'] ?? null), true)
            ?? self::roleUnread(self::node($event['target'] ?? null), false);
    }

    /** @param array<string, mixed>|null $node */
    private static function roleUnread(?array $node, bool $actor): ?string
    {
        if (null === $node) {
            return null;
        }
        $text = (string) ($node['text'] ?? '?');
        if ($actor && (isset($node['players']) || 'you' === ($node['ref'] ?? null))) {
            $players = $node['players'] ?? null;

            return null === $players || ['rival'] === $players ? null : sprintf('the player « %s »', $text);
        }
        $dice = self::dice($node);
        $keys = $dice ? self::DICE_KEYS : self::PIECE_KEYS;
        $quantifiers = $dice ? ['a', 'at_least'] : ['a', 'another', null];
        $states = array_diff((array) ($node['states'] ?? []), $dice ? self::FACES : ['equipped']);
        if ($dice && 'fixer_area' !== ($node['zone'] ?? 'fixer_area')) {
            return sprintf('the Gig « %s »: its area', $text); // E8/2.23.3: « roll in a Gig from your fixer area »
        }
        if ([] !== array_diff(array_keys($node), $keys) || !\in_array($node['quantifier'] ?? null, $quantifiers, true)
            || (isset($node['ref']) && 'this' !== $node['ref']) || [] !== $states) {
            return sprintf('the piece « %s »', $text);
        }
        foreach ((array) ($node['filters'] ?? []) as $filter) {
            if (null === self::powerFilter($filter)) {
                return sprintf('the Gig « %s »: its filter', $text);
            }
        }

        return null;
    }

    /** @param array<string, mixed> $node */
    private function actor(array $node, Occurrence $event, Listener $listener): bool
    {
        if ('you' === ($node['ref'] ?? null)) {
            return $event->seat === $listener->seat;
        }
        if (isset($node['players'])) {
            return ['rival'] === $node['players'] && $event->seat !== $listener->seat;
        }

        return null !== $event->actor && $this->piece($node, $event->actor, $listener);
    }

    /** @param array<string, mixed> $node */
    private function piece(array $node, Seen $piece, Listener $listener): bool
    {
        $ref = $node['ref'] ?? null;
        if (null !== $ref) {
            return 'this' === $ref && $piece->id === $listener->self;
        }
        if ('another' === ($node['quantifier'] ?? null) && $piece->id === $listener->self) {
            return false;
        }
        $printed = $this->cards->characteristics($piece->card);
        $types = (array) ($node['types'] ?? []);
        $tags = array_map(static fn (mixed $tag): string => strtolower((string) $tag), (array) ($node['tags'] ?? []));
        $own = array_map(strtolower(...), $printed->tags);

        return self::allied($node, $piece->seat, $listener->seat)
            && ([] === $types || self::typed($types, $printed, $piece->zone))
            && ([] === $tags || [] !== array_intersect($tags, $own))
            && self::coloured($node, $printed->color)
            && (!\in_array('equipped', (array) ($node['states'] ?? []), true) || $piece->equipped);
    }

    /**
     * <a id="une-legend-du-field"></a>
     * E8/2.23.9: one of the types named, a Legend of the field being also a Unit (4.2.1, ADR 0802) — « When a friendly
     * Unit uses {Blocker} » hears a Legend on {Go Solo} that blocks, never a Legend of the Legends area.
     *
     * @param array<mixed> $types
     */
    private static function typed(array $types, Characteristics $printed, ?ZoneKind $zone): bool
    {
        return \in_array(strtolower($printed->type->value), $types, true)
            || (\in_array('unit', $types, true) && null !== $zone && $printed->isUnitIn($zone));
    }

    /**
     * E8/2.23.3: « a Blue Unit or Blue Gear » — the printed colour among those named.
     *
     * @param array<string, mixed> $node
     */
    private static function coloured(array $node, ?string $color): bool
    {
        $colors = array_map(
            static fn (mixed $one): string => strtolower((string) $one),
            (array) ($node['colors'] ?? []),
        );

        return [] === $colors || \in_array($color, $colors, true);
    }

    /**
     * @param array<string, mixed> $node
     * @param list<Binding>        $bound
     *
     * @return list<list<Binding>>
     */
    private static function gigs(array $node, Occurrence $event, Listener $listener, string $at, array $bound): array
    {
        $shapes = (array) ($node['dice'] ?? []);
        $met = [];
        foreach ($event->dice as $die) {
            if (!self::allied($node, $die['seat'], $listener->seat)
                || ([] !== $shapes && !\in_array($die['die']->shape->value, $shapes, true))
                || !self::faced($node, $die['value'], $die['die']->shape->sides())
                || !self::filtered($node, $die['value'], $event)) {
                continue;
            }
            $met[] = $die['die'];
        }
        if ('at_least' === ($node['quantifier'] ?? null)) {
            return \count($met) >= (int) ($node['count'] ?? 1) ? [[...$bound, new Binding($at, dice: $met)]] : [];
        }

        return array_map(static fn ($die): array => [...$bound, new Binding($at, dice: [$die])], $met);
    }

    /**
     * E8/2.23.3, 6.3.1: « a min or max value » — the lowest face (1) or the highest (its sides); any value without.
     *
     * @param array<string, mixed> $node
     */
    private static function faced(array $node, int $value, int $sides): bool
    {
        $faces = (array) ($node['states'] ?? []);

        return [] === $faces || (\in_array('min', $faces, true) && 1 === $value)
            || (\in_array('max', $faces, true) && $sides === $value);
    }

    /** @param array<string, mixed> $node */
    private static function filtered(array $node, int $value, Occurrence $event): bool
    {
        foreach ((array) ($node['filters'] ?? []) as $filter) {
            $comparison = self::powerFilter($filter);
            $power = $event->actor?->power;
            if (null === $comparison || null === $power || !match ($comparison) {
                'lt' => $value < $power,
                'le' => $value <= $power,
                'gt' => $value > $power,
                'ge' => $value >= $power,
                default => $value === $power,
            }) {
                return false;
            }
        }

        return true;
    }

    /** « a Gig with value less than its power »: the comparison, `null` for any other filter. */
    private static function powerFilter(mixed $filter): ?string
    {
        $filter = self::node($filter);
        $reference = self::node($filter['reference'] ?? null);
        $of = self::node($reference['of'] ?? null);
        $antecedent = self::node($of['antecedent'] ?? null);
        $comparison = $filter['comparison'] ?? null;

        return 'value' === ($filter['property'] ?? null) && 'power' === ($reference['property'] ?? null)
            && str_ends_with((string) ($antecedent['at'] ?? ''), '.event.actor')
            && \in_array($comparison, ['lt', 'le', 'gt', 'ge', 'eq'], true) ? $comparison : null;
    }

    /** @param array<string, mixed> $node */
    private static function allied(array $node, int $seat, int $listener): bool
    {
        return match ($node['allegiance'] ?? null) {
            'friendly' => $seat === $listener,
            'rival' => $seat !== $listener,
            default => true,
        };
    }

    /** @param array<string, mixed> $node */
    private static function dice(array $node): bool
    {
        return isset($node['dice']) || ['gig'] === ($node['types'] ?? null);
    }

    /** @return array<string, mixed>|null */
    private static function node(mixed $value): ?array
    {
        if (!\is_array($value)) {
            return null;
        }
        $node = [];
        foreach ($value as $key => $item) {
            $node[(string) $key] = $item;
        }

        return $node;
    }
}
