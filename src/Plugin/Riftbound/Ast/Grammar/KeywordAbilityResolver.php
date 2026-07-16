<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Lexing\Lexer;
use App\Plugin\Riftbound\Ast\Segmentation\AbilitySegment;
use App\Plugin\Riftbound\Ast\Segmentation\AbilitySegmentKind;

/**
 * Resolves a KeywordAbility-kind AbilityGroup (see AbilityGrouper) into an
 * AbilityNode-shaped array. This is the one piece of the pipeline that was
 * never built while the Segmenter/Grouper were designed - segmentation only
 * decided THAT a segment is keyword-shaped, never what game meaning it carries.
 *
 * Two AbilitySegment shapes reach this class (both already guaranteed by
 * AbilityGrouper to have a real KeywordDictionary id - see its isRealKeyword()):
 *
 *   - StandaloneReference (e.g. "[Reaction]", "[Assault 2]") -> always a plain
 *     KeywordAbilityNode, trivially.
 *   - KeywordWithTrailer (e.g. "[Deathknell][>] Play two tokens...", "[Equip]
 *     1 rune: Attach...") -> which AbilityNode shape depends on WHICH keyword
 *     it is, per rule 800's Keyword Glossary:
 *
 *     | Keyword                          | Shape                                      |
 *     |----------------------------------|---------------------------------------------|
 *     | deathknell                       | Triggered, event=permanent_killed          |
 *     | weaponmaster, vision, quick_draw | Triggered, event=card_played               |
 *     | hunt                             | Triggered, events=[conquered,held] OR      |
 *     | temporary                        | Triggered, event=beginning_phase_started   |
 *     | legion                           | Static, condition=has_played_card_this_turn|
 *     | level                            | Static, condition=XP >= N (comparison)     |
 *     | equip                            | Activated, cost=trailer, effect=Attach     |
 *     | repeat, accelerate               | AdditionalCostAbilityNode: optional cost   |
 *     |                                  | at play time, consequence fixed by keyword |
 */
final class KeywordAbilityResolver
{
    public function __construct(
        private readonly Lexer $lexer,
        private readonly SequenceEffectParser $sequenceParser,
    ) {
    }

