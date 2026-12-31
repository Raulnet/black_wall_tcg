<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation;

use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;

/**
 * The rows of a synthesis: what names each one, their order, and every count under a path that names its rows
 * (cyberpunk E14/1.2, `document/engine/synthesis.md#comparer`).
 *
 * <a id="une-ligne"></a>
 * **A row is named by its content, never by its rank**: `opponents[bbg].first.actions[3].kinds[attack].chosen` is the
 * same count in two syntheses, whatever rows only one of them has. A row that is not written counts zero.
 *
 * <a id="l-ordre"></a>
 * **The order is the one the engine writes without a rule of its own**: the parts of the name one after the other,
 * `null` first, an integer by its value, a string by its bytes. The targets of a counter are its only exception:
 * a counter is named by theirs, and lists them in {@see SynthesisCounters::TARGETS their own order}.
 *
 * The steps of a journey are the one list without an order of its own: they come as they were played.
 */
final class SynthesisRows
{
    /** @var array<string, list<string>> each list of rows, and the keys that name one of its rows */
    public const array NAMES = [
        'opponents' => ['signature'],
        'actions' => ['turn'],
        'kinds' => ['kind'],
        'cards' => ['card'],
        'hands' => ['hand'],
        'presence' => ['card'],
        'shapes' => ['units', 'gears', 'programs'],
        'results' => ['variant'],
        'gaps' => ['from', 'to'],
        'values' => ['variant'],
        'ownTurnEnd' => ['turn'],
        'rivalTurnEnd' => ['turn'],
        'requests' => ['request'],
        'choices' => ['turn', 'kind', 'card'],
        'optionalEffects' => ['card'],
        'suites' => ['cards', 'links'],
        'opens' => ['card'],
        'starts' => ['cards', 'links'],
        'followed' => ['card', 'links'],
        'then' => ['card', 'links'],
        'others' => ['length'],
        'lines' => ['card', 'form', 'reduced'],
        'counters' => ['form', 'reduced'],
        'reduced' => ['target'],
        'rows' => ['steps'],
        'steps' => self::STEP,
        'opened' => self::STEP,
        // Without a card, the old plan was joined from its first one: that row comes first.
        'rejoined' => ['card', 'from'],
    ];

    /** @var list<string> what names a step of a journey, and the one that follows it */
    private const array STEP = ['pool', 'intention'];

    /** @var list<string> the parts of a variant in a name, whatever the order its keys were written in */
    private const array VARIANT = ['deckHand', 'opponentHand', 'first', 'position'];

    /**
     * @param array<mixed> $synthesis one its schema accepts
     *
     * @return array<string, int> every count, by its path
     */
    public static function counts(array $synthesis): array
    {
        $counts = [];
        foreach (self::walk($synthesis, '') as [$path, $count]) {
            if (null !== $count) {
                $counts[$path] = $count;
            }
        }

        return $counts;
    }

    /**
     * @param array<mixed> $synthesis one its schema accepts
     *
     * @return list<string> the path of every row that does not come after the one before it, twins included
     */
    public static function misplaced(array $synthesis): array
    {
        $misplaced = [];
        foreach (self::walk($synthesis, '') as [$path, $count]) {
            if (null === $count) {
                $misplaced[] = $path;
            }
        }

        return $misplaced;
    }

    /**
     * @param list<mixed> $one
     * @param list<mixed> $other
     */
    public static function compare(array $one, array $other): int
    {
        foreach ($one as $i => $part) {
            $against = $other[$i] ?? null;
            $order = \is_string($part) && \is_string($against) ? strcmp($part, $against) : $part <=> $against;
            if (0 !== $order) {
                return $order;
            }
        }

        return \count($one) <=> \count($other);
    }

