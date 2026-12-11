<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Card\Trigger;
use App\Plugin\CyberpunkTCG\Game\Effect\EffectEngine;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * <a id="les-declencheurs"></a>
 * A trigger keyword met by a gesture of the turn — cyberpunk E8/2.13, 10.16.1, 10.17: on each card it reaches (the
 * piece, then the Gears equipped to it, whose bottom text is the piece's — 11.9.4), the lines the engine executes
 * become pending ([`Effect\Triggered`](../Effect/Triggered.php#devenir-en-attente)) and every other line on that
 * keyword stays [skipped and named](SkippedEffect.php#effet-saute) (ADR 0692), one skipped effect per card that leaves
 * one.
 *
 * | Keyword | Its genre | The gesture | Where it is read |
 * |---|---|---|---|
 * | `play` | `play` | [`PlayACard`](PlayACard.php#jouer-une-carte): a Unit, a Gear, a Legend played | the card where it entered |
 * | `call` | `call` | [`CallALegend`](CallALegend.php): Main Phase or React Step | the Legend flipped |
 * | `attack` | `attack` | [`AttackAnswers::declare()`](AttackAnswers.php#les-reponses) | the attacker spent, its Gears |
 * | `defeated` | `defeated` | [`Fight`](Fight.php#le-fight), each piece defeated | the trash (11.6.2), the field's Power |
 *
 * The keyword IS the genre's value. **Two keywords before one line trigger it each** (10.17.1): the line is pending
 * once per keyword met, by whichever gesture meets it. Without the engine of the effects (no CardAst), every such
 * line stays skipped, as at the palier B.
 */
final readonly class Triggering
{
    public function __construct(private CharacteristicsReader $cards, private ?EffectEngine $effects = null)
    {
    }

    /**
     * @param list<CardInstance> $reached    the cards reached, in order, as they were when the trigger was met
     * @param int|null           $controller the seat whose area held them, when they have just left it (`defeated`)
     * @param array<string, int> $powers     by identity, the Power a piece had there (11.23.3)
     */
    public function reach(
        GameState $state,
        SkippedGenre $genre,
        array $reached,
        ?int $controller = null,
        array $powers = [],
    ): Reached {
        $count = 0;
        $skipped = [];
        foreach ($reached as $card) {
            if (!$this->prints($card, $genre)) {
                continue;
            }
            $pended = $this->effects?->pend($state, $genre->value, $card->id, $controller, $powers[$card->id] ?? null);
            $state = $pended->state ?? $state;
            $count += $pended->count ?? 0;
            if (null === $pended || $pended->left) {
                $skipped[] = new SkippedEffect($card->id, $card->card, $genre);
            }
        }

        return new Reached($state, $count, $skipped);
    }

    private function prints(CardInstance $card, SkippedGenre $genre): bool
    {
        $printed = $this->cards->characteristics($card->card);

        return match ($genre) {
            SkippedGenre::Play => $printed->play,
            SkippedGenre::Call => $printed->call,
            SkippedGenre::Attack => $printed->prints(Trigger::Attack),
            SkippedGenre::Defeated => $printed->prints(Trigger::Defeated),
            default => throw new \LogicException(sprintf('`%s` is no trigger keyword (10.17).', $genre->value)),
        };
    }
}
