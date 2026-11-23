<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

use App\Plugin\OnePieceCardGame\Ast\Cost\OnePieceCostParser;
use App\Plugin\OnePieceCardGame\Ast\Instruction\InstructionContext;
use App\Plugin\OnePieceCardGame\Ast\Instruction\OnePieceInstructionParser;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\EffectSegment;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\PartKind;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\SegmentPart;

/**
 * **One effect segment → its `Effect` node** (one-piece E4/3.1, `document/ast/assembler.md`), in the order the text
 * prints its parts (2.8.3): the windows (a window written without brackets read with its event), the restrictions,
 * the effect keywords, the header condition PLACED, the cost, the clauses — the anaphora scope carried from each to
 * the next, the instruction ranks continuous from one clause to the following.
 *
 * **Where the header condition goes** ({@see self::header()}): the replaced event (`replaces`, 8.1.3.4) of a
 * replacement whose clause does not print it itself; `Effect.condition` of a permanent effect (8.1.3.3.2), its
 * subjects then entering the scope (`AnaphoraScope::withCondition()`); the condition of the first instruction
 * otherwise. A header that none of these can take — the first clause prints a condition of its own — is kept in the
 * effect's `_unparsed`.
 */
final class EffectAssembler
{
    private const LETTERS = ['text' => 't', 'trigger' => 'g'];

    public function __construct(
        private readonly OnePieceInstructionParser $instructions,
        private readonly OnePieceCostParser $costs,
        private readonly ReferenceResolver $references,
    ) {
    }

    /**
     * @param list<array<string, mixed>> $previous the effects of the same section assembled before this one
     *
     * @return array{array<string, mixed>, list<array<string, mixed>>} the `Effect` node and its diagnostics
     */
    public function assemble(
        EffectSegment $segment,
        string $section,
        string $text,
        string $language,
        AssemblyVocabulary $vocabulary,
        array $previous = [],
    ): array {
        $context = new InstructionContext(self::LETTERS[$section] . $segment->index, $section, $text, $language);
        $left = self::unsegmented($segment);
        [$windows, $textWindow, $context, $left] = $this->windows($segment, $context, $vocabulary, $left);
        [$windows, $textWindow, $context, $declared] = $this->declared($segment, $vocabulary, $windows, $textWindow, $context);
        $category = EffectCategory::of($segment, $vocabulary, $textWindow, self::windowInBody($segment, $vocabulary));
        if ($category === null && $textWindow === null && GrantedReplacement::applies($segment, $vocabulary)) {
            // « [Counter] If any of your Characters would be K.O.'d …, you may trash 1 card … instead. » (schema 1.9)
            $category = EffectCategory::ACTIVATED;
            $granted = GrantedReplacement::instruction($segment, $this->instructions, $context);
        }
        [$condition, $replaces, $header, $context] = $this->header($segment, $category, $context);
        if ($segment->condition !== null && $condition === null && $replaces === null && $header === null) {
            $left[] = self::fragment($segment->condition);
        }
        $cost = $this->cost($segment, $context);
        // The replaced event is printed before what replaces it (schema 1.5): its target is a referent of the clauses.
        $context = $replaces === null ? $context : self::scoped($context, $context->scope->withInstruction($replaces));
        [$instructions, $clauseReplaces] = isset($granted) ? [[$granted], null]
            : $this->clauses($segment, $context, $header, $declared ? 1 : 0);
        $replaces ??= $clauseReplaces;
        $node = [
            'id' => $context->prefix, 'source' => self::source($text, $segment->start, $segment->readEnd()),
            'resolved' => false, '_unparsed' => $left, 'category' => $category, 'windows' => $windows,
            'restrictions' => self::restrictions($segment), 'effectKeywords' => self::keywords($segment),
            'condition' => $condition, 'replaces' => $replaces, 'cost' => $cost, 'instructions' => $instructions,
            'duration' => null, 'accordingToRules' => self::accordingToRules($segment),
        ];
        if ($left === []) {
            unset($node['_unparsed']);
        }
        [$node, $category] = BattleWindow::resolve(...InsteadOfEvent::resolve($node, $category));
        [$node, $category] = DeferredGameResult::resolve(
            $node,
            $category,
            $segment,
            $vocabulary,
            $this->instructions,
            $context,
        );
        $replaces = $node['replaces'];
        $node = Variant::resolve(PerCardPosition::resolve(PastFact::resolve(OptionalScope::resolve($node))));
        $node = SharedDuration::spread(AdditionalSource::resolve($node));
        $node = BattleEvent::resolve(ChosenValues::resolve(BarePlural::resolve(ParticipleAnaphora::resolve($node))));
        $node = CarriedLongForm::carry($this->references->resolve(OpenAnaphora::close(
            CrossEffectAnaphora::resolve(LookedCards::source($node), $previous),
        )));
        $ownFailure = $category === null || ($category === EffectCategory::REPLACEMENT && $replaces === null);
        $node['resolved'] = !$ownFailure && $left === [] && self::allResolved($node);

        return [$node, Diagnostics::ofEffect($section, $text, $segment, $node, $ownFailure)];
    }

