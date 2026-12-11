<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Effect\TriggerHandler;

/**
 * <a id="play"></a>
 * The trigger `{PLAY}` — cyberpunk E8/2.12 and E8/2.13, 11.24.1, 11.24.2: « when you play this card », pending once
 * every requirement of playing its type is met — a Unit on the field, ready, with Lag (4.6, 4.7); a Gear equipped
 * (4.10); a Legend played from the Legends area to the field (4.5, `Turn\PlayACard`).
 *
 * **Not a Program**: its text is not a triggered effect (4.14), it is resolved as it is played. A Legend called or
 * flipped is not played: its {PLAY} does not trigger (FAQ A27) — `Turn\CallALegend` asks `call`, never `play`.
 */
final readonly class PlayTrigger implements TriggerHandler
{
    public function keyword(): string
    {
        return 'play';
    }

    public function fires(CardType $type): bool
    {
        return CardType::Program !== $type;
    }
}
