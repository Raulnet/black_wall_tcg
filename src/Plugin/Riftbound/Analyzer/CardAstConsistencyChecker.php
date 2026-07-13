<?php
declare(strict_types=1);

namespace App\Plugin\Riftbound\Analyzer;

final class CardAstConsistencyChecker
{
    /**
     * @param array<mixed> $ast
     * @param array<mixed> $normalizedCard
     * @return list<array{code:string,message:string,path?:string}>
     */
    public function check(array $ast, array $normalizedCard): array
    {
        $errors = [];

        // cardId must match
        if (($ast['cardId'] ?? null) !== ($normalizedCard['id'] ?? null)) {
            $errors[] = [
                'code' => 'CARD_ID_MISMATCH',
                'message' => 'Output cardId does not match normalized input ID',
                'path' => '/cardId',
            ];
        }

        // unique abilityId
        $abilityIds = [];
        foreach (($ast['abilities'] ?? []) as $ability) {
            if (!is_array($ability)) { continue; }
            $id = $ability['abilityId'] ?? null;
            if ($id === null) { continue; }
            if (isset($abilityIds[$id])) {
                $errors[] = [
                    'code' => 'DUPLICATE_ABILITY_ID',
                    'message' => 'Duplicate abilityId: ' . (string)$id,
                    'path' => '/abilities',
                ];
            }
            $abilityIds[$id] = true;
        }

        // unique nodeId and source spans
        $nodeIds = [];
        $rulesText = (string)($normalizedCard['rulesText'] ?? '');
        $walk = function ($node) use (&$walk, &$errors, &$nodeIds, $rulesText): void {
            if (!is_array($node)) { return; }
            if (isset($node['nodeId'])) {
                $nid = $node['nodeId'];
                if (isset($nodeIds[$nid])) {
                    $errors[] = [
                        'code' => 'DUPLICATE_NODE_ID',
                        'message' => 'Duplicate nodeId: ' . (string)$nid,
                        'path' => '/nodes',
                    ];
                }
                $nodeIds[$nid] = true;
            }
            if (isset($node['sourceSpan']) && is_array($node['sourceSpan'])) {
                $span = $node['sourceSpan'];
                $start = (int)($span['startOffset'] ?? -1);
                $end = (int)($span['endOffset'] ?? -1);
                if ($start > $end) {
                    $errors[] = [
                        'code' => 'INVALID_SPAN',
                        'message' => 'sourceSpan.startOffset must be <= endOffset',
                        'path' => '/sourceSpan',
                    ];
                }
                if ($start < 0 || $end > strlen($rulesText)) {
                    $errors[] = [
                        'code' => 'SPAN_OUT_OF_BOUNDS',
                        'message' => 'sourceSpan outside source rules text bounds',
                        'path' => '/sourceSpan',
                    ];
                } else {
                    $substr = substr($rulesText, $start, $end - $start);
                    if (isset($span['rawText']) && is_string($span['rawText']) && $substr !== $span['rawText']) {
                        $errors[] = [
                            'code' => 'SPAN_RAW_TEXT_MISMATCH',
                            'message' => 'sourceSpan.rawText does not match referenced substring',
                            'path' => '/sourceSpan/rawText',
                        ];
                    }
                }
            }
            foreach ($node as $k => $v) {
                if (is_array($v)) { $walk($v); }
            }
        };

        if (isset($ast['root'])) {
            $walk($ast['root']);
        }

        return $errors;
    }
}
