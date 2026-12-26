<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Values;

/**
 * A noun group of a CardAst instruction, its pronoun undone (cyberpunk E16/2.2): whose card it is, what it is, how many.
 *
 * « it » says nothing alone; its `antecedent` names the group it stands for, and the path of that group in the ability.
 * What the pronoun prints itself always wins over what it stands for.
 */
final readonly class NounGroup
{
    private const array SIDES = ['friendly' => 'you', 'rival' => 'rival', 'you' => 'you'];

    /** The quantifiers that name exactly one card. */
    private const array ONE = ['a', 'another', 'the', 'one_of', 'next', 'first'];

    /** The quantifiers whose number is a floor, or none at all. */
    private const array NO_NUMBER = ['at_least', 'any_number', 'all', 'each'];

    /**
     * @param array<string, mixed> $printed     the group as the CardAst writes it
     * @param array<string, mixed> $standsFor   what its pronoun stands for, `[]` when it is no pronoun
     * @param array<string, mixed> $instruction the instruction that names that antecedent, `[]` when none does
     */
    private function __construct(private array $printed, private array $standsFor, public array $instruction)
    {
    }

    /**
     * @param array<string, mixed>|null $group
     * @param array<string, mixed>      $ability the ability the paths of the antecedents start from
     */
    public static function of(?array $group, array $ability): self
    {
        $antecedent = $group['antecedent'] ?? null;
        if (null === $group || null === $antecedent) {
            return new self($group ?? [], [], []);
        }
        $node = $ability;
        $instruction = [];
        foreach (explode('.', (string) $antecedent['at']) as $key) {
            $node = \is_array($node) ? $node[$key] ?? null : null;
            if ('instruction' === ($node['kind'] ?? null)) {
                $instruction = $node;
            }
        }
        $named = \is_array($node) && !isset($node['kind']) ? $node : [];

        return new self($group, $antecedent + $named, $instruction);
    }

    public function exists(): bool
    {
        return [] !== $this->printed;
    }

    public function text(): string
    {
        $text = (string) ($this->printed['text'] ?? '');

        return isset($this->standsFor['text']) ? \sprintf('%s (%s)', $text, $this->standsFor['text']) : $text;
    }

    /** `this` for the card that prints the text, `other` for any other pronoun, `none` when there is none. */
    public function ref(): string
    {
        $ref = $this->printed['ref'] ?? null;

        return match (true) {
            null === $ref => 'none',
            \in_array($ref, ['this', 'opposing', 'the_rest'], true) => $ref,
            'this' === ($this->standsFor['ref'] ?? null) => 'this',
            default => 'other',
        };
    }

    /** @return list<string> */
    public function listed(string $key): array
    {
        return array_values((array) ($this->printed[$key] ?? $this->standsFor[$key] ?? []));
    }

    public function zone(): ?string
    {
        return $this->printed['zone'] ?? $this->standsFor['zone'] ?? null;
    }

    /**
     * Whose card it is: `you`, `rival`, `each` (both players at once) or `any` (one, that the text does not say).
     *
     * @param string $otherwise the side « their » falls back on: the player the instruction speaks of
     */
    public function side(string $otherwise = 'any'): string
    {
        if ('this' === $this->ref() || \in_array($this->printed['ref'] ?? null, ['you', 'your'], true)) {
            return 'you';
        }
        foreach ([$this->printed, $this->standsFor] as $group) {
            $side = $group['allegiance'] ?? $group['allegianceByRule']['allegiance'] ?? $group['owner'] ?? null;
            if (isset(self::SIDES[$side])) {
                return self::SIDES[$side];
            }
            if (isset($group['players'])) {
                return ['rival'] === $group['players'] ? 'rival' : 'each';
            }
        }
        if ('their' === ($this->printed['owner'] ?? $this->printed['ref'] ?? null)) {
            return $otherwise;
        }

        return 'all' === ($this->printed['quantifier'] ?? null) ? 'each' : 'any';
    }

    /** How many cards it names; `null` when the text does not say a number (« all », « any number », « them »). */
    public function count(): ?int
    {
        foreach ([$this->printed, $this->standsFor] as $group) {
            if (\in_array($group['quantifier'] ?? null, self::NO_NUMBER, true)) {
                return null;
            }
            if (isset($group['count'])) {
                return $group['count'];
            }
            if (isset($group['quantifier'])) {
                return \in_array($group['quantifier'], self::ONE, true) ? 1 : null;
            }
        }

        return \in_array($this->printed['ref'] ?? null, ['this', 'it', 'that', 'opposing'], true) ? 1 : null;
    }

    public function upTo(): bool
    {
        return 'up_to' === ($this->printed['quantifier'] ?? $this->standsFor['quantifier'] ?? null);
    }
}
