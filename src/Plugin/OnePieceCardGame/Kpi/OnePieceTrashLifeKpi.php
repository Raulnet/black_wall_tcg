<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

/**
 * What a deck asks of its trash and its Life, and what feeds them — one-piece E3/2.9, `effect_trash_life`,
 * documented in `document/deck-analyse/kpi-trash-life.md#effect-trash-life`.
 *
 * **The conditions**: every leaf of a condition (an effect's, an instruction's) that counts the cards of a trash
 * (3.5) or of a Life (3.10) — the number of cards in a zone is open information (3.1.4), and an « if » is not resolved
 * while it does not hold (8.3.3). Each is read with its zone, whose zone it is (`your`, `opponents`), its comparator
 * (`or_more`, `or_less`, `exactly`) and its threshold; a leaf whose threshold is not a number is `unread`, named. A
 * value counted on those zones (« +1000 power for every 4 cards in your trash ») is listed apart (`counted`).
 *
 * **The feeds**: every instruction, the cost's included (8.3.1), that moves cards INTO a trash — `trash_from_hand`,
 * `trash_from_deck` (the « rest » of a look included), `trash_from_field` — or OUT of it (`leave_trash`: played,
 * added or placed from the trash), or that adds a card to a Life (`life_add`) or takes one from it (`life_remove`),
 * with whose zone it is. Their copies are counted by kind in the three groups of {@see OnePieceEffectRows}. A K.O.
 * that sends a Character to its owner's trash (3.5.1) is not a feed here: it is the opponent's choice or a removal.
 */
final class OnePieceTrashLifeKpi
{
    public const ID = 'effect_trash_life';
    public const KINDS = ['leave_trash', 'life_add:opponents', 'life_add:your', 'life_remove:opponents',
        'life_remove:your', 'trash_from_deck', 'trash_from_field', 'trash_from_hand'];

    private const COMPARATORS = ['or_more' => 'or_more', 'or_less' => 'or_less'];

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
        [$conditions, $counted] = $this->conditions($deck, $population);
        $feeds = [];
        foreach (OnePieceEffectNodes::all($deck->artifacts) as $site) {
            $kind = self::kind($site['node']);
            if (null !== $kind) {
                $feeds[] = [$kind, $this->rows->row(
                    $population,
                    $leader,
                    $kind,
                    $site['card'],
                    ['section' => $site['section'], 'effect' => $site['effect']],
                    $site['node'],
                )];
            }
        }
        $byKind = [];
        foreach (self::KINDS as $kind) {
            $byKind[$kind] = $this->rows->copies(array_values(array_map(
                static fn (array $f): OnePieceEffectRow => $f[1],
                array_filter($feeds, static fn (array $f): bool => $f[0] === $kind),
            )));
        }
        $describe = static fn (OnePieceEffectRow $row): array => ['cost' => str_contains((string) ($row->node['id']
            ?? ''), '.k.'), 'kind' => $row->family, 'quantity' => $row->quantity()];
        $rows = array_map(static fn (array $f): OnePieceEffectRow => $f[1], $feeds);

