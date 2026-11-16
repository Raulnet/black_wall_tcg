<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Index;

/**
 * **One pattern of a family of `effect-families.json`** (one-piece E4/5.2), read on an instruction of an artifact or
 * on the event a replacement replaces. A key PRESENT in the pattern constrains — `null` included, `predicate: null`
 * meaning « no predicate » —, a key ABSENT does not: `from` and `to` compare the zone, `modifier` the modifier's id,
 * the others the field itself. `targetCategories` asks for a target whose categories are not empty and all in the
 * list — never an anaphora followed to what it reprises: a pronoun is not a Character.
 */
final readonly class FamilyMatcher
{
    public const INSTRUCTION = 'instruction';
    public const REPLACED_EVENT = 'replaced_event';
    private const FIELDS = ['verb', 'predicate', 'modifier', 'from', 'to'];

    /**
     * @param array<string, string|null> $constraints
     * @param list<string>|null          $categories
     */
    public function __construct(public string $node, private array $constraints, private ?array $categories)
    {
    }

    /**
     * @param array<string, mixed> $pattern a pattern as the dictionary writes it
     * @param list<string>         $field   the dictionary's `fieldCategories`, what `targetCategories: "field"` names
     */
    public static function of(array $pattern, array $field): self
    {
        $constraints = [];
        foreach (self::FIELDS as $key) {
            if (\array_key_exists($key, $pattern)) {
                $constraints[$key] = \is_string($pattern[$key]) ? $pattern[$key] : null;
            }
        }
        $categories = $pattern['targetCategories'] ?? null;
        $categories = $categories === 'field' ? $field
            : (\is_array($categories) ? array_values(array_map('strval', $categories)) : null);

        return new self((string) $pattern['node'], $constraints, $categories);
    }

    /** @param array<string, mixed> $node an instruction, or a replaced event, of an artifact */
    public function matches(array $node, string $kind): bool
    {
        if ($kind !== $this->node) {
            return false;
        }
        foreach ($this->constraints as $key => $expected) {
            if (self::value($node, $key) !== $expected) {
                return false;
            }
        }

        return $this->categories === null || $this->inCategories($node['target'] ?? null);
    }

    /** @return array<string, string|null> what the pattern constrains, by field */
    public function constraints(): array
    {
        return $this->constraints;
    }

    private function inCategories(mixed $target): bool
    {
        $categories = \is_array($target) ? (array) ($target['categories'] ?? []) : [];

        return $categories !== [] && array_diff($categories, (array) $this->categories) === [];
    }

    /** @param array<string, mixed> $node */
    private static function value(array $node, string $key): ?string
    {
        $value = $node[$key] ?? null;
        if (\is_array($value)) {
            $value = $value[$key === 'modifier' ? 'modifier' : 'zone'] ?? null;
        }

        return \is_string($value) ? $value : null;
    }
}
