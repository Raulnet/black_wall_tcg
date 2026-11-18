<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Lexing\Token;
use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;

/**
 * **An instruction DEFERRED to a window** (one-piece E4/5.1.5, schema 1.8, ADR 0227;
 * `document/ast/instruction.md#instruction-differee`): « Then, **at the end of this turn,** return DON!! cards … » —
 * a window of `windows.json` that reads no phase (`at_end_of_turn`, 6.6.1.1, 10.2.7.1), printed at the head of a
 * clause and closed by a comma: the instruction the clause gives is set aside when the effect resolves and applies at
 * that window, `Instruction.window`. Not the effect's window: the effect has opened already (its own window,
 * `[Activate: Main]`, is in `Effect.windows`), and the instructions before « Then, » apply when it resolves.
 *
 * Read on a clause that prints no condition, onto its FIRST instruction; anything else is left as it is. No word of a
 * language is written here: the window forms are the lexicon's, the comma a token kind.
 *
 * **The same window printed at the TAIL of a clause** (one-piece E4/5.1.6): « Then, trash this Character **at the end
 * of this turn**. » — the window closes the body, after a space. It is the same field, carried by the clause's ONLY
 * instruction: {@see self::tail()} cuts it, and the parser keeps the cut only when the rest reads as one instruction
 * with nothing trailing — « add up to 1 DON!! card … and set it as active at the end of this turn » (two instructions)
 * is read whole, the window left where it is printed, because which of the two waits is not printed.
 */
final class DeferredWindow
{
    /**
     * The body after the window and the window node, or the body untouched and `null`.
     *
     * @return array{list<Token>, array<string, mixed>|null}
     */
    public static function read(TokenSpan $span, InstructionVocabulary $vocabulary): array
    {
        $at = $span->skipSpace(0);
        $match = $vocabulary->match('window', $span, $at);
        $comma = $match === null ? null : $span->tokens[$match[0]] ?? null;
        if ($match === null || $comma?->kind !== TokenKind::Comma) {
            return [$span->tokens, null];
        }
        $node = ['window' => $match[1], 'event' => null, 'phase' => null, 'source' => $span->source($at, $match[0])];

        return [\array_slice($span->tokens, $match[0] + 1), $node];
    }

    /**
     * The body before a window that closes it and the window node, or `null` when no window closes the body: the
     * earliest word, after a space, from which a window form runs to the last token that is not white space.
     *
     * @return array{list<Token>, array<string, mixed>}|null
     */
    public static function tail(TokenSpan $span, InstructionVocabulary $vocabulary): ?array
    {
        $end = $span->trimEnd(0, $span->count());
        for ($at = 1; $at < $end; ++$at) {
            if ($span->tokens[$at - 1]->kind !== TokenKind::Space) {
                continue;
            }
            $match = $vocabulary->match('window', $span, $at);
            if ($match !== null && $match[0] === $end) {
                $node = ['window' => $match[1], 'event' => null, 'phase' => null, 'source' => $span->source($at, $end)];

                return [$span->slice(0, $span->trimEnd(0, $at)), $node];
            }
        }

        return null;
    }

    /**
     * The clause with the window on its first instruction, when one was read; a window printed after the instruction
     * (the tail) extends its source to the window's end, as a window printed before it starts it.
     *
     * @param array<string, mixed>|null $window
     */
    public static function carried(ParsedClause $parsed, ?array $window, ?TokenSpan $section = null): ParsedClause
    {
        if ($window === null || $parsed->instructions === []) {
            return $parsed;
        }
        $nodes = $parsed->instructions;
        $end = (int) $window['source']['end'];
        if ($section !== null && $end > (int) $nodes[0]['source']['end']) {
            $nodes[0]['source'] = $section->between((int) $nodes[0]['source']['start'], $end);
        }
        $nodes[0] = InstructionNode::ordered([...$nodes[0], 'window' => $window]);

        return new ParsedClause($nodes, $parsed->next, $parsed->anaphora, $parsed->references, $parsed->replaces);
    }
}
