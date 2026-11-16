<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

/**
 * **An anaphora no earlier selector takes up, in a form the schema accepts** (one-piece E4/3.1,
 * `document/ast/assembler.md#anaphores`).
 *
 * `CardAst.schema.json` 1.1 requires `refersTo` on every selector of category `pronoun` or `rest_of_cards` and of
 * owner `demonstrative`, whatever its `resolved` — so a selector read as `it` whose referent was not read
 * (`OP09-080`), is the replaced event the schema writes AFTER the instructions (`OP11-101`), names nothing
 * (`OP15-058`) or is a deck and not a selector (`OP05-080`, « shuffle it ») has no valid form AS AN ANAPHORA. It is rendered as what it is for the artifact: a selector that was not read — the
 * anaphoric category and owner withdrawn, `resolved: false`, and its whole printed text in `_unparsed`, which
 * {@see Diagnostics} reports. Nothing is dropped: the words stay, the claim that they are an anaphora does not.
 */
final class OpenAnaphora
{
    private const CATEGORIES = ['pronoun', 'rest_of_cards'];
    private const DEMONSTRATIVE = 'demonstrative';

    /**
     * @param array<mixed> $node
     *
     * @return array<mixed>
     */
    public static function close(array $node): array
    {
        if (self::open($node)) {
            $node['resolved'] = false;
            $node['owner'] = $node['owner'] === self::DEMONSTRATIVE ? null : $node['owner'];
            $node['categories'] = array_values(array_diff((array) $node['categories'], self::CATEGORIES));
            $node = self::withRemainder($node);
        }
        foreach ($node as $key => $value) {
            if (\is_array($value) && $key !== 'source' && $key !== '_unparsed') {
                $node[$key] = self::close($value);
            }
        }

        return $node;
    }

    /** @param array<mixed> $node */
    public static function open(array $node): bool
    {
        if (!\array_key_exists('refersTo', $node) || $node['refersTo'] !== null) {
            return false;
        }

        return array_intersect((array) ($node['categories'] ?? []), self::CATEGORIES) !== []
            || ($node['owner'] ?? null) === self::DEMONSTRATIVE;
    }

    /**
     * The node with its source as its only `_unparsed` fragment, in the key order of a selector.
     *
     * @param array<mixed> $node
     *
     * @return array<mixed>
     */
    private static function withRemainder(array $node): array
    {
        $ordered = [];
        foreach ($node as $key => $value) {
            if ($key === '_unparsed') {
                continue;
            }
            $ordered[$key] = $value;
            if ($key === 'resolved') {
                $ordered['_unparsed'] = [$node['source']];
            }
        }

        return $ordered;
    }
}
