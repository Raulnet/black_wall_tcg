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
     * The clause with the window on its first instruction, when one was read.
     *
     * @param array<string, mixed>|null $window
     */
    public static function carried(ParsedClause $parsed, ?array $window): ParsedClause
    {
        if ($window === null || $parsed->instructions === []) {
            return $parsed;
        }
        $nodes = $parsed->instructions;
        $nodes[0] = InstructionNode::ordered([...$nodes[0], 'window' => $window]);

        return new ParsedClause($nodes, $parsed->next, $parsed->anaphora, $parsed->references, $parsed->replaces);
    }
}
