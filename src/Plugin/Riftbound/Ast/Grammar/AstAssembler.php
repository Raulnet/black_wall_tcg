<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Lexing\Lexer;
use App\Plugin\Riftbound\Ast\Lexing\LexicalToken;
use App\Plugin\Riftbound\Ast\Lexing\LexicalTokenType;
use App\Plugin\Riftbound\Ast\Segmentation\AbilityGroup;
use App\Plugin\Riftbound\Ast\Segmentation\AbilityGroupKind;
use App\Plugin\Riftbound\Ast\Segmentation\AbilitySegment;
use App\Plugin\Riftbound\Ast\Segmentation\AbilitySegmentKind;
use App\Plugin\Riftbound\Ast\Segmentation\AbilityGrouper;
use App\Plugin\Riftbound\Ast\Segmentation\AbilitySegmenter;

/**
 * Stage 4, the final stage of the CardAst generation pipeline: orchestrates
 * every previously built stage into one call, producing a full CardAst.schema.json
 * -shaped array for a card, plus its diagnostics.
 *
 *   rules.text -> Segmenter -> Grouper -> [per group: Lexer -> Classifier ->
 *   (Trigger|Cost|KeywordResolver) -> SequenceEffectParser] -> abilities[] ->
 *   diagnostics collection -> CardAst
 *
 * Two ability shapes reach this class without a dedicated builder and are
 * surfaced as UnresolvedAbilityNode rather than mis-parsed, consistent with
 * every prior stage's "diagnose, don't guess" discipline:
 *
 *   - Static (bare, non-keyword-granted continuous abilities, e.g. "Other
 *     friendly units have [Deflect].") - needs the "give"/"have" ->
 *     ModifierEffectNode parser flagged since ActionEffectParser was built,
 *     still not implemented.
 *   - Replacement (e.g. "If a unit here would die during combat... instead...")
 *     - AbilityShapeClassifier detects this shape (4/952 cards), but no parser
 *       for its "watchedEvent"/"replacement" fields has been built.
 *
 * Every UnresolvedXNode anywhere in the assembled tree - whatever stage
 * produced it - is walked and mirrored into a DiagnosticNode, so nothing is
 * silently dropped between "the AST has a gap" and "someone finds out about it".
 *
 * As with every prior stage, PHP was not available to execute in the authoring
 * environment; spot-validated in Python against representative corpus cards
 * (Assembly Rig, Abandon, Adaptatron, Deathknell/Legion/Level/Equip/Hunt
 * keyword examples) and transcribed carefully - NOT run end-to-end against the
 * full 952-card corpus the way every earlier stage individually was. Running
 * this class against the full corpus and reviewing the diagnostics it produces
 * is the natural next validation step, not yet done.
 */
final class AstAssembler
{
    private const SCHEMA_VERSION = '1.8';

    public function __construct(
        private readonly AbilitySegmenter $segmenter,
        private readonly AbilityGrouper $grouper,
        private readonly Lexer $lexer,
        private readonly AbilityShapeClassifier $shapeClassifier,
        private readonly TriggerClauseParser $triggerParser,
        private readonly CostClauseParser $costParser,
        private readonly SequenceEffectParser $sequenceParser,
        private readonly KeywordAbilityResolver $keywordResolver,
        private readonly StaticAbilityParser $staticParser,
        private readonly ReplacementAbilityParser $replacementParser,
        private readonly PhaseTriggerParser $phaseTriggerParser,
        private readonly PlayCostAbilityParser $playCostParser,
    ) {
    }

    public function assemble(string $cardId, string $rulesText, bool $isSpell): array
    {
        $segments = $this->segmenter->segment($rulesText);
        $groups = $this->grouper->group($segments, $isSpell);

        $abilities = array_map(
            fn (AbilityGroup $group): array => $this->buildAbilityNode($group, $isSpell),
            $groups,
        );

        return [
            'schemaVersion' => self::SCHEMA_VERSION,
            'cardId' => $cardId,
            'computedFromRulesTextHash' => hash('sha256', $rulesText),
            'abilities' => $abilities,
            'diagnostics' => $this->collectDiagnostics($abilities),
        ];
    }

