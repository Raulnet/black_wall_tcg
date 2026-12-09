<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Request;

use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\Characteristics;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Card\Trigger;

/**
 * A reader for the tests of the offer, before fiche 2.5 serves the corpus: a card key SAYS its characteristics —
 * `{type}-{cost}[-sell][-call][-play][-text][-p{power}][-atk][-dft][-won][-lost][-stl][-sag]`, the cost `x` for a null
 * cost, `-call` a {CALL} effect (E8/2.7), `-play` a {PLAY} trigger, `-text` a rules text, `-p6` a printed power of 6
 * (E8/2.8), then the triggers of an attack (E8/2.9, `Card\Trigger`): `-atk` {ATTACK}, `-dft` {DEFEATED}, `-won` and
 * `-lost` « when this Unit wins / loses a fight », `-stl` « this Unit steals 1 or more Gigs », `-sag` « this Unit steals a Gig » — so a state built by hand reads
 * without any table. `unit-2`, `gear-1-sell`, `legend-x-sell`, `legend-x-sell-call`, `unit-2-play-p4`, `unit-3-p6-atk`.
 */
final class SlugCharacteristics implements CharacteristicsReader
{
    public function characteristics(string $card): Characteristics
    {
        $pattern = '/^(legend|unit|gear|program)-(x|\d+)(-sell)?(-call)?(-play)?(-text)?(?:-p(\d+))?'
            . '((?:-(?:atk|dft|won|lost|stl|sag))*)(-\w+)?$/';
        if (1 !== preg_match($pattern, $card, $match)) {
            throw new \InvalidArgumentException(sprintf('No card %s for this reader.', $card));
        }

        return new Characteristics(
            CardType::from(ucfirst($match[1])),
            'x' === $match[2] ? null : (int) $match[2],
            '-sell' === $match[3],
            '' === $match[7] ? null : (int) $match[7],
            '-play' === $match[5] || '-text' === $match[6],
            '-call' === $match[4],
            '-play' === $match[5],
            self::triggers($match[8]),
        );
    }

    /** @return list<Trigger> */
    private static function triggers(string $suffixes): array
    {
        $codes = ['atk' => Trigger::Attack, 'dft' => Trigger::Defeated, 'won' => Trigger::FightWon,
            'lost' => Trigger::FightLost, 'stl' => Trigger::Steals, 'sag' => Trigger::StealsAGig];

        return array_values(array_map(
            static fn (string $code): Trigger => $codes[$code],
            array_filter(explode('-', $suffixes)),
        ));
    }
}
