<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

use App\Plugin\OnePieceCardGame\Ast\Instruction\InstructionContext;
use App\Plugin\OnePieceCardGame\Ast\Instruction\OnePieceInstructionParser;
use App\Plugin\OnePieceCardGame\Ast\Lexing\Token;
use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;

/**
 * **A window written twice, joined by `or`** (one-piece E4/5.1.3, `document/ast/assembler.md#fenetre-repetee`):
 * « … can be activated **when** your opponent plays a Character with a base cost of 8 or more, **or when** your
 * opponent plays a Character using a Character's effect ». The window form printed again after `or` opens a second
 * event of the SAME window: the window's event is the compound condition `or` of the two (8.1.3.1.1 — the effect is
 * activated when either happens), its operands `{event}.c0` and `{event}.c1`, each read as a window's event is.
 *
 * Read off the window forms and the connector `or` of the segmenter's vocabulary, never off words; another window id
 * after `or`, or no window form, leaves the event as it is read alone.
 */
final class RepeatedWindow
{
    /**
     * The event of the window `$window` whose words are `$rest`: the compound of the two events when the window is
     * printed again after `or`, else the one event; `null` when `$rest` prints nothing.
     *
     * @param list<Token> $rest
     *
     * @return array<string, mixed>|null
     */
    public static function event(
        array $rest,
        string $window,
        AssemblyVocabulary $vocabulary,
        OnePieceInstructionParser $parser,
        string $id,
        InstructionContext $context,
    ): ?array {
        if (array_filter($rest, static fn (Token $token): bool => trim($token->text) !== '') === []) {
            return null;
        }
        $split = $vocabulary->repeatedWindow($rest, $window);
        if ($split === null) {
            return $parser->condition($rest, $id, $context)[0];
        }
        [$cut, $after] = $split;
        $operands = [
            $parser->condition(\array_slice($rest, 0, $cut), "{$id}.c0", $context)[0],
            $parser->condition(\array_slice($rest, $after), "{$id}.c1", $context)[0],
        ];
        $words = self::printed($rest);
        $first = $words[0];
        $last = $words[\count($words) - 1];
        $text = implode('', array_map(
            static fn (Token $token): string => $token->text,
            \array_slice($rest, (int) array_search($first, $rest, true), (int) array_search($last, $rest, true)
                - (int) array_search($first, $rest, true) + 1),
        ));

        return [
            'id' => $id,
            'source' => ['text' => $text, 'start' => $first->start, 'end' => $last->end],
            'resolved' => $operands[0]['resolved'] === true && $operands[1]['resolved'] === true,
            'operator' => 'or',
            'operands' => $operands,
        ];
    }

    /**
     * The tokens that print something, a final period left out.
     *
     * @param list<Token> $tokens
     *
     * @return list<Token>
     */
    private static function printed(array $tokens): array
    {
        $printed = array_values(array_filter(
            $tokens,
            static fn (Token $token): bool => trim($token->text) !== '',
        ));
        while ($printed !== [] && $printed[\count($printed) - 1]->kind === TokenKind::Period) {
            array_pop($printed);
        }

        return $printed;
    }
}
