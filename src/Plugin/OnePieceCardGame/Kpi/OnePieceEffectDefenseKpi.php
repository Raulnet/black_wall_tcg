<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

/**
 * Protection and defense by effect — one-piece E3/2.9, `effect_defense`, documented in
 * `document/deck-analyse/kpi-defense-effect.md#effect-defense`.
 *
 * Three kinds of row, never the printed `[Bloqueur]` (that is `blocker_density`) nor the printed Counter (that is
 * `counter_density`), which stay as they are:
 * - `protection`: a row of the index family `protection` — a K.O. or a departure from the field forbidden or replaced
 *   (4.11, 8.1.3.4), its form (`cannot:ko`, `would:leave`…) and the owner of the cause it names;
 * - `power_gain`: a row of the index family `power_gain` (2.6.3) that applies while the opponent attacks;
 * - `grants_blocker`: an instruction that grants `[Bloqueur]` (10.1.4.1) — read on every effect, no family names it.
 *
 * Each row gets its TIMING, read in the artifact: `counter` (the Counter step, 7.1.3.1, 10.2.4.1),
 * `opponents_attack` (`[On Your Opponent's Attack]`, « when your opponent attacks »), `block` (`[On Block]`, 7.1.2.2),
 * `opponents_turn` (`[Opponent's Turn]` or « if it is your opponent's turn », 8.3.2), `trigger` (a `[Déclenchement]`,
 * which activates on a damage, 10.1.5.1), `permanent` (a permanent or a replacement effect without
 * `[Your Turn]`, 8.1.3.3, 8.1.3.4),
 * `until_opponents_turn` (an effect of your turn whose duration runs into the opponent's, 8.1.4.2). A row of your
 * own turn only (`own_turn`), one whose « when » is not read (`when_unread`), and one whose beneficiary is the
 * opponent's (`owner:opponents`) is not counted and is listed in `excluded`. The duration is the node's or the
 * effect's (`this_battle`, `this_turn`, `until_end_of_opponents_next_turn`…), `continuous` when none is printed.
 *
 * **The total leaves the `permanent` rows out** (ADR 0334): `copies` and `seen_by_turn` count only what is played or
 * activated in defense — a window, the opponent's turn, a `[Déclenchement]`, and `until_opponents_turn`, an effect
 * RESOLVED on your turn whose duration runs into the opponent's (8.1.4.2), which is no permanent effect (8.1.3.3).
 * The detail — `by_timing`, `by_kind`, `by_duration`, `cards`, `leader` — keeps every counted row, permanent ones too.
 */
final class OnePieceEffectDefenseKpi
{
    public const ID = 'effect_defense';
    public const FAMILIES = ['protection', 'power_gain'];
    public const GRANTS_BLOCKER = 'grants_blocker';

    /** The timing that stays in the detail and out of the total (ADR 0334). */
    public const PERMANENT = 'permanent';

    private const WINDOWS = ['counter' => 'counter', 'on_opponents_attack' => 'opponents_attack',
        'on_block' => 'block'];
    private const INTO_OPPONENTS_TURN = ['until_end_of_opponents_next_end_phase', 'until_end_of_opponents_next_turn',
        'until_start_of_your_next_turn'];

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
        foreach ($this->candidates($deck, $population, $leader) as $row) {
            $reason = self::excluded($row);
            if (null === $reason) {
                $counted[] = $row;
                continue;
            }
            $excluded[] = ['effect' => $row->effectId(), 'family' => $row->family,
                'node' => (string) ($row->node['id'] ?? ''), 'number' => $row->card, 'reason' => $reason];
        }
        $describe = static fn (OnePieceEffectRow $row): array => ['duration' => self::duration($row),
            'form' => self::form($row), 'timing' => self::timing($row)];
        $total = array_values(array_filter(
            $counted,
            static fn (OnePieceEffectRow $row): bool => self::PERMANENT !== self::timing($row),
        ));

