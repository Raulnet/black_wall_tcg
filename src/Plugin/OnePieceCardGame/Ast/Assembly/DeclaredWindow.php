<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

use App\Plugin\OnePieceCardGame\Ast\Instruction\InstructionContext;
use App\Plugin\OnePieceCardGame\Ast\Instruction\OnePieceInstructionParser;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\Clause;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\EffectSegment;

/**
 * **A window declared in a sentence of its own** (one-piece E4/5.1.2, `document/ast/assembler.md#fenetre-declaree`):
 * « [Once Per Turn] **This effect can be activated when** your opponent attacks. Up to 1 of your … gains [Blocker] »,
 * « **This effect can be activated at the start of your turn.** If you have … ». The first clause says nothing but
 * when the effect itself may be activated: it is the effect's window written without brackets (8.1.3.1.1 — « Les
 * autres descriptions d'effets telles que « quand... » … sont également considérées comme des effets automatiques »),
 * the event it names being read as a window's event, and the clauses after it are what the effect does.
 *
 * Read off what the instruction parser already gives, never off words: the first clause reads as ONE instruction —
 * the predicate `can`, the verb `activate`, its target the effect of this card (`owner: this`, category `effect`),
 * nothing else — whose only remainder opens on a window form of `windows.json` (or whose tail window the parser read
 * there, E4/5.1.6). The effect must have nothing else
 * that opens it (no bracketed window, no window written before its clauses, no header condition, no cost) and a
 * clause after the declaration. Anything else is left as it is: the clause stays an instruction, the effect without
 * a category ({@see EffectCategory}).
 *
 * The window carries the mark `declared: true` (schema 1.8, ADR 0227): its category stays `automatic` (8.1.3.1.1 says
 * so), what is printed otherwise is the window — and the engine reads the mark, never the words (ADR 0257).
 */
final class DeclaredWindow
{
    private const PREDICATE = 'can';
    private const VERB = 'activate';
    private const OWNER = 'this';
    private const CATEGORY = 'effect';

    /**
     * The window the first clause declares — its id and its `EffectWindow` node (`{prefix}.w0` for its event) — or
     * `null`.
     *
     * @return array{string, array<string, mixed>}|null
     */
    public static function read(
        EffectSegment $segment,
        AssemblyVocabulary $vocabulary,
        OnePieceInstructionParser $parser,
        InstructionContext $context,
    ): ?array {
        $clause = self::opening($segment);
        if ($clause === null) {
            return null;
        }
        $parsed = $parser->parse($clause, $context);
        $body = $clause->body();
        $at = $vocabulary->windowIn($body);
        $match = $at === null ? null : $vocabulary->window($body, $at);
        if (\count($parsed->instructions) !== 1 || $match === null
            || $vocabulary->windowParameter($match[1]) !== null
            || !self::declares($parsed->instructions[0], $body[$at]->start)) {
            return null;
        }
        $rest = \array_slice($body, $match[0]);
        $event = RepeatedWindow::event($rest, $match[1], $vocabulary, $parser, "{$context->prefix}.w0", $context);
        $source = ['text' => $clause->text(), 'start' => $clause->start(), 'end' => $clause->end()];

        return [$match[1], ['window' => $match[1], 'event' => $event, 'phase' => null, 'declared' => true,
            'source' => $source]];
    }

    /** The first clause, when nothing else opens the effect and a clause follows it. */
    private static function opening(EffectSegment $segment): ?Clause
    {
        $clause = $segment->clauses[0] ?? null;
        if ($clause === null || \count($segment->clauses) < 2 || $segment->windows !== []
            || $segment->textWindow !== null || $segment->condition !== null || $segment->cost !== null) {
            return null;
        }

        return $clause->condition === null && $clause->options === [] && !$clause->replacement
            && !$clause->optional ? $clause : null;
    }

    /**
     * Whether the instruction says « this effect can be activated » and leaves exactly what opens at `$window`.
     *
     * @param array<string, mixed> $instruction
     */
    private static function declares(array $instruction, int $window): bool
    {
        $target = $instruction['target'] ?? null;
        $left = $instruction['_unparsed'] ?? [];

        return ($instruction['predicate'] ?? null) === self::PREDICATE && ($instruction['verb'] ?? null) === self::VERB
            && \is_array($target) && ($target['owner'] ?? null) === self::OWNER
            && ($target['categories'] ?? null) === [self::CATEGORY] && ($target['resolved'] ?? false) === true
            && ($instruction['condition'] ?? null) === null && ($instruction['actor'] ?? null) === null
            && (self::leftAt($left, $window) || ($left === [] && ($instruction['window']['source']['start'] ?? null)
                === $window));
    }

    /**
     * Whether the only text left opens at the window; a window the parser read at the clause's tail (« … can be
     * activated at the start of your turn », `Instruction.window`, E4/5.1.6) is the same declaration.
     */
    private static function leftAt(mixed $left, int $window): bool
    {
        return \is_array($left) && \count($left) === 1 && ($left[0]['start'] ?? null) === $window;
    }
}
