<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;

/**
 * **« DON!! −X » printed as an INSTRUCTION, not as a cost** (one-piece E4/5.1.26.1, schema 1.9, 10.2.10.1): « If this
 * Character would be K.O.'d, you may DON!! −1 instead. », « … you may DON!! −1 and rest this Character instead. » The
 * keyword has one role, `cost_keyword` (8.3.1.6); where an instruction is expected it is written as what the rule
 * says it is — the player chooses X DON!! cards in their Leader area, Character area and cost area and returns them
 * to their DON!! deck: the verb `return`, X `don_card` from `field` (`your`) to `don_deck_zone` (`your`), the form
 * an instruction printed in words takes (« you may return 1 DON!! card from your field to your DON!! deck instead »,
 * EB04-030). Every node's source is the keyword as printed. No word of a language is written here.
 */
final class DonMinusInstruction
{
    private const RETURN = 'return';
    private const DON = 'don_card';
    private const FIELD = 'field';
    private const DON_DECK = 'don_deck_zone';
    private const YOURS = 'your';

    /**
     * The instruction a `DON!! −X` token opens at `$at`, or `null`.
     *
     * @param array{bool, ?string, int} $opening the optional flag, the link, where the instruction's source opens
     */
    public static function read(
        TokenSpan $span,
        InstructionVocabulary $vocabulary,
        int $at,
        string $id,
        array $opening,
    ): ?ReadImperative {
        [$optional, $link, $from] = $opening;
        $token = $span->tokens[$at] ?? null;
        if ($token?->kind !== TokenKind::DonMinus || !$vocabulary->isCostKeyword($token->keyword)
            || $token->value === null) {
            return null;
        }
        $source = $span->source($at, $at + 1);
        $node = InstructionNode::blank($id, $span->between($span->tokens[$from]->start, $source['end']), $link, $optional);
        $zone = static fn (string $zone): array => ['zone' => $zone, 'owner' => self::YOURS, 'position' => null,
            'order' => null, 'source' => $source];
        $node = [...$node, 'resolved' => true, 'verb' => self::RETURN, 'target' => ['id' => "{$id}.target",
            'source' => $source, 'resolved' => true, 'quantity' => ['quantity' => 'exactly_n', 'value' => $token->value,
                'comparator' => null, 'implicit' => false, 'source' => $source], 'owner' => null,
            'categories' => [self::DON], 'filters' => [], 'zone' => null, 'refersTo' => null],
            'from' => $zone(self::FIELD), 'to' => $zone(self::DON_DECK)];

        return new ReadImperative(InstructionNode::ordered($node), $at + 1, [], true);
    }
}