        return [
            'by_duration' => $this->grouped($counted, static fn (OnePieceEffectRow $r): string => self::duration($r)),
            'by_kind' => $this->grouped($counted, static fn (OnePieceEffectRow $r): string => $r->family),
            'by_timing' => $this->grouped($counted, static fn (OnePieceEffectRow $r): string => self::timing($r)),
            'cards' => $this->rows->byCard($counted, false, $describe),
            'copies' => $this->rows->copies($total),
            'excluded' => $excluded,
            'leader' => $this->rows->byCard($counted, true, $describe),
            'population' => $population->size(),
            'seen_by_turn' => $this->rows->seenByTurn($population, $total),
            'status' => 'measured',
            'unread' => $deck->unreadList(),
        ];
    }

    /** The timing of a row, from its section, its windows, its restrictions, its conditions and its duration. */
    public static function timing(OnePieceEffectRow $row): string
    {
        if ('trigger' === $row->section) {
            return 'trigger';
        }
        ['windows' => $windows, 'restrictions' => $restrictions] = OnePieceEffectNodes::timing($row->effect);
        foreach (self::WINDOWS as $window => $timing) {
            if (\in_array($window, $windows, true)) {
                return $timing;
            }
        }
        if (\in_array('when', $windows, true)) {
            return self::opponentAttacks($row->effect) ? 'opponents_attack' : 'when_unread';
        }
        $turns = array_map(
            static fn (array $c): ?string => \is_string($c['turn'] ?? null) ? $c['turn'] : null,
            OnePieceEffectRows::conditions($row->effect, $row->node),
        );
        if (\in_array('opponents_turn', $restrictions, true) || \in_array('opponents_turn', $turns, true)) {
            return 'opponents_turn';
        }
        if ([] === $windows && \in_array($row->effect['category'] ?? null, ['permanent', 'replacement'], true)
            && !\in_array('your_turn', $restrictions, true)) {
            return 'permanent';
        }

        return \in_array(self::duration($row), self::INTO_OPPONENTS_TURN, true) ? 'until_opponents_turn' : 'own_turn';
    }

    public static function duration(OnePieceEffectRow $row): string
    {
        $duration = $row->node['duration'] ?? $row->effect['duration'] ?? null;

        return \is_string($duration) ? $duration : 'continuous';
    }

    /** Why a row does not defend, or null when it counts. */
    private static function excluded(OnePieceEffectRow $row): ?string
    {
        $target = \is_array($row->node['target'] ?? null) ? $row->node['target'] : [];
        if ('opponents' === ($target['owner'] ?? null)) {
            return 'owner:opponents';
        }
        $timing = self::timing($row);

        return \in_array($timing, ['own_turn', 'when_unread'], true) ? $timing : null;
    }

    /** The form of a protection (`cannot:ko`, `would:leave`, with `:opponents` for a cause the opponent owns). */
    private static function form(OnePieceEffectRow $row): string
    {
        if ('protection' !== $row->family) {
            return $row->family;
        }
        $cause = \is_array($row->node['cause'] ?? null) ? $row->node['cause'] : [];
        $owner = \is_string($cause['owner'] ?? null) ? ':' . $cause['owner'] : '';

        return (string) ($row->node['predicate'] ?? '') . ':' . (string) ($row->node['verb'] ?? '') . $owner;
    }

    /** @param array<string, mixed> $effect « when your opponent attacks », read on the window's event */
    private static function opponentAttacks(array $effect): bool
    {
        foreach ((array) ($effect['windows'] ?? []) as $window) {
            $event = \is_array($window) && \is_array($window['event'] ?? null) ? $window['event'] : [];
            $subject = \is_array($event['subject'] ?? null) ? $event['subject'] : [];
            if ('attacks' === ($event['predicate'] ?? null)
                && \in_array('opponent_player', (array) ($subject['categories'] ?? []), true)) {
                return true;
            }
        }

        return false;
    }

    /** @return list<OnePieceEffectRow> the index rows of the two families, then every grant of `[Bloqueur]` */
    private function candidates(
        OnePieceCompiledDeck $deck,
        OnePiecePopulation $population,
        OnePieceLeaderConditions $leader,
    ): array {
        $rows = $this->rows->rows($deck, $population, $leader, self::FAMILIES);
        foreach (OnePieceEffectNodes::all($deck->artifacts) as $site) {
            $grants = array_column(array_filter((array) ($site['node']['grants'] ?? []), 'is_array'), 'keyword');
            if (!$site['cost'] && \in_array('blocker', $grants, true)) {
                $found = ['section' => $site['section'], 'effect' => $site['effect']];
                $rows[] = $this->rows->row(
                    $population,
                    $leader,
                    self::GRANTS_BLOCKER,
                    $site['card'],
                    $found,
                    $site['node'],
                );
            }
        }

        return $rows;
    }

    /**
     * @param list<OnePieceEffectRow>             $rows
     * @param callable(OnePieceEffectRow): string $key
     *
     * @return array<string, array<string, int>>
     */
    private function grouped(array $rows, callable $key): array
    {
        $byKey = [];
        foreach ($rows as $row) {
            $byKey[$key($row)][] = $row;
        }
        ksort($byKey, \SORT_STRING);

        return array_map(fn (array $group): array => $this->rows->copies($group), $byKey);
    }
}
