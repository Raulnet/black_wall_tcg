<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\StandsOut;

/**
 * The sort of a line of « What stands out » — cyberpunk E6/2.1 (ADR 0636): a closed vocabulary of the plugin.
 *
 * The first four are the design's (`rb-cp-signal--{kind}`): `top` and `low` a counter at a bound of the corpus, `gap`
 * a key nothing provides, `note` a structural fact (the RAM used to the limit, a text not fully compiled). `fail` and
 * `open` are the two states of a checklist line the selection keeps (`LegalityCheck::FAIL`, `LegalityCheck::OPEN`).
 * Each sort has one mark, the character the design draws before the line.
 */
enum CyberpunkStandOutKind: string
{
    case Top = 'top';
    case Low = 'low';
    case Gap = 'gap';
    case Note = 'note';
    case Fail = 'fail';
    case Open = 'open';

    public function mark(): string
    {
        return match ($this) {
            self::Top => '▲',
            self::Low => '▼',
            self::Gap => '∅',
            self::Note => '◆',
            self::Fail => '✕',
            self::Open => '?',
        };
    }
}