    /**
     * The windows in printed order: the bracketed ones, then the one written without brackets with its event. A
     * window the schema cannot hold as read (a phase window whose phase is not read) is kept in `_unparsed`.
     *
     * @param list<array{text: string, start: int, end: int}> $left
     *
     * @return array{list<array<string, mixed>>, ?string, InstructionContext, list<array{text: string, start: int,
     *     end: int}>}
     */
    private function windows(
        EffectSegment $segment,
        InstructionContext $context,
        AssemblyVocabulary $vocabulary,
        array $left,
    ): array {
        $windows = array_map(static fn (SegmentPart $part): array => [
            'keyword' => (string) $part->keyword, 'source' => self::fragment($part),
        ], $segment->windows);
        $part = $segment->textWindow;
        $match = $part === null ? null : $vocabulary->window($part->tokens);
        if ($part === null || $match === null || $vocabulary->windowParameter($match[1]) !== null) {
            $part === null || $left[] = self::fragment($part);

            return [$windows, null, $context, $left];
        }
        $rest = \array_slice($part->tokens, $match[0]);
        $id = "{$context->prefix}.w" . \count($windows);
        $event = RepeatedWindow::event($rest, $match[1], $vocabulary, $this->instructions, $id, $context);
        if ($event !== null) {
            $context = self::scoped($context, $context->scope->withCondition($event));
        }
        $windows[] = ['window' => $match[1], 'event' => $event, 'phase' => null, 'source' => self::fragment($part)];

        return [$windows, $match[1], $context, $left];
    }

    /**
     * The window a first clause declares (« This effect can be activated when … », {@see DeclaredWindow}), when no
     * other window opens the effect: added to the windows, its event's subjects entering the scope; the clause is
     * then not read as an instruction.
     *
     * @param list<array<string, mixed>> $windows
     *
     * @return array{list<array<string, mixed>>, ?string, InstructionContext, bool}
     */
    private function declared(
        EffectSegment $segment,
        AssemblyVocabulary $vocabulary,
        array $windows,
        ?string $textWindow,
        InstructionContext $context,
    ): array {
        $read = DeclaredWindow::read($segment, $vocabulary, $this->instructions, $context);
        if ($read === null) {
            return [$windows, $textWindow, $context, false];
        }
        [$id, $window] = $read;
        if (\is_array($window['event'])) {
            $context = self::scoped($context, $context->scope->withCondition($window['event']));
        }

        return [[...$windows, $window], $id, $context, true];
    }

    /**
     * @return array{?array<string, mixed>, ?array<string, mixed>, ?SegmentPart, InstructionContext} the effect's
     *     condition, its replaced event, the header the first clause takes, the context after
     */
    private function header(EffectSegment $segment, ?string $category, InstructionContext $context): array
    {
        $header = $segment->condition;
        if ($header === null) {
            return [null, null, null, $context];
        }
        if ($category === EffectCategory::REPLACEMENT && !self::clausePrintsReplaced($segment)) {
            $replaced = $this->instructions->replaced($header->tokens, "{$context->prefix}.r", $context);
            // « If your Leader has the {X} type and this Character would be removed … » (E4/5.1.10): the condition
            // that gates the replacement, then the replaced event — read only when the whole is not one event.
            $split = $replaced['resolved'] === true ? null
                : $this->instructions->conditionedReplaced($header->tokens, $context->prefix, $context);
            if ($split === null) {
                return [null, $replaced, null, $context];
            }

            return [$split[0], $split[1], null, self::scoped($context, $context->scope->withCondition($split[0]))];
        }
        if ($category === EffectCategory::PERMANENT) {
            $condition = $this->instructions->condition($header->tokens, "{$context->prefix}.c", $context)[0];

            return [$condition, null, null, self::scoped($context, $context->scope->withCondition($condition))];
        }
        $first = $segment->clauses[0] ?? null;

        return [null, null, $first !== null && $first->condition === null ? $header : null, $context];
    }

