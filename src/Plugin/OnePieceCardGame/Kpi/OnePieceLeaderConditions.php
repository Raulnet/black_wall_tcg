<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;

/**
 * A condition of an artifact read against THE LEADER OF THE DECK — one-piece E3/2.8, documented in
 * `document/deck-analyse/kpi-leader-conditions.md`.
 *
 * A **Leader leaf** is a condition leaf whose subject is « your Leader » (owner `your`, category `leader`). Seven forms
 * are read with certainty from the Leader's printed characteristics, on its ENGLISH face (the compiler reads the
 * English text, ADR 0206): `type` (2.4.3), `type_including` (2.4.3.1), `name` (2.1.2), `name_including` (2.1.2.1),
 * `multicolored` (2.3.6), `color` (2.3.5) and `attribute` (2.5.4). Any other form — the Leader's power or state,
 * which depend on the game, a reference with alternatives, a leaf not resolved — is **unread**, named by its form,
 * never taken as met nor as failed. A Leader whose text gives it another name (2.1.3, verb `treat_name_as`) has its
 * name forms unread.
 *
 * A condition tree is evaluated on three values: a Leader leaf is true, false or unknown (unread); any other leaf is
 * unknown (it depends on the game); `and` is false as soon as one operand is, `or` true as soon as one is. A tree that
 * evaluates FALSE can never hold with this Leader: the effect after the « if » is never resolved (8.3.3).
 */
