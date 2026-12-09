<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Request;

use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\Characteristics;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;

/**
 * A reader for the tests of the offer, before fiche 2.5 serves the corpus: a card key SAYS its characteristics —
 * `{type}-{cost}[-sell][-call][-play][-text][-p{power}]`, the cost `x` for a null cost, `-call` a {CALL} effect
 * (E8/2.7), `-play` a {PLAY} trigger, `-text` a rules text, `-p6` a printed power of 6 (E8/2.8) — so a state built
 * by hand reads without any table. `unit-2`, `gear-1-sell`, `legend-x-sell`, `legend-x-sell-call`, `unit-2-play-p4`.
 */
final class SlugCharacteristics implements CharacteristicsReader
{
    public function characteristics(string $card): Characteristics
    {
        $pattern = '/^(legend|unit|gear|program)-(x|\d+)(-sell)?(-call)?(-play)?(-text)?(?:-p(\d+))?(-\w+)?$/';
        if (1 !== preg_match($pattern, $card, $match)) {
            throw new \InvalidArgumentException(sprintf('No card %s for this reader.', $card));
        }

        return new Characteristics(
            CardType::from(ucfirst($match[1])),
            'x' === $match[2] ? null : (int) $match[2],
            '-sell' === ($match[3] ?? ''),
            '' === ($match[7] ?? '') ? null : (int) $match[7],
            '-play' === ($match[5] ?? '') || '-text' === ($match[6] ?? ''),
            '-call' === ($match[4] ?? ''),
            '-play' === ($match[5] ?? ''),
        );
    }
}