    /**
     * The `Cost` node, its anaphoras taken up by what precedes it. Its selectors do NOT enter the scope of the
     * clauses: what is paid is not what the effect then designates, and the « latest selector » rule would hand a
     * clause's `it` to the cost when the clause's own object was not read (`OP09-080`: « rest this Stage: … add up to
     * 1 DON!! card … and rest it »).
     *
     * @return array<string, mixed>|null
     */
    private function cost(EffectSegment $segment, InstructionContext $context): ?array
    {
        if ($segment->cost === null) {
            return null;
        }
        $parsed = $this->costs->parse($segment->cost, $context->prefix, $context->section, $context->language);

        return $context->scope->resolve($parsed->node, $parsed->anaphora)[0];
    }

    /**
     * @return array{list<array<string, mixed>>, ?array<string, mixed>} the instructions, a replaced event a clause
     *     printed
     */
    private function clauses(EffectSegment $segment, InstructionContext $context, ?SegmentPart $header, int $from): array
    {
        $instructions = [];
        $replaces = null;
        $clauses = \array_slice($segment->clauses, $from);
        foreach ($clauses as $index => $clause) {
            $closing = ($clauses[$index + 1] ?? null)?->link;
            $parsed = $this->instructions->parse($clause, $context, $index === 0 ? $header : null, $closing);
            array_push($instructions, ...$parsed->instructions);
            $replaces ??= $parsed->replaces;
            $context = $parsed->next;
        }

        return [$instructions, $replaces];
    }

    private static function clausePrintsReplaced(EffectSegment $segment): bool
    {
        foreach ($segment->clauses as $clause) {
            if ($clause->replacement && $clause->condition !== null) {
                return true;
            }
        }

        return false;
    }

    private static function windowInBody(EffectSegment $segment, AssemblyVocabulary $vocabulary): bool
    {
        foreach ($segment->allClauses() as $clause) {
            if ($vocabulary->windowIn($clause->body()) !== null) {
                return true;
            }
        }

        return false;
    }

    /** @return list<array<string, mixed>> */
    private static function restrictions(EffectSegment $segment): array
    {
        return array_map(static fn (SegmentPart $part): array => [
            'keyword' => (string) $part->keyword, 'value' => $part->value, 'source' => self::fragment($part),
        ], $segment->restrictions);
    }

    /** @return list<array<string, mixed>> */
    private static function keywords(EffectSegment $segment): array
    {
        return array_map(static fn (SegmentPart $part): array => [
            'keyword' => (string) $part->keyword, 'source' => self::fragment($part), 'longForm' => false,
        ], $segment->effectKeywords);
    }

    private static function accordingToRules(EffectSegment $segment): bool
    {
        $according = $segment->accordingToRules;
        foreach ($segment->allClauses() as $clause) {
            $according = $according || $clause->accordingToRules;
        }

        return $according;
    }

    /** @return list<array{text: string, start: int, end: int}> what the segmenter could not file */
    private static function unsegmented(EffectSegment $segment): array
    {
        return array_map(self::fragment(...), $segment->ofKind(PartKind::Unsegmented));
    }

    /** Whether every node of the effect with an identifier is resolved. */
    private static function allResolved(mixed $node): bool
    {
        if (!\is_array($node)) {
            return true;
        }
        if (\is_string($node['id'] ?? null) && ($node['resolved'] ?? true) === false && !self::isEffect($node)) {
            return false;
        }
        foreach ($node as $key => $value) {
            if ($key !== 'source' && $key !== '_unparsed' && !self::allResolved($value)) {
                return false;
            }
        }

        return true;
    }

    /** @param array<mixed> $node */
    private static function isEffect(array $node): bool
    {
        return \array_key_exists('category', $node) && \array_key_exists('effectKeywords', $node);
    }

    private static function scoped(
        InstructionContext $context,
        \App\Plugin\OnePieceCardGame\Ast\Instruction\AnaphoraScope $scope,
    ): InstructionContext {
        return new InstructionContext(
            $context->prefix,
            $context->section,
            $context->text,
            $context->language,
            $context->first,
            $scope,
        );
    }

    /** @return array{text: string, start: int, end: int} */
    private static function fragment(SegmentPart $part): array
    {
        return ['text' => $part->text(), 'start' => $part->start, 'end' => $part->end];
    }

    /** @return array{text: string, start: int, end: int} */
    private static function source(string $text, int $start, int $end): array
    {
        return ['text' => mb_substr($text, $start, $end - $start), 'start' => $start, 'end' => $end];
    }
}
