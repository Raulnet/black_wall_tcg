<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Effect;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Cost\Restrictions;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;

/**
 * 8.1.3.3 — which PERMANENT effects of a card's text this engine reads in full, and what each gives: the one place
 * where « read » and « not read » are decided, so that a permanent is either applied whole or left off.
 *
 * <a id="lu"></a>
 * **Read** — a permanent effect of the text, resolved at every node, whose instructions are all the predicate `gains`
 * with nothing but a target, a modifier and keywords granted:
 * - the target `this` (the card itself, in its Leader, Character or Stage area — 8.1.3.3: a permanent is valid on the
 *   field) or `your` `leader` with no quantity;
 * - the modifier `power_*` / `cost_*` by a fixed signed value, or by a `Count` that `FieldCounts` counts;
 * - keywords granted among those the engine reads (`EffectKeyword`);
 * - its restrictions among those `Cost/Restrictions` reads; its condition (`Effect.condition`) read by `Conditions`.
 *
 * <a id="non-lu"></a>
 * **Not read**, so OFF — named in fiche 3.6: a permanent with any other form (a `cannot`, a `negate`, a target on
 * another card or in the hand, a `Count` of another form); a condition `Conditions` does not read; and a COST
 * modification under a condition that reads a cost (an existence, « if there is a Character with a cost of… »): the
 * reader of the costs never asks a cost, so that no permanent takes part in its own condition (8.1.3.3.5 then has no
 * loop to order — none of the decks prints one).
 */
#[Draft]
final class PermanentReading
{
    public const string THIS = 'this';
    public const string YOUR_LEADER = 'your_leader';

    private const array EFFECT = ['id', 'resolved', 'source', 'category', 'condition', 'restrictions', 'instructions'];
    private const array INSTRUCTION = ['id', 'resolved', 'source', 'predicate', 'target', 'modifier', 'grants'];

    /**
     * What `$effect` gives, read — one entry per modification: its target (`THIS` or `YOUR_LEADER`), what it modifies,
     * its source instruction, and a signed amount, a Count's node id or a keyword — or null when it is not read.
     *
     * @return list<array{target: string, modifies: ModifiedValue, source: string, amount: ?int, count: ?string,
     *     keyword: ?string}>|null
     */
    public static function of(CompiledEffect $effect): ?array
    {
        $node = $effect->node;
        if (CompiledEffect::TEXT !== $effect->section || 'permanent' !== $node->string('category')
            || null !== $node->firstUnread() || [] !== array_diff($node->filled(), self::EFFECT)
            || [] === $effect->instructions() || !self::restrictionsRead($node)) {
            return null;
        }
        $reads = [];
        foreach ($effect->instructions() as $instruction) {
            $read = self::instruction($instruction, self::readsCost($node->node('condition')));
            if (null === $read) {
                return null;
            }
            array_push($reads, ...$read);
        }

        return $reads;
    }

    private static function restrictionsRead(Node $node): bool
    {
        foreach ($node->nodes('restrictions') as $restriction) {
            if (!in_array($restriction->string('keyword'), Restrictions::KEYWORDS, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return list<array{target: string, modifies: ModifiedValue, source: string, amount: ?int, count: ?string,
     *     keyword: ?string}>|null
     */
    private static function instruction(Node $instruction, bool $readsCost): ?array
    {
        $target = self::target($instruction->node('target'));
        if ('gains' !== $instruction->string('predicate') || null === $target
            || [] !== array_diff($instruction->filled(), self::INSTRUCTION)) {
            return null;
        }
        $source = (string) $instruction->id();
        $reads = [];
        $modifier = $instruction->node('modifier');
        if (null !== $modifier) {
            $read = self::modifier($modifier, $target, $source);
            if (null === $read || ($readsCost && ModifiedValue::Cost === $read['modifies'])) {
                return null;
            }
            $reads[] = $read;
        }
        foreach ($instruction->nodes('grants') as $grant) {
            $keyword = EffectKeyword::tryFrom((string) $grant->string('keyword'));
            if (null === $keyword || [] !== array_diff($grant->filled(), ['id', 'resolved', 'source', 'keyword'])) {
                return null;
            }
            $reads[] = ['target' => $target, 'modifies' => ModifiedValue::Keyword, 'source' => $source,
                'amount' => null, 'count' => null, 'keyword' => $keyword->value];
        }

        return [] === $reads ? null : $reads;
    }

    private static function target(?Node $target): ?string
    {
        $extra = array_diff($target?->filled() ?? [], ['id', 'resolved', 'source', 'owner', 'categories']);
        if (null === $target || [] !== $extra) {
            return null;
        }
        $categories = $target->strings('categories');
        if ('this' === $target->string('owner') && 1 === count($categories)
            && in_array($categories[0], ['character', 'leader', 'stage'], true)) {
            return self::THIS;
        }

        return 'your' === $target->string('owner') && ['leader'] === $categories ? self::YOUR_LEADER : null;
    }

    /**
     * @return array{target: string, modifies: ModifiedValue, source: string, amount: ?int, count: ?string,
     *     keyword: null}|null
     */
    private static function modifier(Node $modifier, string $target, string $source): ?array
    {
        $kind = (string) $modifier->string('modifier');
        if (!in_array($kind, ['power_increase', 'power_decrease', 'cost_increase', 'cost_decrease'], true)
            || [] !== array_diff($modifier->filled(), ['id', 'resolved', 'source', 'modifier', 'value'])) {
            return null;
        }
        $modifies = str_starts_with($kind, 'power') ? ModifiedValue::Power : ModifiedValue::Cost;
        $amount = $modifier->int('value');
        $count = null === $amount ? FieldCounts::countId($modifier->node('value')) : null;
        if (null === $amount && null === $count) {
            return null;
        }

        return ['target' => $target, 'modifies' => $modifies, 'source' => $source, 'amount' => $amount,
            'count' => $count, 'keyword' => null];
    }

    /**
     * Whether a condition reads a cost: one of its leaves is an existence (`is` with no object) or a count whose
     * selector has filters (`Conditions`, « if you have 2 or more Characters with a cost of 8 or more »).
     */
    private static function readsCost(?Node $condition): bool
    {
        if (null === $condition) {
            return false;
        }
        foreach ($condition->nodes('operands') as $operand) {
            if (self::readsCost($operand)) {
                return true;
            }
        }

        $predicate = $condition->string('predicate');

        return ('is' === $predicate && null === $condition->node('object'))
            || ('has' === $predicate && [] !== ($condition->node('object')?->nodes('filters') ?? []));
    }
}
