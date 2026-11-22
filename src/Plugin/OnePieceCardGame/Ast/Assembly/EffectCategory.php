<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

use App\Plugin\OnePieceCardGame\Ast\Segmentation\EffectSegment;

/**
 * **The category of an effect, read off its segment** (one-piece E4/3.1, rule 8.1.3,
 * `document/ast/assembler.md#categorie`). Each part of the effect PROPOSES a category, and the effect has one only
 * when the proposals agree:
 *
 * - a bracketed window of role `automatic_window` proposes `automatic` (8.1.3.1.1), of role `activation_window`
 *   `activated` (8.1.3.2.1 — `[Counter]` included, by its role);
 * - a window written without brackets proposes the category `windows.json` gives it (`when`: `automatic`, 8.1.3.1.1
 *   « quand… »; `at_start_of_game`: `permanent`);
 * - a clause closed by `instead` proposes `replacement` (8.1.3.4);
 * - the effect keyword `[Trigger]` proposes `automatic`: it activates on an event, the damage (10.1.5.1); any other
 *   effect keyword printed on its own (`[Blocker]`) proposes `permanent` — the card carries it, its window is the one
 *   its rule gives (10.1.4.1), not the text's.
 *
 * No proposal at all is a `permanent` effect: what is neither automatic, nor activated, nor a replacement (8.1.3.3.1).
 * **Where the rule hesitates, the answer is `null`, never a default** — two proposals that differ (`[Main]` with an
 * automatic window; a window with `instead`; an effect keyword with a window that is not its own), an activation
 * cost with no window at all (8.3.1 makes a cost the cost of an activation, and no window says which), a « When … »
 * written inside a clause of an effect that has no window (8.1.3.1.1 makes it automatic, the segmenter did not cut it
 * as its window). The assembler leaves such an effect unresolved, with its diagnostic.
 */
final class EffectCategory
{
    public const AUTOMATIC = 'automatic';
    public const ACTIVATED = 'activated';
    public const PERMANENT = 'permanent';
    public const REPLACEMENT = 'replacement';

    private const BY_ROLE = ['automatic_window' => self::AUTOMATIC, 'activation_window' => self::ACTIVATED];
    private const TRIGGER = 'trigger';

    /**
     * @param string|null $textWindow the id of the window written without brackets, when the effect opens on one
     * @param bool        $windowInBody whether a window form is printed inside a clause body
     */
    public static function of(
        EffectSegment $segment,
        AssemblyVocabulary $vocabulary,
        ?string $textWindow,
        bool $windowInBody,
    ): ?string {
        $proposals = [];
        foreach ($segment->windows as $window) {
            $proposals[] = self::BY_ROLE[$vocabulary->role($window->keyword) ?? ''] ?? null;
        }
        if ($textWindow !== null) {
            $proposals[] = $vocabulary->windowCategory($textWindow);
        }
        $windowed = $proposals !== [];
        foreach ($segment->clauses as $index => $clause) {
            // A later clause closed by `instead` that prints its own condition is a VARIANT of an earlier
            // instruction (schema 1.9, ADR 0269), not a replacement: the replaced event is printed in the first.
            if ($clause->replacement && ($index === 0 || $clause->condition === null)) {
                $proposals[] = self::REPLACEMENT;
            }
        }
        foreach ($segment->effectKeywords as $keyword) {
            $proposals[] = $keyword->keyword === self::TRIGGER ? self::AUTOMATIC : self::PERMANENT;
        }
        $distinct = array_values(array_unique($proposals, \SORT_REGULAR));
        if (\in_array(null, $distinct, true) || \count($distinct) > 1) {
            return null;
        }
        if ($distinct !== []) {
            return $distinct[0];
        }

        return $windowed || $segment->cost !== null || $windowInBody ? null : self::PERMANENT;
    }
}
