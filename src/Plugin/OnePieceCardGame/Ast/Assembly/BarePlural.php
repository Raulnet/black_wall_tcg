<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;

/**
 * **The bare plural, read `all` where the clause makes it every card** (one-piece E4/2.3.2, ⚖️ E4-17,
 * `document/ast/assembler.md#pluriel-nu`). The selector parser marks a category printed in the plural with no
 * quantity and no article ({@see ParsedSelector::BARE_PLURAL}); whether it designates every card it describes is the
 * clause's to say, and the clause is read by then:
 *
 * - **the subject of a statement** — the instruction's target or actor printed first in its clause, nothing but
 *   punctuation before it (`{Kurozumi Clan} type Characters … cannot be K.O.'d`, `Your Character cards are played
 *   rested`): a general statement about every such card;
 * - **the target of a modifier** (`Give blue Events in your hand −1 cost`): the modifier applies to each.
 *
 * Anywhere else the quantity stays `null`, as printed — `draw cards`, `play Character cards`, `battles ＜Strike＞
 * attribute Characters`, a condition's object: an indefinite plural, which `all` would make a reading resolved and
 * false. The quantity written is `all`, `implicit: true`, with no source: no word prints it.
 */
final class BarePlural
{
    private const ALL = ['quantity' => 'all', 'value' => null, 'comparator' => null, 'implicit' => true,
        'source' => null];

    /**
     * @param array<mixed> $node
     *
     * @return array<mixed>
     */
    public static function resolve(array $node): array
    {
        if (\array_key_exists('verb', $node) && \array_key_exists('target', $node)) {
            foreach (['actor', 'target'] as $field) {
                if (self::marked($node[$field] ?? null) && self::every($node, $field)) {
                    $node[$field]['quantity'] = self::ALL;
                }
            }
        }
        unset($node[ParsedSelector::BARE_PLURAL]);
        foreach ($node as $key => $value) {
            if (\is_array($value) && $key !== 'source' && $key !== '_unparsed') {
                $node[$key] = self::resolve($value);
            }
        }

        return $node;
    }

    private static function marked(mixed $selector): bool
    {
        return \is_array($selector) && ($selector[ParsedSelector::BARE_PLURAL] ?? false) === true;
    }

    /** @param array<mixed> $instruction */
    private static function every(array $instruction, string $field): bool
    {
        if ($field === 'target' && $instruction['modifier'] !== null) {
            return true;
        }
        $source = $instruction['source'];
        $condition = $instruction['condition'] ?? null;
        $from = \is_array($condition) ? $condition['source']['end'] : $source['start'];
        $length = (int) $instruction[$field]['source']['start'] - (int) $from;
        $before = mb_substr((string) $source['text'], (int) $from - (int) $source['start'], max(0, $length));

        return preg_match('/^[\s\p{P}]*$/u', $before) === 1;
    }
}