    /**
     * @param array<mixed> $row
     * @param list<string> $keys
     *
     * @return list<mixed> what names the row, its scalars in the order of its keys
     */
    public static function name(array $row, array $keys): array
    {
        $name = [];
        foreach ($keys as $key) {
            $part = $row[$key] ?? null;
            $name = [...$name, ...match (true) {
                'links' === $key => self::links($part),
                'reduced' === $key => array_column($part, 'target'),
                'steps' === $key => self::steps($part),
                // A shorter pool comes first whatever its intention.
                'pool' === $key => [...array_values($part), ''],
                'intention' === $key => self::intention($part),
                'target' === $key => [[(int) array_search($part, array_keys(SynthesisCounters::TARGETS), true)]],
                !\is_array($part) => [$part],
                array_is_list($part) => $part,
                default => array_map(static fn (string $of): mixed => $part[$of] ?? null, self::VARIANT),
            }];
        }

        return $name;
    }

    /**
     * Its links after its cards: a shorter suite of cards comes first whatever links it, hence the empty part between the
     * two. The combos of a former format have none.
     *
     * @param list<array{from: int, to: int, form: string}>|null $links
     *
     * @return list<mixed>
     */
    private static function links(?array $links): array
    {
        return null === $links ? [] : ['', ...array_map(ComboLinks::order(...), $links)];
    }

    /**
     * @param list<array<string, mixed>> $steps
     *
     * @return list<mixed>
     */
    private static function steps(array $steps): array
    {
        return array_merge(...array_map(static fn (array $step): array => self::name($step, self::STEP), $steps));
    }

    /**
     * Its categories, then its counters, each by its form and the ranks of its targets; none is the first of all.
     *
     * @param array{categories: list<string>, counters?: list<array{form: string, targets: list<string>}>}|null $intention
     *
     * @return list<string>
     */
    private static function intention(?array $intention): array
    {
        $ranks = array_flip(array_keys(SynthesisCounters::TARGETS));

        return [
            implode('+', $intention['categories'] ?? []),
            ...array_map(static fn (array $counter): string => $counter['form'].':'.implode('', array_map(
                static fn (string $target): int => $ranks[$target],
                $counter['targets'],
            )), $intention['counters'] ?? []),
            '',
        ];
    }

    /**
     * @param array<mixed> $node
     * @param list<string> $named the keys that already name the node
     *
     * @return iterable<array{string, int|null}> a count under its path, or `null` under the path of a misplaced row
     */
    private static function walk(array $node, string $path, array $named = []): iterable
    {
        foreach ($node as $key => $value) {
            $at = '' === $path ? (string) $key : $path.'.'.$key;
            // What a counter reduced names it by its targets, and says how much of each; a step says its turn.
            if (\in_array($key, $named, true) && !\in_array($key, ['reduced', 'steps'], true)) {
                continue;
            }
            if (\is_int($value)) {
                yield [$at, $value];
            } elseif (\is_array($value) && array_is_list($value) && isset(self::NAMES[$key])) {
                // `followed` names a card after a start, a step after a journey; `gaps`, two variants, or turns after a BREAK.
                $keys = match (true) {
                    isset($value[0]['pool']) => self::STEP,
                    isset($value[0]['turns']) && 'gaps' === $key => ['turns'],
                    default => self::NAMES[$key],
                };
                yield from self::rows($value, $at, $keys, 'steps' !== $key);
            } elseif (\is_array($value) && !array_is_list($value)) {
                yield from self::walk($value, $at);
            }
        }
    }

    /**
     * @param array<mixed> $rows
     * @param list<string> $keys
     *
     * @return iterable<array{string, int|null}>
     */
    private static function rows(array $rows, string $path, array $keys, bool $ordered): iterable
    {
        $before = null;
        foreach ($rows as $row) {
            \assert(\is_array($row));
            $name = self::name($row, $keys);
            $at = \sprintf('%s[%s]', $path, implode('/', array_map(self::written(...), $name)));
            if ($ordered && null !== $before && self::compare($before, $name) >= 0) {
                yield [$at, null];
            }
            yield from self::walk($row, $at, $keys);
            $before = $name;
        }
    }

    private static function written(mixed $part): string
    {
        return match (true) {
            \is_array($part) && 1 === \count($part) => array_keys(SynthesisCounters::TARGETS)[$part[0]],
            \is_array($part) => \sprintf(
                '%d>%d:%s',
                $part[3],
                $part[0] + $part[1] - $part[3],
                ComboLinks::FORMS[$part[2]],
            ),
            default => \is_scalar($part) ? (string) $part : 'null',
        };
    }
}
