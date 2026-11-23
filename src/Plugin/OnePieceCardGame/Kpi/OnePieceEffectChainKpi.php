<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

/**
 * The chains between the cards of a deck — one-piece E3/2.9, `effect_chains`, documented in
 * `document/deck-analyse/kpi-chains.md#effect-chains`. A measure of the analysis, NOT the `DeckChainsInterface`
 * contract, which it does not implement.
 *
 * A PAIR `(A, B)` of two DISTINCT numbers of the deck exists when an effect of A designates a card that B is
 * ({@see OnePieceCardDescription}, on B's printed characteristics), by one RELATION:
 * - `search`: a search of A takes B ({@see OnePieceSearchSelection}, 11.3.1);
 * - `play_from_hand`, `play_from_trash`, `play_from_deck`: A plays B from that zone (4.7.1, 3.5);
 * - `recover_from_trash`: A adds B from the trash to the hand (3.5);
 * - `requires_in_play`: a condition of A asks that B be on the field — « if you have [B] », « if there is a Character
 *   with a cost of 12 or more » (8.3.3, 2.1.2, 2.4.3).
 * A is any card read whole, the Leader included; B is a card of the main deck. Published: the pairs with the copies of
 * each card, their count by relation — never a score —, the sites that designate no card of the deck (`unmatched`),
 * the conditions of absence (« if you have no other [King] ») apart, and the descriptions not read.
 */
final class OnePieceEffectChainKpi
{
    public const ID = 'effect_chains';
    public const RELATIONS = ['play_from_deck', 'play_from_hand', 'play_from_trash', 'recover_from_trash',
        'requires_in_play', 'search'];

    private const PLAY_FROM = ['hand_zone' => 'play_from_hand', 'trash_zone' => 'play_from_trash',
        'deck_zone' => 'play_from_deck'];

    /** The objects of a condition that are counts of a zone, not a card on the field (`effect_trash_life`). */
    private const COUNTED = ['life_card', 'don_card'];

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
        $result = ['absence' => [], 'pairs' => [], 'unmatched' => [], 'unread_descriptions' => []];
        $modifiers = OnePieceSelfModifiers::of($deck, $population, $leader);
        foreach ($this->sites($deck) as $site) {
            $this->pair($site, $population, $leader, $modifiers, $result);
        }
        usort($result['pairs'], static fn (array $a, array $b): int => [$a['from'], $a['to'], $a['relation'],
            $a['effect'], $a['node']] <=> [$b['from'], $b['to'], $b['relation'], $b['effect'], $b['node']]);
        $byRelation = array_fill_keys(self::RELATIONS, 0);
        foreach ($result['pairs'] as $pair) {
            ++$byRelation[$pair['relation']];
        }

