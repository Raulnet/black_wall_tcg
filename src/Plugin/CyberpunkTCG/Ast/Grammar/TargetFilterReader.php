<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast\Grammar;

use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstVocabulary;

/**
 * **What follows `with` in a noun phrase → a `Filter` node** (cyberpunk E2/2.1): a property of the `filters`
 * vocabulary compared — by a form of the `comparisons` vocabulary — to a number, to another quantity, or a keyword
 * the target carries (« with {Blocker} »). The property and comparison words are the vocabularies' ; the patterns
 * here are the order those words come in.
 */
final class TargetFilterReader
{
    private readonly QuantityReader $quantities;

    public function __construct(
        private readonly CyberpunkAstVocabulary $vocabulary,
        private readonly NounPhraseReader $phrases,
    ) {
        $this->quantities = new QuantityReader($vocabulary, $phrases);
    }

    /** @return array<string, mixed>|null */
    public function read(string $filter): ?array
    {
        $text = trim($filter);
        $keyword = preg_match('/^\{[^{}]+\}$/', $text) === 1 ? $this->vocabulary->keyword($text) : null;
        if ($keyword !== null) {
            return ['keyword' => $keyword, 'text' => $text];
        }
        $read = $this->numeric($text) ?? $this->relative($text);

        return $read === null ? null : $read + ['text' => $text];
    }

    /**
     * « cost 2 or less », « 8+ value », « power 0 », « an even value », « different values ».
     *
     * @return array<string, mixed>|null
     */
    private function numeric(string $text): ?array
    {
        $property = $this->vocabulary->alternation('filters:property');
        $comparisons = fn (string ...$ids): string => implode('|', array_map(
            fn (string $id): string => $this->vocabulary->alternation('comparisons', $id),
            $ids,
        ));
        $bound = $comparisons('le', 'ge');
        $parity = $comparisons('even', 'odd');
        $different = $this->vocabulary->alternation('comparisons', 'different');
        $forms = [
            '/^(?<p>'.$property.') (?<n>\d+) (?<c>'.$bound.')$/i',
            '/^(?<n>\d+)\+ (?<p>'.$property.')$/i',
            '/^(?<p>'.$property.') (?<n>\d+)$/i',
            '/^an? (?<c>'.$parity.') (?<p>'.$property.')$/i',
            '/^(?<c>'.$different.') (?<p>'.$property.')$/i',
        ];
        foreach ($forms as $form) {
            if (preg_match($form, $text, $m) === 1) {
                return array_filter([
                    'property' => $this->vocabulary->idFor('filters:property', $m['p']),
                    'comparison' => isset($m['c']) ? $this->vocabulary->idFor('comparisons', $m['c']) : (
                        str_contains($m[0], '+') ? 'ge' : 'eq'
                    ),
                    'value' => isset($m['n']) && $m['n'] !== '' ? (int) $m['n'] : null,
                ], static fn (mixed $value): bool => $value !== null);
            }
        }

        return null;
    }

    /**
     * « cost equal to or less than the discarded card's cost », « less power than a friendly Unit », « a value not
     * shared by a friendly Gig ».
     *
     * @return array<string, mixed>|null
     */
    private function relative(string $text): ?array
    {
        $property = $this->vocabulary->alternation('filters:property');
        $comparison = $this->vocabulary->alternation('comparisons');
        if (preg_match('/^(?<p>'.$property.') (?<c>'.$comparison.') (?<q>.+)$/i', $text, $m) === 1) {
            return $this->against($m['p'], $m['c'], $this->quantities->read($m['q'], $m['p']));
        }
        if (preg_match('/^(?<c>'.$comparison.') (?<p>'.$property.') than (?<q>.+)$/i', $text, $m) === 1) {
            return $this->against($m['p'], $m['c'].' than', $this->quantities->read($m['q'], $m['p']));
        }
        if (preg_match('/^an? (?<p>'.$property.') (?<c>'.$comparison.') (?<q>.+)$/i', $text, $m) === 1) {
            return $this->against($m['p'], $m['c'], $this->quantities->read($m['q'], $m['p']));
        }

        return null;
    }

    /**
     * @param array<string, mixed>|null $reference
     *
     * @return array<string, mixed>|null
     */
    private function against(string $property, string $comparison, ?array $reference): ?array
    {
        $id = $this->vocabulary->idFor('comparisons', $comparison);
        if ($reference === null || $id === null) {
            return null;
        }

        return [
            'property' => $this->vocabulary->idFor('filters:property', $property),
            'comparison' => $id,
            'reference' => $reference,
        ];
    }
}
