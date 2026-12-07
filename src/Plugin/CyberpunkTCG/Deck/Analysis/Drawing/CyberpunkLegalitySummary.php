<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

use App\Core\Deck\Legality\LegalityCheck;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckLegality;

/**
 * The legality of a Cyberpunk deck folded into one line — cyberpunk E6/3.4, the design's `.rb-cp-legalsum` (ADR 0643,
 * ADR 0641). Pure: it receives the checklist {@see CyberpunkDeckLegality::checks()} computed, and returns the ONE
 * variable `legality_summary` the templates `analysis/_legality.html.twig` (the sheet's slot) and
 * `analysis/_legality_summary.html.twig` (the line alone) read.
 *
 * - **The summary counts** the lines that hold, are not met and are to be checked, in words that do not judge: no
 *   « legal », no « illegal » — the lines say what holds, unfolded below with their rule.
 * - **Each rule leads to `/rules`** by the game's id carried in the variable (`rules_game`); a line without a rule
 *   writes `§20`, as the common sheet does.
 * - **The anchor `{prefix}an-legal`** is where a line of « What stands out » of the family `legal` leads.
 */
final readonly class CyberpunkLegalitySummary
{
    /** @var array<string, array{mark: string, class: string|null}> */
    private const array STATES = [
        LegalityCheck::PASS => ['mark' => '✓', 'class' => null],
        LegalityCheck::FAIL => ['mark' => '✕', 'class' => 'rb-legality__row--fail'],
        LegalityCheck::OPEN => ['mark' => '!', 'class' => 'rb-legality__row--warn'],
    ];

    /**
     * @param array<LegalityCheck> $checks the deck's checklist, in its order of display
     *
     * @return array<string, mixed>
     */
    public function summary(array $checks, ?int $rulesGame, string $prefix = ''): array
    {
        $counts = [LegalityCheck::PASS => 0, LegalityCheck::FAIL => 0, LegalityCheck::OPEN => 0];
        $lines = [];
        foreach ($checks as $check) {
            $counts[$check->status] = ($counts[$check->status] ?? 0) + 1;
            $state = self::STATES[$check->status] ?? self::STATES[LegalityCheck::OPEN];
            $lines[] = ['label' => $check->label, 'rule' => $check->rule] + $state;
        }
        $state = match (true) {
            $counts[LegalityCheck::FAIL] > 0 => LegalityCheck::FAIL,
            $counts[LegalityCheck::OPEN] > 0 => LegalityCheck::OPEN,
            default => LegalityCheck::PASS,
        };

        return [
            'anchor' => $prefix . 'an-legal',
            'state' => $state,
            'mark' => self::STATES[$state]['mark'],
            'counts' => $counts,
            'text' => self::text($counts, \count($lines)),
            'lines' => $lines,
            'rules_game' => $rulesGame,
        ];
    }

    /** @param array<string, int> $counts */
    private static function text(array $counts, int $total): string
    {
        if (0 === $total) {
            return 'The checklist has no line';
        }
        if ($counts[LegalityCheck::PASS] === $total) {
            return 1 === $total
                ? 'The line of the checklist holds'
                : sprintf('The %d lines of the checklist hold', $total);
        }

        return sprintf(
            '%d line%s of the checklist: %d hold%s · %d not met · %d to check',
            $total,
            1 === $total ? '' : 's',
            $counts[LegalityCheck::PASS],
            1 === $counts[LegalityCheck::PASS] ? 's' : '',
            $counts[LegalityCheck::FAIL],
            $counts[LegalityCheck::OPEN],
        );
    }
}
