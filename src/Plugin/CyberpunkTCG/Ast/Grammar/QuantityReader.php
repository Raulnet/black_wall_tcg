<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast\Grammar;

use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstVocabulary;

/**
 * **A quantity → a `Quantity` node** (cyberpunk E2/2.1): a property of the `filters` vocabulary and the target it is
 * read on — « the value of a friendly Gig », « the discarded card's cost », « its power », « your ☆ (Street Cred) »,
 * « any friendly Gig values ». A bare target is read with the property the comparison names (« less power than a
 * friendly Unit »), or as a Gig's value (« power equal to a friendly max Gig »).
 */
final class QuantityReader
{
    public function __construct(
        private readonly CyberpunkAstVocabulary $vocabulary,
        private readonly NounPhraseReader $phrases,
    ) {
    }

    /** @return array<string, mixed>|null */
    public function read(string $quantity, ?string $property = null): ?array
    {
        $text = trim($quantity);
        $properties = $this->vocabulary->alternation('filters:property');
        $forms = [
            '/^the (?<p>'.$properties.') of (?<t>.+)$/i',
            '/^(?<t>its|their|your) (?<p>'.$properties.')$/i',
            '/^(?<t>.+?)\'s? (?<p>'.$properties.')$/i',
            '/^(?<t>.+?) (?<p>'.$properties.')$/i',
        ];
        foreach ($forms as $form) {
            if (preg_match($form, $text, $m) === 1) {
                $of = $this->owner($m['t']);
                if ($of !== null) {
                    $id = $this->vocabulary->idFor('filters:property', $m['p']);
                    // « the total number of discarded cards » counts every such card, whoever's it is: the cards
                    // every player discarded on the effect before (ADR 0538).
                    if ($id === 'count' && !isset($of['quantifier']) && !isset($of['ref'])) {
                        $of = ['quantifier' => 'all'] + $of;
                    }

                    return ['property' => $id, 'of' => $of, 'text' => $text];
                }
            }
        }
        $of = $this->phrases->read($text);
        if ($of === null) {
            return null;
        }
        $implied = \in_array('gig', $of['types'] ?? [], true) ? 'value' : $property;
        $id = $implied === null ? null : ($this->vocabulary->idFor('filters:property', $implied) ?? $implied);

        return $id === null ? null : ['property' => $id, 'of' => $of, 'text' => $text];
    }

    /** @return array<string, mixed>|null the target a possessive names */
    private function owner(string $owner): ?array
    {
        $refs = ['its' => ['ref' => 'its'], 'their' => ['ref' => 'their'], 'your' => ['ref' => 'you']];
        $lower = mb_strtolower(trim($owner));
        if (isset($refs[$lower])) {
            return $refs[$lower] + ['text' => trim($owner)];
        }

        return $this->phrases->read($owner);
    }
}
