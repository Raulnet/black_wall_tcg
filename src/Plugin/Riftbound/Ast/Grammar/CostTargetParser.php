<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

/**
 * Minimal target-phrase parser for cost targets ("this", "a unit", "a friendly
 * unit or gear", "my buff"). Deliberately narrower than TriggerSubjectParser's
 * object matcher (no "excludes"/"buffed"-adjective handling - not seen in any
 * cost-target phrase during corpus validation) and NOT yet unified with it,
 * even though the two overlap conceptually. Revisit as a single shared
 * TargetPhraseParser once a third consumer (effect targets) exists and the
 * common shape is clearer - duplicating a small amount of logic now was judged
 * cheaper than guessing at the right shared abstraction with only two data points.
 */
final class CostTargetParser
{
    private const OBJECT_TYPE_WORDS = ['unit', 'gear', 'spell', 'rune', 'battlefield', 'legend', 'card', 'permanent'];
    private const CONTROLLER_WORDS = ['you' => 'friendly', 'opponent' => 'enemy'];

    /**
     * @param list<string> $canonicalWords words AFTER the leading cost verb
     *     (e.g. "kill"/"recycle"/"banish") has already been consumed by the caller
     * @return array{target: array, consumed: int}|null
     */
    public function parse(array $canonicalWords): ?array
    {
        if ($canonicalWords === []) {
            return null;
        }

        if ($canonicalWords[0] === 'this') {
            return [
                'target' => ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => [], 'zone' => null],
                'consumed' => 1,
            ];
        }

        // "my buff" - SpendBuffCostNode's target is always the source itself.
        if ($canonicalWords[0] === 'my' && ($canonicalWords[1] ?? null) === 'buff') {
            return [
                'target' => ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => [], 'zone' => null],
                'consumed' => 2,
            ];
        }

        if (!in_array($canonicalWords[0], ['a', 'one'], true)) {
            return null;
        }
        $pos = 1;
        $count = count($canonicalWords);

        $controller = null;
        if ($pos < $count && isset(self::CONTROLLER_WORDS[$canonicalWords[$pos]])) {
            $controller = self::CONTROLLER_WORDS[$canonicalWords[$pos]];
            $pos++;
        }

        $cardTypeIds = [];
        while ($pos < $count) {
            $word = rtrim($canonicalWords[$pos], 's');
            if (!in_array($word, self::OBJECT_TYPE_WORDS, true)) {
                break;
            }
            $cardTypeIds[] = $word;
            $pos++;
            // "a friendly unit or gear" - additional types joined by "or".
            if ($pos + 1 < $count && $canonicalWords[$pos] === 'or'
                && in_array(rtrim($canonicalWords[$pos + 1], 's'), self::OBJECT_TYPE_WORDS, true)
            ) {
                $pos++; // consume "or", loop continues to consume the next type word
            } else {
                break;
            }
        }

        if ($cardTypeIds === []) {
            return null;
        }

        return [
            'target' => [
                'bindingId' => null,
                'determiner' => 'a',
                'quantity' => null,
                'filter' => ['cardTypeIds' => $cardTypeIds, 'controller' => $controller],
                'zone' => null,
            ],
            'consumed' => $pos,
        ];
    }
}
