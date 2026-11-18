<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;
use App\Plugin\OnePieceCardGame\Ast\Selector\FilterAlternative;
use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;
use App\Plugin\OnePieceCardGame\Ast\Selector\SelectorReading;

/**
 * **« Up to 1 of your {A} type Characters or up to 1 of your Characters with B » is ONE card with either
 * description** (one-piece E4/5.1.4; `document/ast/instruction.md#leader-ou-personnage`): the group of
 * `LeaderOrCharacter` printed twice over the SAME category, each time with its own filter — one card chosen among the
 * player's cards of that category that have at least one of the two characteristics, which is exactly the `FilterAny`
 * of `CardAst.schema.json` 1.2 (« {Land of Wano} type card or card with a type including … », read inside one group).
 *
 * Joined only when nothing is lost: the same category and owner, the same quantity printed twice, no zone, exactly ONE
 * plain filter on each side and two different ones (a branch of a `FilterAny` is a filter, never a conjunction).
 *
 * **A complement BETWEEN COMMAS after the two descriptions holds for both** (ADR 0228, one-piece E4/5.1.5): « Up to 1
 * of your [Monkey.D.Luffy] Characters or up to 1 of your Characters with a type including "Whitebeard Pirates", **with
 * 8000 power or more,** gains [Rush] … » — the card has either description AND 8000 power or more: the filter is
 * written beside the `FilterAny`, on the group, so that it holds for each branch. A complement printed against one
 * description without a comma (« with a type including … ») holds for that one alone: it is that branch's filter. A
 * comma after the second group that opens no complement read whole up to a closing comma leaves the two unjoined.
 */
final class TwoDescriptions
{
    /**
     * Whether the two groups read are one card with either description.
     *
     * @param array<string, mixed> $first
     * @param array<string, mixed> $second
     */
    public static function apply(array $first, array $second): bool
    {
        return $first['categories'] === $second['categories'] && $first['owner'] === $second['owner']
            && $first['quantity'] !== null && $second['quantity'] !== null
            && $first['resolved'] === true && $second['resolved'] === true
            && self::plain($first['filters']) && self::plain($second['filters'])
            && self::bare($first['filters']) !== self::bare($second['filters'])
            && self::bare($first['quantity']) === self::bare($second['quantity']);
    }

    /**
     * The complement printed between commas right after the second group (ADR 0228), and the index after its closing
     * comma; no filter and `$after` itself when no comma follows; `null` when a comma follows that opens no complement
     * read whole, plain filters all resolved, up to a closing comma.
     *
     * @param \Closure(int): ParsedSelector $parse the selector parser at an index of `$stream`
     *
     * @return array{list<array<string, mixed>>, int}|null
     */
    public static function complement(TokenSpan $stream, int $after, \Closure $parse): ?array
    {
        $comma = $stream->skipSpace($after);
        if ($comma >= $stream->count() || $stream->tokens[$comma]->kind !== TokenKind::Comma) {
            return [[], $after];
        }
        $from = $stream->skipSpace($comma + 1);
        $parsed = $parse($from);
        $close = $stream->skipSpace($from + $parsed->consumed);
        $filters = $parsed->filters;
        $plain = $filters !== [] && array_filter($filters, static fn (array $filter): bool
            => $filter['resolved'] !== true || FilterAlternative::isAny($filter)) === [];
        if ($parsed->reading !== SelectorReading::Filter || !$plain || $close >= $stream->count()
            || $stream->tokens[$close]->kind !== TokenKind::Comma) {
            return null;
        }

        return [$filters, $close + 1];
    }

    /**
     * The group of the first side, its single filter replaced by the alternative of both, spanning both groups.
     *
     * @param array<string, mixed> $first
     * @param array<string, mixed> $second
     * @param list<array<string, mixed>> $complement the filters printed between commas after both (ADR 0228)
     *
     * @return array<string, mixed>
     */
    public static function joined(TokenSpan $stream, array $first, array $second, array $complement = []): array
    {
        $kept = $first['filters'][0];
        $added = $second['filters'][0];
        $node = $first;
        $node['source'] = $stream->between((int) $first['source']['start'], (int) $second['source']['end']);
        $node['filters'] = [[
            'any' => [$kept, $added],
            'resolved' => $kept['resolved'] === true && $added['resolved'] === true,
            'source' => $stream->between((int) $kept['source']['start'], (int) $added['source']['end']),
        ], ...$complement];
        if ($complement !== []) {
            $last = $complement[\count($complement) - 1];
            $node['source'] = $stream->between((int) $first['source']['start'], (int) $last['source']['end']);
        }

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
