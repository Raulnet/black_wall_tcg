<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

use App\Plugin\OnePieceCardGame\Ast\Segmentation\EffectSegment;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\PartKind;

/**
 * **The diagnostics of an assembled effect, derived from what it is** (one-piece E4/3.1,
 * `document/ast/assembler.md#diagnostics`) — never written by a stage, so that a node and its report cannot disagree.
 * The six codes of `CardAst.schema.json` (`$defs/DiagnosticCode`):
 *
 * - `unparsed` — one per `_unparsed` fragment, on the node that holds it;
 * - `unresolved` — one per node with `resolved: false` that neither keeps text of its own nor holds a node already
 *   reported: the CAUSE, not every ancestor it makes unresolved (an unresolved filter, which has no identifier, is
 *   reported on its selector); and the effect itself when its own reading failed (no category, a replacement with no
 *   replaced event);
 * - `dangling_reference` — one per `Reference` whose `target` is `null`, on the selector that holds it, with the
 *   filter's source;
 * - `parenthesis_dropped` — one per explanatory note set aside (2.8.4.1), with the keyword or the symbol it explains;
 * - `parenthesis_unexplained` — one per parenthesis kept as a gap to read (2.8.4.2);
 * - `consumed_unrepresented` — one per stretch of a clause body that no instruction's source and no `_unparsed`
 *   covers: text read and not represented anywhere.
 */
final class Diagnostics
{
    public const UNRESOLVED = 'unresolved';
    public const UNPARSED = 'unparsed';
    public const DANGLING = 'dangling_reference';
    public const DROPPED = 'parenthesis_dropped';
    public const UNEXPLAINED = 'parenthesis_unexplained';
    public const UNREPRESENTED = 'consumed_unrepresented';
    /** A card with no face in the reference language (schema 1.5): no node, no source. */
    public const NO_FACE = 'no_face';

    private const SKIPPED = ['source', '_unparsed'];

    /**
     * The diagnostics of an effect, ordered by where they start in the section.
     *
     * @param array<string, mixed> $effect
     *
     * @return list<array<string, mixed>>
     */
    public static function ofEffect(
        string $section,
        string $text,
        EffectSegment $segment,
        array $effect,
        bool $ownFailure,
    ): array {
        $found = [];
        self::walk($effect, $section, null, $found);
        if ($ownFailure && !self::reports($found, (string) $effect['id'], self::UNRESOLVED)) {
            $found[] = self::make(self::UNRESOLVED, $section, (string) $effect['id'], $effect['source']);
        }
        array_push(
            $found,
            ...self::notes($section, $segment),
            ...Coverage::unrepresented($section, $text, $segment, $effect),
        );
        usort($found, static fn (array $a, array $b): int => ($a['source']['start'] ?? \PHP_INT_MAX)
            <=> ($b['source']['start'] ?? \PHP_INT_MAX));

        return $found;
    }

    /**
     * @param array<string, mixed>|null $source
     *
     * @return array<string, mixed>
     */
    public static function make(
        string $code,
        string $section,
        ?string $node,
        ?array $source,
        ?string $keyword = null,
        ?string $symbol = null,
    ): array {
        return [
            'code' => $code, 'section' => $section, 'node' => $node, 'source' => $source, 'keyword' => $keyword,
            'symbol' => $symbol,
        ];
    }

    /**
     * Depth first: whether the subtree holds a reported node.
     *
     * @param list<array<string, mixed>> $found
     */
    private static function walk(mixed $node, string $section, ?string $holder, array &$found): bool
    {
        if (!\is_array($node)) {
            return false;
        }
        $id = \is_string($node['id'] ?? null) ? $node['id'] : null;
        $here = $id ?? $holder;
        if (\array_key_exists('filter', $node) && \array_key_exists('value', $node)) {
            foreach (ReferenceResolver::references($node['value']) as $reference) {
                if ($reference['target'] === null) {
                    $found[] = self::make(self::DANGLING, $section, $here, (array) $node['source']);
                }
            }
        }
        $name = \array_key_exists('verb', $node) && \is_array($node['name'] ?? null) ? $node['name'] : null;
        if ($name !== null && $name['target'] === null) {
            $found[] = self::make(self::DANGLING, $section, $here, (array) $node['source']);
        }
        $reported = false;
        foreach ((array) ($node['_unparsed'] ?? []) as $fragment) {
            $found[] = self::make(self::UNPARSED, $section, $here, (array) $fragment);
            $reported = true;
        }
        $below = false;
        foreach ($node as $key => $value) {
            if (!\in_array($key, self::SKIPPED, true) && \is_array($value)) {
                $below = self::walk($value, $section, $here, $found) || $below;
            }
        }
        if ($id !== null && ($node['resolved'] ?? true) === false && !$reported && !$below) {
            $found[] = self::make(self::UNRESOLVED, $section, $id, (array) $node['source']);
            $reported = true;
        }

        return $reported || $below;
    }

    /** @return list<array<string, mixed>> the notes of the segment, dropped (2.8.4.1) and kept (2.8.4.2) */
    private static function notes(string $section, EffectSegment $segment): array
    {
        $found = [];
        foreach ($segment->ofKind(PartKind::NoteDropped, PartKind::NoteKept) as $part) {
            $source = ['text' => $part->text(), 'start' => $part->start, 'end' => $part->end];
            $found[] = $part->kind === PartKind::NoteDropped
                ? self::make(self::DROPPED, $section, null, $source, $part->keyword, $part->symbol)
                : self::make(self::UNEXPLAINED, $section, null, $source);
        }

        return $found;
    }

    /** @param list<array<string, mixed>> $found */
    private static function reports(array $found, string $node, string $code): bool
    {
        foreach ($found as $diagnostic) {
            if ($diagnostic['node'] === $node && $diagnostic['code'] === $code) {
                return true;
            }
        }

        return false;
    }
}
