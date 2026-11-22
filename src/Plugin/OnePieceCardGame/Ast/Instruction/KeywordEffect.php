<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

/**
 * **An effect designated by its effect keyword** (one-piece E4/5.1.24, schema 1.9, ADR 0281;
 * `document/ast/instruction.md#effet-par-mot-clef`): « your opponent cannot activate **[Blocker]** », « When **a
 * [Trigger]** activates », « Activate **the [Trigger] effect of the revealed card** » — the `CardEffect` whose
 * `keyword` is the effect keyword (10.1), its `of` the card when one is printed, `null` otherwise: the effect of any
 * card that carries it.
 *
 * The selector parser reads a bracketed keyword with no category as a group of one filter `has_keyword` (« the
 * [Blocker] »); that group is read here as the effect only when it is BARE — no category, no quantity, no zone, no
 * anaphora, an article at most, that one filter resolved and not negated, its keyword of role `effect_keyword`. A
 * keyword of a window (« [On Play] ») designates an effect by its header: {@see CardEffectTarget} reads it.
 */
final readonly class KeywordEffect
{
    private const EFFECT_KEYWORD = 'effect_keyword';
    private const HAS_KEYWORD = 'has_keyword';
    /** The category of the word « effect » (`selector:effect`). */
    private const EFFECT = 'effect';
    /** The roles of a keyword that designates an effect by its header (8.1.3.1.1, 8.1.3.2.1). */
    private const WINDOWS = ['activation_window', 'automatic_window'];
    /** The articles a bare keyword may print before it: « a [Trigger] », « the [Blocker] ». */
    private const ARTICLES = [null, 'indefinite', 'definite'];

    /**
     * The `CardEffect` a bare keyword group designates, under the group's id, `$of` its card and `$source` the words
     * that name both (the group's own when no card is printed); `null` when the group is not a bare effect keyword.
     *
     * @param array<string, mixed>                           $group
     * @param array<string, mixed>|null                      $of
     * @param array{text: string, start: int, end: int}|null $source
     *
     * @return array<string, mixed>|null
     */
    public static function of(
        array $group,
        InstructionVocabulary $vocabulary,
        ?array $of = null,
        ?array $source = null,
    ): ?array {
        $keyword = self::keyword($group, $vocabulary);
        if ($keyword === null) {
            return null;
        }

        $window = !$vocabulary->hasRole($keyword, self::EFFECT_KEYWORD);
        $effect = [
            'id' => (string) $group['id'],
            'source' => $source ?? $group['source'],
            'resolved' => $of === null || $of['resolved'] === true,
            'of' => $of,
            'window' => $window ? $keyword : null,
            'keyword' => $keyword,
        ];
        if ($window) {
            unset($effect['keyword']);
        }

        return $effect;
    }

    /**
     * The effect keyword a bare group names, or `null`.
     *
     * @param array<string, mixed> $group
     */
    public static function keyword(array $group, InstructionVocabulary $vocabulary): ?string
    {
        $filters = (array) ($group['filters'] ?? []);
        $filter = \count($filters) === 1 && \is_array($filters[0]) ? $filters[0] : null;
        if ($filter === null || ($filter['filter'] ?? null) !== self::HAS_KEYWORD || $filter['resolved'] !== true
            || $filter['negated'] === true || !\in_array($group['categories'] ?? [], [[], [self::EFFECT]], true)
            || ($group['quantity'] ?? null) !== null
            || ($group['zone'] ?? null) !== null || ($group['refersTo'] ?? null) !== null || isset($group['_unparsed'])
            || !\in_array($group['owner'] ?? null, self::ARTICLES, true)) {
            return null;
        }
        $keyword = $filter['value']['keyword'] ?? null;

        // With the word « effect » printed (« the [Main] effect of … »), a window keyword designates it too.
        $roles = ($group['categories'] ?? []) === [] ? [self::EFFECT_KEYWORD]
            : [self::EFFECT_KEYWORD, ...self::WINDOWS];
        foreach ($roles as $role) {
            if (\is_string($keyword) && $vocabulary->hasRole($keyword, $role)) {
                return $keyword;
            }
        }

        return null;
    }
}
