<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

use App\Plugin\OnePieceCardGame\Ast\Instruction\ConditionReader;

/**
 * **A value chosen earlier in the effect, taken up** (one-piece E4/5.1.24, schema 1.9, 1.3.5;
 * `document/ast/assembler.md#valeur-choisie`): « Choose a cost and reveal 1 card … If the revealed card has **the
 * chosen cost**, … » — the instruction parser writes the filter's value `{chosen: null}` and marks it (`MARK`, the
 * characteristic it names); only the effect knows its instructions, so the referent is found here: the LATEST
 * instruction printed before it that chooses a value of that characteristic (`Instruction.chosen`). None: the filter
 * is NOT resolved, and every node holding it unresolved too — a value read « a cost » would be resolved and false.
 */
final class ChosenValues
{
    /** The transient key of a filter whose value is chosen earlier: the characteristic it names. */
    private const MARK = ConditionReader::CHOSEN_MARK;

    /** @var array<string, string> the characteristic => the id of the latest instruction that chose a value of it */
    private array $chosen = [];

    /**
     * @param array<string, mixed> $effect
     *
     * @return array<string, mixed>
     */
    public static function resolve(array $effect): array
    {
        [$effect] = (new self())->walk($effect);

        return $effect;
    }

    /**
     * @param array<mixed> $node
     *
     * @return array{array<mixed>, bool}
     */
    private function walk(array $node): array
    {
        $failed = false;
        if (isset($node[self::MARK])) {
            $referent = $this->chosen[(string) $node[self::MARK]] ?? null;
            unset($node[self::MARK]);
            $node['value'] = $referent === null ? null : ['chosen' => $referent];
            $failed = $referent === null;
            $node['resolved'] = $node['resolved'] === true && !$failed;
        }
        foreach ($node as $key => $value) {
            if (\is_array($value) && $key !== 'source' && $key !== '_unparsed') {
                [$node[$key], $below] = $this->walk($value);
                $failed = $failed || $below;
            }
        }
        if ($failed && \array_key_exists('resolved', $node)) {
            $node['resolved'] = false;
        }
        if (\is_string($node['chosen'] ?? null) && \array_key_exists('verb', $node)) {
            $this->chosen[$node['chosen']] = (string) $node['id'];
        }

        return [$node, $failed];
    }
}