        return [
            'conditions' => array_values(array_filter(
                $conditions,
                static fn (array $c): bool => null === $c['reason'],
            )),
            'counted' => $counted,
            'feeds' => ['by_kind' => $byKind, 'cards' => $this->rows->byCard($rows, false, $describe),
                'leader' => $this->rows->byCard($rows, true, $describe)],
            'status' => 'measured',
            'unread' => $deck->unreadList(),
            'unread_conditions' => array_values(array_filter($conditions, static fn (array $c): bool =>
                null !== $c['reason'])),
        ];
    }

    /**
     * The kind of feed of a node, or null.
     *
     * @param array<string, mixed> $node
     */
    public static function kind(array $node): ?string
    {
        $verb = $node['verb'] ?? null;
        $from = OnePieceEffectNodes::zone($node, 'from');
        $to = OnePieceEffectNodes::zone($node, 'to');
        $target = \is_array($node['target'] ?? null) ? $node['target'] : [];
        if ('trash_zone' === $from && \in_array($verb, ['play', 'add', 'place'], true)) {
            return 'leave_trash';
        }
        if ('life_zone' === $to && 'add' === $verb) {
            return 'life_add:' . self::owner($node, 'to');
        }
        if ('life_zone' === $from && \in_array($verb, ['add', 'trash'], true)) {
            return 'life_remove:' . self::owner($node, 'from');
        }
        if ('trash' !== $verb || null !== ($node['actor'] ?? null)) {
            return null;
        }

        return match (true) {
            'hand_zone' === $from => 'trash_from_hand',
            'deck_zone' === $from, \in_array('rest_of_cards', (array) ($target['categories'] ?? []), true)
                => 'trash_from_deck',
            \in_array($target['owner'] ?? null, ['this', 'your'], true) => 'trash_from_field',
            default => null,
        };
    }

    /** @param array<string, mixed> $node whose zone, `your` unless the node or its actor says the opponent's */
    private static function owner(array $node, string $key): string
    {
        $zone = \is_array($node[$key] ?? null) ? $node[$key] : [];
        $owner = $zone['owner'] ?? null;

        return \in_array($owner, ['opponents', 'their'], true) || null !== ($node['actor'] ?? null)
            ? 'opponents' : 'your';
    }

    /**
     * The condition leaves on a trash or a Life, and the values counted on them.
     *
     * @return array{list<array<string, mixed>>, list<array<string, mixed>>}
     */
    private function conditions(OnePieceCompiledDeck $deck, OnePiecePopulation $population): array
    {
        $conditions = [];
        $counted = [];
        foreach ($deck->artifacts as $number => $artifact) {
            $copies = $population->card((string) $number)->copies ?? 1;
            foreach (OnePieceEffectNodes::effects($artifact) as [$section, $effect]) {
                $where = ['copies' => $copies, 'effect' => (string) ($effect['id'] ?? ''),
                    'number' => (string) $number, 'section' => $section];
                $trees = [(string) ($effect['id'] ?? '') => $effect['condition'] ?? null];
                foreach (OnePieceEffectNodes::flatten((array) ($effect['instructions'] ?? [])) as $node) {
                    $trees[(string) ($node['id'] ?? '')] = $node['condition'] ?? null;
                    $zone = self::countedZone($node);
                    if (null !== $zone) {
                        $counted[] = $where + ['node' => (string) ($node['id'] ?? ''), 'zone' => $zone];
                    }
                }
                foreach ($trees as $site => $tree) {
                    foreach (self::leaves($tree) as $leaf) {
                        $read = self::read($leaf);
                        if (null !== $read) {
                            $conditions[] = $where + ['site' => (string) $site] + $read;
                        }
                    }
                }
            }
        }

        return [$conditions, $counted];
    }

    /**
     * @param mixed $tree
     *
     * @return list<array<string, mixed>>
     */
    private static function leaves(mixed $tree): array
    {
        if (!\is_array($tree)) {
            return [];
        }
        if (!isset($tree['operator'])) {
            return [$tree];
        }
        $leaves = [];
        foreach ((array) ($tree['operands'] ?? []) as $operand) {
            array_push($leaves, ...self::leaves($operand));
        }

        return $leaves;
    }

    /**
     * A leaf on a trash or a Life: `{zone, owner, comparator, value, filters, reason}`, or null for another leaf.
     *
     * @param array<string, mixed> $leaf
     *
     * @return array<string, mixed>|null
     */
    private static function read(array $leaf): ?array
    {
        $subject = \is_array($leaf['subject'] ?? null) ? $leaf['subject'] : [];
        $object = \is_array($leaf['object'] ?? null) ? $leaf['object'] : [];
        $player = (array) ($subject['categories'] ?? []);
        $zone = \is_array($object['zone'] ?? null) ? ($object['zone']['zone'] ?? null) : null;
        $life = \in_array('life_card', (array) ($object['categories'] ?? []), true);
        if ('has' !== ($leaf['predicate'] ?? null) || !($life || 'trash_zone' === $zone)
            || [] === array_intersect($player, ['self_player', 'opponent_player'])) {
            return null;
        }
        $quantity = \is_array($object['quantity'] ?? null) ? $object['quantity'] : [];
        $value = $quantity['value'] ?? 0;
        $comparator = $quantity['comparator'] ?? null;

        return [
            'comparator' => self::COMPARATORS[$comparator]
                ?? (null === $comparator ? 'exactly' : (string) $comparator),
            'filters' => OnePieceCardDescription::summary($object)['filters'],
            'owner' => \in_array('opponent_player', $player, true) ? 'opponents' : 'your',
            'reason' => \is_int($value) ? null : 'threshold_unread',
            'value' => \is_int($value) ? $value : null,
            'zone' => $life ? 'life' : 'trash',
        ];
    }

    /** @param array<string, mixed> $node the zone a value of the node is counted on (`trash`, `life`), or null */
    private static function countedZone(array $node): ?string
    {
        $value = \is_array($node['modifier'] ?? null) ? ($node['modifier']['value'] ?? null) : null;
        $counted = \is_array($value) && \is_array($value['counted'] ?? null) ? $value['counted'] : [];
        $zone = \is_array($counted['zone'] ?? null) ? ($counted['zone']['zone'] ?? null) : null;

        return match (true) {
            'trash_zone' === $zone => 'trash',
            \in_array('life_card', (array) ($counted['categories'] ?? []), true) => 'life',
            default => null,
        };
    }
}
