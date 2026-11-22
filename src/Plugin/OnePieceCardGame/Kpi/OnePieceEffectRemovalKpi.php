<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

/**
 * Removal by effect — one-piece E3/2.8, `effect_removal`, documented in
 * `document/deck-analyse/kpi-effect.md#effect-removal`.
 *
 * The rows of the index families `removal` (K.O., trash, return to the hand, to the deck or to the Life) and `resting`
 * (4.4.1.2) whose target is a Character (2.2.4) the opponent may own: owner `opponents`, or no owner at all — « up to 1
 * Character » may be either player's. A target that is this card, one of yours, a pronoun (an anaphora is never
 * followed, as the index does not follow it) or not a Character is not counted and is listed in `excluded` with its
 * reason. Each counted row is read in the artifact: its KIND (`ko`, `trash`, `hand`, `deck_bottom`, `deck_top`,
 * `deck`, `life`, `rest`) and its BOUNDS — a printed maximum on the target's cost, base cost, power or base power, or
 * on the total cost of the targets. The copies are counted by kind and by bound in the three groups of
 * {@see OnePieceEffectRows}, and drawn by turn and seat.
 */
final class OnePieceEffectRemovalKpi
{
    public const ID = 'effect_removal';
    public const FAMILIES = ['removal', 'resting'];

    /** The characteristics a bound can read on the target (2.6, 2.7). */
    public const BOUNDED = ['cost', 'base_cost', 'power', 'base_power'];

    public function __construct(private readonly OnePieceEffectRows $rows)
    {
    }

    /** @return array<string, mixed> */
    public function payload(
        OnePieceCompiledDeck $deck,
        OnePiecePopulation $population,
        OnePieceLeaderConditions $leader,
    ): array {
        if (!$deck->isMeasured()) {
            return $deck->notMeasuredPayload();
        }
        $counted = [];
        $excluded = [];
        foreach ($this->rows->rows($deck, $population, $leader, self::FAMILIES) as $row) {
            $reason = self::excluded($row);
            if (null === $reason) {
                $counted[] = $row;
                continue;
            }
            $excluded[] = ['effect' => $row->effectId(), 'node' => (string) ($row->node['id'] ?? ''),
                'number' => $row->card, 'reason' => $reason];
        }
        $describe = static fn (OnePieceEffectRow $row): array => [
            'bounds' => self::bounds($row), 'kind' => self::kind($row), 'quantity' => $row->quantity()];

        return [
            'by_bound' => $this->grouped($counted, static fn (OnePieceEffectRow $r): array => self::boundKeys($r)),
            'by_kind' => $this->grouped($counted, static fn (OnePieceEffectRow $r): array => [self::kind($r)]),
            'cards' => $this->rows->byCard($counted, false, $describe),
            'copies' => $this->rows->copies($counted),
            'excluded' => $excluded,
            'leader' => $this->rows->byCard($counted, true, $describe),
            'population' => $population->size(),
            'seen_by_turn' => $this->rows->seenByTurn($population, $counted),
            'status' => 'measured',
            'unread' => $deck->unreadList(),
        ];
    }

    /** Why a row does not remove an opponent's Character, or null when it counts. */
    public static function excluded(OnePieceEffectRow $row): ?string
    {
        $target = \is_array($row->node['target'] ?? null) ? $row->node['target'] : [];
        $categories = (array) ($target['categories'] ?? []);
        if (\in_array('pronoun', $categories, true)) {
            return 'anaphora';
        }
        if (!\in_array('character', $categories, true)) {
            return 'not_character';
        }
        $owner = $target['owner'] ?? null;

        return null === $owner || 'opponents' === $owner ? null : 'owner:' . (string) $owner;
    }

    /** The kind of removal the node prints: its verb, and where the card goes. */
    public static function kind(OnePieceEffectRow $row): string
    {
        $verb = (string) ($row->node['verb'] ?? '');
        $to = \is_array($row->node['to'] ?? null) ? $row->node['to'] : [];

        return match (true) {
            'ko' === $verb, 'trash' === $verb => $verb,
            'rest' === $verb => 'rest',
            'hand_zone' === ($to['zone'] ?? null) => 'hand',
            'life_zone' === ($to['zone'] ?? null) => 'life',
            'deck_zone' === ($to['zone'] ?? null) => \in_array($to['position'] ?? null, ['bottom', 'top'], true)
                ? 'deck_' . $to['position'] : 'deck',
            default => $verb,
        };
    }

    /**
     * The printed bounds of the target: `{characteristic, comparator, value}`, `total_cost` for a sum over the
     * targets; empty when the target prints none.
     *
     * @return list<array{characteristic: string, comparator: string, value: int}>
     */
    public static function bounds(OnePieceEffectRow $row): array
    {
        $target = \is_array($row->node['target'] ?? null) ? $row->node['target'] : [];
        $bounds = [];
        foreach ((array) ($target['filters'] ?? []) as $filter) {
            if (\is_array($filter) && \in_array($filter['filter'] ?? null, self::BOUNDED, true)
                && \is_string($filter['comparator'] ?? null) && \is_int($filter['value'] ?? null)) {
                $bounds[] = ['characteristic' => (string) $filter['filter'], 'comparator' => $filter['comparator'],
                    'value' => $filter['value']];
            }
        }
        $total = \is_array($target['total'] ?? null) ? $target['total'] : [];
        if (\is_string($total['characteristic'] ?? null) && \is_string($total['comparator'] ?? null)
            && \is_int($total['value'] ?? null)) {
            $bounds[] = ['characteristic' => 'total_' . $total['characteristic'],
                'comparator' => $total['comparator'], 'value' => $total['value']];
        }

        return $bounds;
    }

    /** @return list<string> */
    private static function boundKeys(OnePieceEffectRow $row): array
    {
        $keys = array_map(
            static fn (array $b): string => $b['characteristic'] . '_' . $b['comparator'] . '_' . $b['value'],
            self::bounds($row),
        );

        return [] === $keys ? ['none'] : $keys;
    }

    /**
     * @param list<OnePieceEffectRow>                   $rows
     * @param callable(OnePieceEffectRow): list<string> $keys
     *
     * @return array<string, array<string, int>>
     */
    private function grouped(array $rows, callable $keys): array
    {
        $byKey = [];
        foreach ($rows as $row) {
            foreach ($keys($row) as $key) {
                $byKey[$key][] = $row;
            }
        }
        ksort($byKey, \SORT_STRING);

        return array_map(fn (array $group): array => $this->rows->copies($group), $byKey);
    }
}
