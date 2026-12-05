<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Legality;

use App\Core\Deck\Legality\LegalityCheck;

/**
 * Rule 7.3.6 — « All cards must be legal according to the current regulations for the game format » — cyberpunk
 * E4/3.1, the format `standard` by default (ADR 0563).
 *
 * **What says a card legal is the source's `legalities`** (`CardCyberpunk::$legalities`, derived by the card import
 * from the corpus): `legal` passes, `not-legal` fails and is accused. The « current regulations » the rule names are
 * not in this repository; the source is the only list there is, and the label names it. The Core's per-format list,
 * curated by hand, is not read by this line (a question of E4/3.1).
 *
 * A card the source says nothing of for this format — its legalities never derived, the format absent from them, or a
 * value other than the two — makes the line OPEN and is counted, never passed: a format the source does not know
 * (`--format=vintage`) is not « every card legal ». Every section is read: 7.3.6 says « All cards ».
 */
final readonly class CyberpunkFormatCheck
{
    public const string RULE = '7.3.6';

    /** The format the checklist reads when the caller names none (ADR 0563 : « standard par default »). */
    public const string DEFAULT_FORMAT = 'standard';

    public const string LEGAL = 'legal';

    public const string NOT_LEGAL = 'not-legal';

    public function check(CyberpunkDeckPiles $piles, ?string $format): LegalityCheck
    {
        $format ??= self::DEFAULT_FORMAT;
        $illegal = [];
        $unknown = 0;
        foreach ($piles->all() as $line) {
            $value = $line['card']->getLegalities()[$format] ?? null;
            if (self::NOT_LEGAL === $value) {
                $illegal[(int) $line['card']->getId()] = (string) $line['card']->getName();
            } elseif (self::LEGAL !== $value) {
                $unknown += $line['quantity'];
            }
        }
        $status = match (true) {
            [] !== $illegal => LegalityCheck::FAIL,
            $unknown > 0 => LegalityCheck::OPEN,
            default => LegalityCheck::PASS,
        };

        return new LegalityCheck(
            $this->label($format, $illegal, $unknown),
            $status,
            self::RULE,
            array_keys($illegal),
            'formatLegality',
            \count($illegal),
            0,
        );
    }

    /** @param array<int, string> $illegal */
    private function label(string $format, array $illegal, int $unknown): string
    {
        $what = [] === $illegal
            ? 'aucune carte non légale'
            : 'non légale(s) : '.implode(', ', array_values(array_unique($illegal)));
        if ($unknown > 0) {
            $what .= sprintf(' ; %d carte(s) dont la source ne dit pas la légalité dans ce format', $unknown);
        }

        return sprintf('Format %s (légalité de la source du corpus) : %s', $format, $what);
    }
}