        return $result + [
            'by_relation' => $byRelation,
            'modified_values' => $modifiers->payload(),
            'distinct_pairs' => \count(array_unique(array_map(
                static fn (array $p): string => $p['from'] . '>' . $p['to'],
                $result['pairs'],
            ))),
            'status' => 'measured',
            'unread' => $deck->unreadList(),
        ];
    }

    /**
     * @param array<string, mixed> $site
     * @param array<string, mixed> $result
     */
    private function pair(
        array $site,
        OnePiecePopulation $population,
        OnePieceLeaderConditions $leader,
        OnePieceSelfModifiers $modifiers,
        array &$result,
    ): void {
        $where = ['effect' => (string) ($site['effect']['id'] ?? ''), 'node' => (string) ($site['node']['id'] ?? ''),
            'number' => $site['card'], 'relation' => $site['relation']];
        if (null !== $site['reason']) {
            $result['unread_descriptions'][] = $where + ['reason' => $site['reason']];

            return;
        }
        $summaries = array_map(static fn (array $d): array => OnePieceCardDescription::summary($d), $site['targets']);
        if ($site['absence']) {
            $result['absence'][] = $where + ['descriptions' => $summaries];

            return;
        }
        $row = $this->rows->row($population, $leader, $site['relation'], $site['card'], ['section' => $site['section'],
            'effect' => $site['effect']], $site['node']);
        $answering = array_values(array_filter(
            OnePieceSearchTargetKpi::answering($site['targets'], $population, $site['card'], $modifiers),
            static fn (array $b): bool => $b['number'] !== $site['card'],
        ));
        if ([] === $answering) {
            $result['unmatched'][] = $where + ['descriptions' => $summaries];

            return;
        }
        foreach ($answering as $b) {
            $result['pairs'][] = ['conditional' => $row->conditional, 'effect' => $where['effect'],
                'from' => $site['card'], 'from_copies' => $row->copies, 'never' => $row->never,
                'node' => $where['node'], 'relation' => $site['relation'], 'section' => $site['section'],
                'to' => $b['number'], 'to_copies' => $b['copies']];
        }
    }

    /**
     * Every site of every effect that designates a card: its relation, its descriptions, or why they are not read.
     *
     * @return list<array<string, mixed>>
     */
    private function sites(OnePieceCompiledDeck $deck): array
    {
        $sites = [];
        foreach ($deck->artifacts as $number => $artifact) {
            foreach (OnePieceEffectNodes::effects($artifact) as [$section, $effect]) {
                $nodes = OnePieceEffectNodes::flatten((array) ($effect['instructions'] ?? []));
                $base = ['card' => (string) $number, 'section' => $section, 'effect' => $effect];
                if (\is_array($effect['condition'] ?? null)) {
                    array_push($sites, ...self::required($base + ['node' => $nodes[0] ?? []], $effect['condition']));
                }
                foreach ($nodes as $node) {
                    $designated = self::designated($effect, $node);
                    if (null !== $designated) {
                        $sites[] = $base + ['node' => $node, 'absence' => false] + $designated;
                    }
                    if (\is_array($node['condition'] ?? null)) {
                        array_push($sites, ...self::required($base + ['node' => $node], $node['condition']));
                    }
                }
            }
        }

        return $sites;
    }

    /**
     * What an instruction designates: a search, a card played, a card recovered — or null.
     *
     * @param array<string, mixed> $effect
     * @param array<string, mixed> $node
     *
     * @return array{relation: string, targets: list<array<string, mixed>>, reason: string|null}|null
     */
    private static function designated(array $effect, array $node): ?array
    {
        $verb = $node['verb'] ?? null;
        $from = OnePieceEffectNodes::zone($node, 'from');
        if ('look_at' === $verb && 'deck_zone' === $from) {
            $selection = OnePieceSearchSelection::of($effect, $node);
            if ('no_selection' === $selection['reason']) {
                return null;
            }

            return self::described('search', $selection['descriptions'], $selection['reason']);
        }
        $target = \is_array($node['target'] ?? null) ? $node['target'] : [];
        $relation = match (true) {
            'play' === $verb && isset(self::PLAY_FROM[$from]) => self::PLAY_FROM[$from],
            'add' === $verb && 'trash_zone' === $from && 'hand_zone' === OnePieceEffectNodes::zone($node, 'to')
                => 'recover_from_trash',
            default => null,
        };
        if (null === $relation || 'this' === ($target['owner'] ?? null)) {
            return null;
        }

        return self::described($relation, [$target], null);
    }

    /**
     * @param list<array<string, mixed>> $targets
     *
     * @return array{relation: string, targets: list<array<string, mixed>>, reason: string|null}
     */
    private static function described(string $relation, array $targets, ?string $reason): array
    {
        foreach ($targets as $target) {
            $reason ??= OnePieceCardDescription::unread($target);
        }

        return ['relation' => $relation, 'targets' => $targets, 'reason' => $reason];
    }

    /**
     * The leaves of a condition that ask for a card on the field: « you have [B] » (subject you, an object that
     * describes a card by at least one filter, not a count of the Life or the DON!!, not in a zone other than the
     * field), « there is a Character … » (a subject without owner). An object counted 0 is a condition of ABSENCE.
     *
     * @param array<string, mixed> $base
     * @param array<mixed>         $tree
     *
     * @return list<array<string, mixed>>
     */
    private static function required(array $base, array $tree): array
    {
        if (isset($tree['operator'])) {
            $sites = [];
            foreach (array_filter((array) ($tree['operands'] ?? []), 'is_array') as $operand) {
                array_push($sites, ...self::required($base, $operand));
            }

            return $sites;
        }
        $subject = \is_array($tree['subject'] ?? null) ? $tree['subject'] : [];
        $object = \is_array($tree['object'] ?? null) ? $tree['object'] : [];
        $card = match (true) {
            'has' === ($tree['predicate'] ?? null) && ['self_player'] === ($subject['categories'] ?? null) => $object,
            'is' === ($tree['predicate'] ?? null) && 'indefinite' === ($subject['owner'] ?? null)
                && [] === $object => $subject,
            default => null,
        };
        $zone = \is_array($card['zone'] ?? null) ? ($card['zone']['zone'] ?? null) : null;
        if (null === $card || [] !== array_intersect((array) ($card['categories'] ?? []), self::COUNTED)
            || !\in_array($zone, [null, 'field'], true)
            || [] === (array) ($card['filters'] ?? [])) {
            return [];
        }
        $quantity = \is_array($card['quantity'] ?? null) ? $card['quantity'] : [];
        $absence = 0 === ($quantity['value'] ?? null) && null === ($quantity['comparator'] ?? null);

        return [$base + ['absence' => $absence] + self::described('requires_in_play', [$card], null)];
    }
}