    private function buildAbilityNode(AbilityGroup $group, bool $isSpell): array
    {
        if ($group->kind === AbilityGroupKind::KeywordAbility) {
            /** @var AbilitySegment $segment */
            $segment = $group->keywordSegment;

            return $this->keywordResolver->resolve($segment);
        }

        $text = implode(' ', array_map(
            static fn (AbilitySegment $s): string => $s->kind === AbilitySegmentKind::Content ? ($s->text ?? '') : ($s->term ?? ''),
            $group->contentSegments,
        ));
        $tokens = $this->lexer->tokenize($text);
        $shape = $this->shapeClassifier->classify($tokens, $isSpell);

        return match ($shape) {
            AbilityShape::SpellEffect => [
                'kind' => 'spell_effect',
                'permissiveKeywordIds' => [],
                'effect' => $this->sequenceParser->parse($tokens),
            ],
            AbilityShape::Triggered => $this->buildTriggeredAbility($tokens),
            AbilityShape::Activated => $this->buildActivatedAbility($tokens),
            AbilityShape::Static => $this->playCostParser->parse($tokens) ?? $this->staticParser->parse($tokens),
            AbilityShape::Replacement => $this->replacementParser->parse($tokens),
        };
    }

    private function buildTriggeredAbility(array $tokens): array
    {
        // AbilityShapeClassifier routes BOTH "When <subject> <verb>" and "At
        // the start/end of <owner>'s <phase>" to the Triggered shape (both ARE
        // triggered abilities per the rules), but they are different grammars
        // needing different parsers - dispatch on the leading token's type
        // rather than assuming "When" (see PhaseTriggerParser's docblock for
        // why conflating them was a real, measured bug).
        $nonPunctuation = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        if ($nonPunctuation !== [] && $nonPunctuation[0]->type === LexicalTokenType::Duration) {
            return $this->phaseTriggerParser->parse($tokens);
        }

        $result = $this->triggerParser->parse($tokens);
        if (isset($result['failureReason'])) {
            return [
                'kind' => 'unresolved',
                'rawText' => implode(' ', $result['words']),
                'reason' => "trigger clause: {$result['failureReason']}",
            ];
        }

        return [
            'kind' => 'triggered',
            'permissiveKeywordIds' => [],
            'trigger' => [
                'events' => $result['triggerNode']['events'],
                'logic' => $result['triggerNode']['logic'],
                'reference' => $result['triggerNode']['reference'],
                'filters' => [],
            ],
            'condition' => null,
            'effect' => $this->sequenceParser->parse($result['remainderTokens']),
        ];
    }

    private function buildActivatedAbility(array $tokens): array
    {
        $colonIndex = null;
        foreach ($tokens as $i => $token) {
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === ':') {
                $colonIndex = $i;
                break;
            }
        }

        $costTokens = $colonIndex !== null ? array_slice($tokens, 0, $colonIndex) : [];
        $effectTokens = $colonIndex !== null ? array_slice($tokens, $colonIndex + 1) : $tokens;

        return [
            'kind' => 'activated',
            'costs' => $this->costParser->parse($costTokens),
            'costModifiers' => [],
            'permissiveKeywordIds' => [],
            'effect' => $this->sequenceParser->parse($effectTokens),
        ];
    }

    /**
     * @param list<array> $abilities
     * @return list<array>
     */
    private function collectDiagnostics(array $abilities): array
    {
        $diagnostics = [];
        foreach ($abilities as $index => $ability) {
            $this->walkForUnresolved($ability, $index, '', $diagnostics);
        }

        return $diagnostics;
    }

    /**
     * @param list<array> $diagnostics
     */
    private function walkForUnresolved(mixed $node, int $abilityIndex, string $path, array &$diagnostics): void
    {
        if (!is_array($node)) {
            return;
        }

        if (($node['kind'] ?? null) === 'unresolved') {
            $diagnostics[] = [
                'code' => 'UNRESOLVED_NODE',
                'severity' => 'warning',
                'stage' => 'vocabulary_resolution',
                'message' => $node['reason'] ?? 'unresolved node',
                'abilityIndex' => $abilityIndex,
                'path' => $path !== '' ? $path : null,
                'recoverable' => true,
            ];
        }

        foreach ($node as $key => $value) {
            if (is_array($value)) {
                $this->walkForUnresolved($value, $abilityIndex, $path . '/' . $key, $diagnostics);
            }
        }
    }
}
