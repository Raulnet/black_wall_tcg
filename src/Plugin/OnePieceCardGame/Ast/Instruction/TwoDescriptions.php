<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;
use App\Plugin\OnePieceCardGame\Ast\Selector\FilterAlternative;

/**
 * **« Up to 1 of your {A} type Characters or up to 1 of your Characters with B » is ONE card with either
 * description** (one-piece E4/5.1.4; `document/ast/instruction.md#leader-ou-personnage`): the group of
 * `LeaderOrCharacter` printed twice over the SAME category, each time with its own filter — one card chosen among the
 * player's cards of that category that have at least one of the two characteristics, which is exactly the `FilterAny`
 * of `CardAst.schema.json` 1.2 (« {Land of Wano} type card or card with a type including … », read inside one group).
 *
 * Joined only when nothing is lost: the same category and owner, the same quantity printed twice, no zone, exactly ONE
 * plain filter on each side and two different ones (a branch of a `FilterAny` is a filter, never a conjunction), and
 * no comma right after the second group — « …, with 8000 power or more, gains … » prints a complement whose scope
 * (both descriptions or the second) the text does not settle, the limit `selector.md#filtres` names for one group.
 */
final class TwoDescriptions
{
    /**
     * Whether the two groups read are one card with either description.
     *
     * @param array<string, mixed> $first
     * @param array<string, mixed> $second
     */
    public static function apply(array $first, array $second, TokenSpan $stream, int $after): bool
    {
        if ($first['categories'] !== $second['categories'] || $first['owner'] !== $second['owner']
            || $first['quantity'] === null || $second['quantity'] === null
            || $first['resolved'] !== true || $second['resolved'] !== true
            || !self::plain($first['filters']) || !self::plain($second['filters'])
            || self::bare($first['filters']) === self::bare($second['filters'])
            || self::bare($first['quantity']) !== self::bare($second['quantity'])) {
            return false;
        }
        $next = $stream->skipSpace($after);

        return $next >= $stream->count() || $stream->tokens[$next]->kind !== TokenKind::Comma;
    }

    /**
     * The group of the first side, its single filter replaced by the alternative of both, spanning both groups.
     *
     * @param array<string, mixed> $first
     * @param array<string, mixed> $second
     *
     * @return array<string, mixed>
     */
    public static function joined(TokenSpan $stream, array $first, array $second): array
    {
        $kept = $first['filters'][0];
        $added = $second['filters'][0];
        $node = $first;
        $node['source'] = $stream->between((int) $first['source']['start'], (int) $second['source']['end']);
        $node['filters'] = [[
            'any' => [$kept, $added],
            'resolved' => $kept['resolved'] === true && $added['resolved'] === true,
            'source' => $stream->between((int) $kept['source']['start'], (int) $added['source']['end']),
        ]];

        return $node;
    }

    /** @param list<array<string, mixed>> $filters exactly one filter, not itself an alternative */
    private static function plain(array $filters): bool
    {
        return \count($filters) === 1 && !FilterAlternative::isAny($filters[0]);
    }

    /** A value with every `source` removed, so that two readings compare by what they read. */
    private static function bare(mixed $value): mixed
    {
        if (!\is_array($value)) {
            return $value;
        }
        $bare = [];
        foreach ($value as $key => $item) {
            if ($key !== 'source') {
                $bare[$key] = self::bare($item);
            }
        }

        return $bare;
    }
}
