<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

/**
 * The cost and the power a card of the deck has ON THE FIELD by its own permanent effect — one-piece E3/2.10
 * (ADR 0333), documented in `document/deck-analyse/kpi-search.md#valeur-modifiee`.
 *
 * A **self modifier** is an instruction of a `permanent` effect of the card's text (8.1.3.3) whose target is « this
 * Character » (owner `this`, category `character`) and whose modifier is `cost_increase`, `cost_decrease`,
 * `power_increase` or `power_decrease` (2.7.6, 2.6.3). It is READ when the effect has no window and no restriction
 * and its value is a number, and when it holds without condition or under conditions made only of Leader leaves that
 * the Leader of the deck meets ({@see OnePieceLeaderConditions}); the conditions are those of the instruction and of
 * every instruction before it (ADR 0324). A Leader condition that never holds is read too, and NOT applied. Any other
 * self modifier is **unread**, named by its reason, and the card keeps its printed value: a restriction (`[DON!! x1]`,
 * `[Your Turn]`, `[Opponent's Turn]`), a condition the game decides (« if there is a Character … », « if it is your
 * opponent's turn »), a Leader leaf not read, a value counted (« for every 4 cards in your trash »), a target that is
 * not this Character. A bonus another card gives and a resolved effect (`[On Play] … this turn`) are not self
 * modifiers and are not read at all.
 *
 * The value applies to « this Character », a card in the Character area (2.2.4.1) — the official FAQ of EB05-047,
 * OP17-089 and OP17-119 says the +12 never applies in the hand, the trash or the deck — so only a description of a
 * `character` reads it ({@see OnePieceCardDescription::matches()}); a « Character card » (2.2.4.2) keeps the printed
 * value, and a `base_cost` / `base_power` is always the printed one (4.9.2).
 */
final readonly class OnePieceSelfModifiers
{
    private const MODIFIERS = ['cost_increase' => ['cost', 1], 'cost_decrease' => ['cost', -1],
        'power_increase' => ['power', 1], 'power_decrease' => ['power', -1]];

    /**
     * @param array<string, array<string, int>>         $deltas number => cost|power => what its read self modifiers add
     * @param list<array<string, mixed>>                  $read
     * @param list<array<string, mixed>>                  $unread
     */
    private function __construct(private array $deltas, private array $read, private array $unread)
    {
    }

    public static function none(): self
    {
        return new self([], [], []);
    }

    /** The self modifiers of every card of the main deck that the compiler reads whole. */
    public static function of(
        OnePieceCompiledDeck $deck,
        OnePiecePopulation $population,
        OnePieceLeaderConditions $leader,
    ): self {
        $deltas = [];
        $read = [];
        $unread = [];
        foreach ($population->cards as $card) {
            foreach (self::sites($deck->artifacts[$card->number] ?? []) as [$effect, $node, $kind, $sign]) {
                $where = ['characteristic' => $kind, 'effect' => (string) ($effect['id'] ?? ''),
                    'node' => (string) ($node['id'] ?? ''), 'number' => $card->number];
                $reason = self::reason($effect, $node, $leader);
                if (null !== $reason && 'leader_condition:never' !== $reason) {
                    $unread[] = $where + ['reason' => $reason];
                    continue;
                }
                $value = $sign * (int) $node['modifier']['value'];
                $applied = null === $reason;
                $read[] = ['applied' => $applied] + $where + ['value' => $value];
                if ($applied) {
                    $deltas[$card->number] ??= ['cost' => 0, 'power' => 0];
                    $deltas[$card->number][$kind] += $value;
                }
            }
        }

        return new self($deltas, $read, $unread);
    }

    /** The cost of the card in the Character area: printed, plus its read self modifiers; null stays null. */
    public function cost(OnePiecePopulationCard $card): ?int
    {
        return null === $card->cost ? null : $card->cost + ($this->deltas[$card->number]['cost'] ?? 0);
    }

    /** The power of the card in the Character area: printed, plus its read self modifiers; null stays null. */
    public function power(OnePiecePopulationCard $card): ?int
    {
        return null === $card->power ? null : $card->power + ($this->deltas[$card->number]['power'] ?? 0);
    }

    /**
     * The payload part: every self modifier read (`applied` false under a Leader condition that never holds) and
     * every one not read, with its reason.
     *
     * @return array{read: list<array<string, mixed>>, unread: list<array<string, mixed>>}
     */
    public function payload(): array
    {
        return ['read' => $this->read, 'unread' => $this->unread];
    }

    /**
     * Every self modifier of an artifact's text: `[effect, node, cost|power, sign]`.
     *
     * @param array<string, mixed> $artifact
     *
     * @return list<array{array<string, mixed>, array<string, mixed>, string, int}>
     */
    private static function sites(array $artifact): array
    {
        $sites = [];
        foreach (array_filter((array) ($artifact['text'] ?? []), 'is_array') as $effect) {
            if ('permanent' !== ($effect['category'] ?? null)) {
                continue;
            }
            foreach (OnePieceEffectNodes::flatten((array) ($effect['instructions'] ?? [])) as $node) {
                $modifier = \is_array($node['modifier'] ?? null) ? $node['modifier'] : [];
                $target = \is_array($node['target'] ?? null) ? $node['target'] : [];
                $kind = self::MODIFIERS[(string) ($modifier['modifier'] ?? '')] ?? null;
                if (null !== $kind && 'this' === ($target['owner'] ?? null)) {
                    $sites[] = [$effect, $node, $kind[0], $kind[1]];
                }
            }
        }

        return $sites;
    }

    /**
     * Why a self modifier is not applied with certainty, or null when it always applies on the field.
     *
     * @param array<string, mixed> $effect
     * @param array<string, mixed> $node
     */
    private static function reason(array $effect, array $node, OnePieceLeaderConditions $leader): ?string
    {
        $categories = array_map('strval', (array) ($node['target']['categories'] ?? []));
        if (['character'] !== $categories) {
            return 'target:' . implode('|', $categories);
        }
        if ([] !== (array) ($effect['windows'] ?? [])) {
            return 'window';
        }
        foreach ((array) ($effect['restrictions'] ?? []) as $restriction) {
            return 'restriction:' . (\is_array($restriction) ? (string) ($restriction['keyword'] ?? '?') : '?');
        }
        if (!\is_int($node['modifier']['value'] ?? null)) {
            return 'value:counted';
        }
        foreach (OnePieceEffectRows::conditions($effect, $node) as $tree) {
            $reason = self::condition($tree, $leader);
            if (null !== $reason) {
                return $reason;
            }
        }

        return null;
    }

    /** @param array<string, mixed> $tree null when the Leader of the deck always meets it */
    private static function condition(array $tree, OnePieceLeaderConditions $leader): ?string
    {
        if (!self::onlyLeaderLeaves($tree)) {
            return 'condition:game';
        }

        return match ($leader->verdict($tree)) {
            OnePieceLeaderConditions::MET => null,
            OnePieceLeaderConditions::NEVER => 'leader_condition:never',
            default => 'leader_condition:unread',
        };
    }

    /** @param array<mixed> $tree */
    private static function onlyLeaderLeaves(array $tree): bool
    {
        if (!isset($tree['operator'])) {
            return OnePieceLeaderConditions::isLeaderLeaf($tree);
        }
        foreach ((array) ($tree['operands'] ?? []) as $operand) {
            if (!\is_array($operand) || !self::onlyLeaderLeaves($operand)) {
                return false;
            }
        }

        return true;
    }
}
