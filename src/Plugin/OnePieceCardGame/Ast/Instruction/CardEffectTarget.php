<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;

/**
 * **The effect of a card as the object of a verb** (one-piece E4/2.4.2, ⚖️ E4-19, `document/ast/instruction.md#effet`):
 * « Activate **this card's [Main] effect** » → the `CardEffect` of `CardAst.schema.json` 1.2 — the card that owns the
 * effect (`of`, a selector named `{target}.of`) and the window that designates it (`window`), a keyword of role
 * `activation_window` or `automatic_window` (8.1.3.1.1, 8.1.3.2.1).
 *
 * The selector parser says what the group possesses ({@see ParsedSelector::$effect}); it is read here only when it is
 * PLAIN — the effect category alone, or one window keyword before it. Anything else (`your opponent's Character's
 * effect`, `this card's [On Play] or [Main] effect`) stays the selector parser's reading, unresolved: a window that is
 * not a window keyword, or two of them, is not guessed. The owner's source ends on its possessive, as every
 * possessive group's does (`your Leader's`, a condition's subject).
 */
final readonly class CardEffectTarget
{
    private const WINDOW_ROLES = ['activation_window', 'automatic_window'];

    public function __construct(private InstructionVocabulary $vocabulary)
    {
    }

    /** Files the effect the group possesses as the draft's target; whether it was one. */
    public function place(ParsedSelector $parsed, ImperativeDraft $draft): bool
    {
        $effect = $parsed->effect;
        $node = $parsed->node;
        if ($effect === null || $node === null || $effect['plain'] !== true || !$this->isWindow($effect['keyword'])) {
            return false;
        }
        $id = (string) $node['id'];
        $of = InstructionNode::rehomed($node, $id, "{$id}.of");
        unset($of['_unparsed']);
        $of['source'] = $effect['possessor'];
        $of['resolved'] = array_reduce(
            (array) $of['filters'],
            static fn (bool $all, array $filter): bool => $all && $filter['resolved'] === true,
            $effect['resolved'] === true,
        );
        $draft->target = [
            'id' => $id,
            'source' => $effect['source'],
            'resolved' => $of['resolved'],
            'of' => $of,
            'window' => $effect['keyword'],
        ];
        $draft->resolved = $draft->resolved && $of['resolved'];
        if ($parsed->anaphora !== null) {
            $draft->anaphora[(string) $of['id']] = $parsed->anaphora;
        }

        return true;
    }

    private function isWindow(?string $keyword): bool
    {
        if ($keyword === null) {
            return true;
        }
        foreach (self::WINDOW_ROLES as $role) {
            if ($this->vocabulary->hasRole($keyword, $role)) {
                return true;
            }
        }

        return false;
    }
}
