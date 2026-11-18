<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;

/**
 * **A second name given by the same `treat … name as`** (one-piece E4/5.1.17, `document/ast/instruction.md#second-nom`,
 * 2.1.3): « also treat this card's name as [Trafalgar Law] **and [Donquixote Rosinante]** » — the card's name is
 * treated as each of the two. The second name is a second `treat_name_as` instruction, the card recopied, `also`
 * recopied, its source the name alone: one `Reference` per instruction, as the schema 1.8 carries one.
 *
 * Only after an instruction of the verb `treat_name_as`, resolved, with its name and a card, and only when the clause
 * opens on `and`, prints a card name and ends there: « treat … as [A] and [B] » and nothing else. No word of a
 * language is written here.
 */
final class SecondName
{
    private const TREAT_NAME_AS = 'treat_name_as';
    private const NAME = 'name';

    /**
     * The second `treat_name_as` instruction at `$at`, or `null` when the clause is not that form.
     *
     * @param array<string, mixed> $before the instruction read before it
     */
    public static function read(
        ImperativeReader $imperatives,
        TokenSpan $stream,
        int $at,
        string $id,
        array $before,
        ?string $link,
    ): ?ReadImperative {
        $token = $stream->tokens[$at] ?? null;
        $target = $before['target'] ?? null;
        if ($token === null || $token->kind !== TokenKind::CardName || ($before['verb'] ?? null) !== self::TREAT_NAME_AS
            || ($before['name'] ?? null) === null || $before['resolved'] !== true || !\is_array($target)
            || $stream->skipSpace($at + 1) < $stream->count()) {
            return null;
        }
        $draft = new ImperativeDraft($at + 1);
        $draft->target = InstructionNode::rehomed($target, (string) $target['id'], "{$id}.target");
        $draft->name = ['reference' => self::NAME, 'text' => (string) $token->inner, 'target' => null];
        $draft->also = $before['also'] === true;

        return $imperatives->node($stream, $draft, self::TREAT_NAME_AS, $id, false, $link, $at);
    }
}