    public function resolve(AbilitySegment $segment): array
    {
        if ($segment->kind === AbilitySegmentKind::StandaloneReference) {
            return [
                'kind' => 'keyword',
                'keywordId' => $this->normalizeTerm($segment->term ?? ''),
                'value' => $this->extractValue($segment->term ?? ''),
                'reminderText' => $segment->reminderText,
            ];
        }

        $keywordId = $this->normalizeTerm($segment->term ?? '');
        $value = $this->extractValue($segment->term ?? '');
        $trailerTokens = $this->lexer->tokenize($segment->trailer ?? '');

        return match ($keywordId) {
            'deathknell' => $this->buildTriggered(['permanent_killed'], null, $trailerTokens),
            'weaponmaster', 'vision', 'quick_draw' => $this->buildTriggered(['card_played'], null, $trailerTokens),
            'hunt' => $this->buildTriggered(['conquered', 'held'], 'or', $trailerTokens),
            'temporary' => $this->buildTriggered(['beginning_phase_started'], null, $trailerTokens),
            'legion' => $this->buildDependentStatic(
                ['kind' => 'named', 'conditionId' => 'has_played_card_this_turn', 'of' => ['role' => 'controller']],
                $trailerTokens,
            ),
            'level' => $this->buildDependentStatic(
                [
                    'kind' => 'comparison',
                    'operator' => 'greater_than_or_equal',
                    'left' => ['kind' => 'stat_ref', 'stat' => 'xp', 'of' => ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => [], 'zone' => null]],
                    'right' => ['kind' => 'constant', 'amount' => $value ?? 1],
                ],
                $trailerTokens,
            ),
            'equip' => $this->buildEquip($segment, $trailerTokens),
            'repeat', 'accelerate' => $this->buildAdditionalCost($keywordId, $segment->trailer ?? ''),
            default => [
                'kind' => 'unresolved',
                'rawText' => trim(($segment->term ?? '') . ' ' . ($segment->trailer ?? '')),
                'reason' => "keyword '{$keywordId}' with trailer has no KeywordAbilityResolver mapping",
            ],
        };
    }

    private function buildTriggered(array $eventIds, ?string $logic, array $trailerTokens): array
    {
        return [
            'kind' => 'triggered',
            'permissiveKeywordIds' => [],
            'trigger' => [
                'events' => $eventIds,
                'logic' => $logic,
                'reference' => ['role' => 'self'],
                'filters' => [],
            ],
            'condition' => null,
            'effect' => $this->sequenceParser->parse($trailerTokens),
        ];
    }

    private function buildDependentStatic(array $condition, array $trailerTokens): array
    {
        $firstNonPunct = null;
        foreach ($trailerTokens as $token) {
            if ($token->type->name !== 'Punctuation') {
                $firstNonPunct = $token;
                break;
            }
        }

        // The granted [Text] can itself be a full nested ability (rule 812.1.b.1
        // allows ANY text after Legion/Level, not just a bare modifier) - e.g.
        // Dangerous Duo: "[Legion] — When you play me, give a unit +2 Might this
        // turn." grants a whole triggered ability, not a passive stat/keyword
        // grant. StaticAbilityNode.modifier is typed as ModifierEffectNode only
        // (CardAst.schema.json) - a nested-ability grant does not fit that shape
        // and has no designed node yet, so it is surfaced rather than mis-parsed.
        if ($firstNonPunct !== null && mb_strtolower($firstNonPunct->canonical ?? $firstNonPunct->raw) === 'when') {
            return [
                'kind' => 'unresolved',
                'rawText' => implode(' ', array_map(static fn ($t) => $t->raw, $trailerTokens)),
                'reason' => 'dependent keyword grants a full nested ability (starts with "When"), not a simple modifier - no node shape designed for this yet',
            ];
        }

        $effect = $this->sequenceParser->parse($trailerTokens);
        $isModifierOrModifierSequence = ($effect['kind'] ?? null) === 'modifier'
            || (($effect['kind'] ?? null) === 'sequence'
                && array_reduce($effect['steps'] ?? [], static fn (bool $ok, array $s): bool => $ok && ($s['kind'] ?? null) === 'modifier', true));

        // The Dependent Ability's text is a grant, not a standalone action - if
        // the trailer parsed as a plain action rather than (a sequence of)
        // modifier(s), a best-effort ModifierEffectNode conversion is out of
        // scope here (ModifierEffectNode construction belongs to the "give"/
        // "have" grant parser, not this class) - surfaced via StaticAbilityNode's
        // modifier field regardless, which now accepts EffectNode (including
        // SequenceEffectNode) since StaticAbilityNode.modifier was widened.
        if (!$isModifierOrModifierSequence) {
            return [
                'kind' => 'unresolved',
                'rawText' => implode(' ', array_map(static fn ($t) => $t->raw, $trailerTokens)),
                'reason' => 'dependent keyword trailer did not resolve to (a sequence of) ModifierEffectNode (grant-parsing via "give"/"have" not yet built)',
            ];
        }

        return ['kind' => 'static', 'condition' => $condition, 'modifier' => $effect];
    }

    private function buildAdditionalCost(string $keywordId, string $trailerText): array
    {
        // Confirmed by all 23 corpus Repeat cards: the trailer is ALWAYS just a
        // cost (never cost+effect like Equip) - the consequence is fixed by the
        // keyword itself (see AdditionalCostAbilityNode's $comment in the schema).
        // "/" separates ALTERNATIVE costs (pay any ONE) - rare (1/23 cards,
        // Curtain Call), but cheap to support since it's a simple split.
        $alternatives = array_map('trim', explode('/', $trailerText));
        $costParser = new CostClauseParser(new CostTargetParser());
        $costChoices = [];

        foreach ($alternatives as $alternative) {
            if ($alternative === '') {
                continue;
            }
            $tokens = $this->lexer->tokenize($alternative);
            $parsed = $costParser->parseSegment($tokens);
            // Each alternative is expected to be a single cost (no corpus
            // example combines multiple AND-joined costs within one "/" branch).
            $costChoices[] = $parsed[0] ?? ['kind' => 'unresolved', 'rawText' => $alternative, 'reason' => 'empty cost alternative'];
        }

        if ($costChoices === []) {
            return [
                'kind' => 'unresolved',
                'rawText' => $trailerText,
                'reason' => "'{$keywordId}' trailer produced no parseable cost",
            ];
        }

        return ['kind' => 'additional_cost', 'keywordId' => $keywordId, 'costChoices' => $costChoices];
    }

    private function buildEquip(AbilitySegment $segment, array $trailerTokens): array
    {
        // The trailer for Equip IS the cost (rule 818.1.c.2: "[Cost]: Attach this
        // gear to a unit you control.") - reuse CostClauseParser's own segment
        // classification rather than a third copy of it.
        $costParser = new CostClauseParser(new CostTargetParser());
        $costs = $costParser->parse($trailerTokens);

        return [
            'kind' => 'activated',
            'costs' => $costs,
            'costModifiers' => [],
            'permissiveKeywordIds' => [],
            'effect' => [
                'kind' => 'action',
                'effectId' => 'attach',
                'target' => ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => [], 'zone' => null],
                'amount' => null, 'source' => null, 'fromZone' => null, 'toZone' => null,
                'resource' => null, 'domain' => null, 'attribute' => null, 'attributeB' => null, 'enterExhausted' => null,
            ],
        ];
    }

    /** "Quick-Draw" -> quick_draw ; "Level 3" -> level ; "Assault 2" -> assault */
    private function normalizeTerm(string $term): string
    {
        $base = preg_replace('/\s*\d+\s*$/u', '', $term) ?? $term;
        $base = preg_replace('/[\s\-]+/u', '_', trim($base)) ?? $base;

        return mb_strtolower($base);
    }

    private function extractValue(string $term): ?int
    {
        return preg_match('/(\d+)\s*$/u', $term, $m) === 1 ? (int) $m[1] : null;
    }
}