final readonly class OnePieceLeaderConditions
{
    public const MET = 'met';
    public const NOT_MET = 'not_met';
    public const UNREAD = 'unread';

    /** The verdict of a condition site: false whatever the game. */
    public const NEVER = 'never';

    /** The verdict of a site whose Leader leaf fails while another branch of an `or` may still hold. */
    public const OTHER_BRANCH = 'other_branch';

    /**
     * @param list<string> $types      the English types
     * @param list<string> $colors     the colour values ({@see OnePieceColor})
     * @param list<string> $attributes the attribute values ({@see OnePieceAttribute})
     */
    public function __construct(
        public string $number,
        public ?string $name,
        public array $types,
        public array $colors,
        public array $attributes,
        public bool $renamed,
    ) {
    }

    /** @param array<string, mixed>|null $artifact the Leader's artifact, when the compiler reads it */
    public static function of(CardOnePiece $leader, ?array $artifact): self
    {
        return new self(
            (string) $leader->getCardNumber(),
            $leader->getEnglishName(),
            array_map('strval', $leader->getEnglishTypes() ?? []),
            array_map(static fn (OnePieceColor $c): string => $c->value, $leader->getColors()),
            array_map(static fn (OnePieceAttribute $a): string => $a->value, $leader->getAttributes()),
            null !== $artifact && str_contains((string) json_encode($artifact), '"verb":"treat_name_as"'),
        );
    }

    /** @param array<mixed> $node */
    public static function isLeaderLeaf(array $node): bool
    {
        $subject = $node['subject'] ?? null;

        return \is_array($subject) && 'your' === ($subject['owner'] ?? null)
            && \in_array('leader', (array) ($subject['categories'] ?? []), true) && !isset($node['operator']);
    }

    /**
     * Every Leader leaf of a condition tree, depth first.
     *
     * @param array<mixed>|null $tree
     *
     * @return list<array<string, mixed>>
     */
    public static function leaves(?array $tree): array
    {
        if (null === $tree) {
            return [];
        }
        if (isset($tree['operator'])) {
            $leaves = [];
            foreach ((array) ($tree['operands'] ?? []) as $operand) {
                array_push($leaves, ...self::leaves(\is_array($operand) ? $operand : null));
            }

            return $leaves;
        }

        return self::isLeaderLeaf($tree) ? [$tree] : [];
    }

    /**
     * A Leader leaf read: its form, the value it names, and `met`, `not_met` or `unread`.
     *
     * @param array<string, mixed> $leaf
     *
     * @return array{form: string, value: string|null, verdict: string}
     */
    public function read(array $leaf): array
    {
        [$form, $value] = self::form($leaf);
        $holds = true === ($leaf['resolved'] ?? false) ? $this->holds($form, $value) : null;
        if (null !== $holds && true === ($leaf['negated'] ?? false)) {
            $holds = !$holds;
        }

        return [
            'form' => true === ($leaf['resolved'] ?? false) ? $form : 'unresolved',
            'value' => $value,
            'verdict' => null === $holds ? self::UNREAD : ($holds ? self::MET : self::NOT_MET),
        ];
    }

    /**
     * The verdict of a condition site: null without a Leader leaf; `never`, `met`, `other_branch` or `unread`.
     *
     * @param array<mixed>|null $tree
     */
    public function verdict(?array $tree): ?string
    {
        $leaves = self::leaves($tree);
        if ([] === $leaves) {
            return null;
        }
        if (false === $this->evaluate((array) $tree)) {
            return self::NEVER;
        }
        $verdicts = array_map(fn (array $leaf): string => $this->read($leaf)['verdict'], $leaves);
        if (\in_array(self::UNREAD, $verdicts, true)) {
            return self::UNREAD;
        }

        return \in_array(self::NOT_MET, $verdicts, true) ? self::OTHER_BRANCH : self::MET;
    }

    /** @param array<mixed> $tree true, false, or null when the game decides */
    private function evaluate(array $tree): ?bool
    {
        if (!isset($tree['operator'])) {
            return self::isLeaderLeaf($tree) ? match ($this->read($tree)['verdict']) {
                self::MET => true,
                self::NOT_MET => false,
                default => null,
            } : null;
        }
        $values = array_map(
            fn (mixed $operand): ?bool => \is_array($operand) ? $this->evaluate($operand) : null,
            (array) $tree['operands'],
        );
        $decisive = 'and' === $tree['operator'] ? false : true;
        if (\in_array($decisive, $values, true)) {
            return $decisive;
        }

        return \in_array(null, $values, true) ? null : !$decisive;
    }

    /**
     * @param array<string, mixed> $leaf
     *
     * @return array{string, string|null}
     */
    private static function form(array $leaf): array
    {
        $object = \is_array($leaf['object'] ?? null) ? $leaf['object'] : [];
        $filter = $object;
        if (!isset($object['filter']) && 1 === \count((array) ($object['filters'] ?? []))) {
            $filter = (array) $object['filters'][0];
        }
        $id = \is_string($filter['filter'] ?? null) ? $filter['filter'] : null;
        $value = \is_array($filter['value'] ?? null) ? $filter['value'] : [];
        $text = $value['text'] ?? $value['color'] ?? $value['attribute'] ?? null;
        if (true === ($filter['negated'] ?? false) || (isset($value['alternatives']))) {
            return [($leaf['predicate'] ?? '') . ':' . ($id ?? '') . (isset($value['alternatives']) ? ':alternatives'
                : ':negated'), \is_string($text) ? $text : null];
        }

        return [$id ?? ($leaf['predicate'] ?? '') . ':', \is_string($text) ? $text : null];
    }

    private function holds(string $form, ?string $value): ?bool
    {
        if ('multicolored' === $form) {
            return \count($this->colors) >= 2;
        }
        if (null === $value || (str_starts_with($form, 'name') && ($this->renamed || null === $this->name))) {
            return null;
        }
        $types = $this->types;
        if (str_starts_with($form, 'type') && [] === $types) {
            return null;
        }

        return match ($form) {
            'type' => \in_array($value, $types, true),
            'type_including' => [] !== array_filter($types, static fn (string $t): bool => str_contains($t, $value)),
            'name' => $value === $this->name,
            'name_including' => str_contains((string) $this->name, $value),
            'color' => \in_array($value, $this->colors, true),
            'attribute' => \in_array($value, $this->attributes, true),
            default => null,
        };
    }
}
