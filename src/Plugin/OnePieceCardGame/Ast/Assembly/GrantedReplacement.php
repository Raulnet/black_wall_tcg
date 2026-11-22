<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

use App\Plugin\OnePieceCardGame\Ast\Instruction\InstructionContext;
use App\Plugin\OnePieceCardGame\Ast\Instruction\InstructionNode;
use App\Plugin\OnePieceCardGame\Ast\Instruction\OnePieceInstructionParser;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\EffectSegment;

/**
 * **An activated effect that GRANTS a replacement effect for a duration** (one-piece E4/5.1.26.1, schema 1.9,
 * `Instruction.granted`, 8.1.3.4, `document/ast/assembler.md#remplacement-octroye`): « [Counter] If any of your
 * Characters would be K.O.'d in battle during this turn, you may trash 1 card from your hand instead. » The window
 * proposes `activated`, the clause closed by `instead` proposes `replacement`: neither alone is the effect. Resolving
 * the [Counter] creates the replacement, which then holds for the duration its replaced event prints.
 *
 * Read when the effect prints activation windows only, no header condition, no cost, and ONE clause closed by
 * `instead` that prints its replaced event: the effect is `activated`, its one instruction has neither verb nor
 * predicate and carries in `granted` the replacement `Effect` (`{id}.e`) — its `replaces` the event, its instructions
 * what replaces it — and in `duration` the duration the event printed, moved off it: how long the granted effect lasts.
 */
final class GrantedReplacement
{
    private const ACTIVATION = 'activation_window';

    public static function applies(EffectSegment $segment, AssemblyVocabulary $vocabulary): bool
    {
        if ($segment->windows === [] || $segment->cost !== null
            || \count($segment->clauses) !== 1 || $segment->effectKeywords !== []) {
            return false;
        }
        foreach ($segment->windows as $window) {
            if ($vocabulary->role($window->keyword) !== self::ACTIVATION) {
                return false;
            }
        }
        $clause = $segment->clauses[0];

        return $clause->replacement && $clause->options === []
            && ($clause->condition === null) !== ($segment->condition === null);
    }

    /**
     * The granting instruction (`{prefix}.i0`), its replacement effect read by the instruction parser under `{id}.e`.
     *
     * @return array<string, mixed>
     */
    public static function instruction(
        EffectSegment $segment,
        OnePieceInstructionParser $parser,
        InstructionContext $context,
    ): array {
        $clause = $segment->clauses[0];
        $id = $context->id(0);
        $nested = new InstructionContext(
            "{$id}.e",
            $context->section,
            $context->text,
            $context->language,
            0,
            $context->scope,
        );
        // The replaced event is the header condition the segmenter cut, or the clause's own (« If … would … »).
        $replaces = $segment->condition === null ? null : $parser->replaced($segment->condition->tokens, "{$id}.e.r", $nested);
        if ($replaces !== null) {
            $nested = new InstructionContext(
                $nested->prefix,
                $nested->section,
                $nested->text,
                $nested->language,
                0,
                $nested->scope->withInstruction($replaces),
            );
        }
        $parsed = $parser->parse($clause, $nested);
        $replaces ??= $parsed->replaces;
        $start = $segment->condition === null ? $clause->start() : $segment->condition->start;
        $duration = \is_array($replaces) ? $replaces['duration'] : null;
        if (\is_array($replaces)) {
            $replaces['duration'] = null;
        }
        $source = ['text' => mb_substr($context->text, $start, $clause->end() - $start), 'start' => $start,
            'end' => $clause->end()];
        $effect = ['id' => "{$id}.e", 'source' => $source, 'resolved' => \is_array($replaces), 'category' => EffectCategory::REPLACEMENT,
            'windows' => [], 'restrictions' => [], 'effectKeywords' => [], 'condition' => null, 'replaces' => $replaces,
            'cost' => null, 'instructions' => $parsed->instructions, 'duration' => null, 'accordingToRules' => false];
        $node = [...InstructionNode::blank($id, $source, null, false), 'resolved' => \is_array($replaces),
            'duration' => $duration, 'granted' => $effect];

        return InstructionNode::ordered($node);
    }
}
