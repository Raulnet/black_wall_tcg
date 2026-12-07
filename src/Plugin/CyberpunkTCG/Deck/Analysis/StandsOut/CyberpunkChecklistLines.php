<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\StandsOut;

use App\Core\Deck\Legality\LegalityCheck;

/**
 * The checklist lines of « What stands out » — cyberpunk E6/2.1 (ADR 0636): one line per line of the deck's
 * checklist (`CyberpunkDeckLegality::checks()`) that FAILS or is to be checked (`open`), with its rule number,
 * in the checklist's order. A line that passes gives none.
 *
 * The checklist's own labels are English sentences carrying the deck's values (ADR 0641); the title here is a fixed
 * name read from the line's closed `subject` (the identifiers `CyberpunkConstructionChecks`, `CyberpunkRamCheck` and
 * `CyberpunkFormatCheck` write), and the subtitle carries the served rule, `actual` and `expected` as they are.
 */
final readonly class CyberpunkChecklistLines
{
    /** @var array<string, string> the subject of a checklist line => its English title */
    private const array TITLES = [
        'legends' => 'Three Legends',
        'legendNames' => 'No two Legends of one name',
        'mainSize' => 'Main deck size',
        'mainLegends' => 'No Legend in the main deck',
        'copies' => 'Copies of a card',
        'sideboard' => 'Sideboard size',
        'ramLimits' => 'RAM limits',
        'formatLegality' => 'Format legality',
        'unread' => 'Cards outside the three sections',
    ];

    /**
     * @param array<LegalityCheck> $checks the checklist, in its order of display
     *
     * @return list<CyberpunkStandOutLine>
     */
    public function lines(array $checks): array
    {
        $lines = [];
        foreach ($checks as $check) {
            $kind = match ($check->status) {
                LegalityCheck::FAIL => CyberpunkStandOutKind::Fail,
                LegalityCheck::OPEN => CyberpunkStandOutKind::Open,
                default => null,
            };
            if (null === $kind) {
                continue;
            }
            $lines[] = new CyberpunkStandOutLine(
                $kind,
                self::TITLES[$check->subject] ?? \sprintf('Checklist line « %s »', $check->subject),
                self::subtitle($check),
                CyberpunkStandOutFamily::Legality,
                [
                    'subject' => $check->subject,
                    'status' => $check->status,
                    'rule' => $check->rule,
                    'actual' => $check->actual,
                    'expected' => $check->expected,
                    'card_ids' => $check->cardIds,
                ],
            );
        }

        return $lines;
    }

    private static function subtitle(LegalityCheck $check): string
    {
        $parts = [null === $check->rule ? 'no rule number' : 'rule '.$check->rule];
        $parts[] = LegalityCheck::OPEN === $check->status ? 'to check' : 'not met';
        if (null !== $check->actual) {
            $parts[] = null === $check->expected
                ? \sprintf('found %s', $check->actual)
                : \sprintf('found %s, expected %s', $check->actual, $check->expected);
        }

        return implode(' · ', $parts);
    }
}
