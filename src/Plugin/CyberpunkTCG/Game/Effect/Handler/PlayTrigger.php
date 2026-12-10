<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Effect\TriggerHandler;

/**
 * <a id="play"></a>
 * The trigger `{PLAY}` — cyberpunk E8/2.12, 11.24.1, 11.24.2: « when you play this card », pending once every
 * requirement of playing its type is met (4.6, 4.7: a Unit on the field, ready, with Lag).
 *
 * **A Unit only, today**: a Legend's, a Gear's or a Program's `{PLAY}` stays skipped and counted (ADR 0692) — a
 * Program's text and a Gear's bottom text are not triggered effects, and a Legend played (4.5) has its own fiche.
 */
final readonly class PlayTrigger implements TriggerHandler
{
    public function keyword(): string
    {
        return 'play';
    }

    public function fires(CardType $type): bool
    {
        return CardType::Unit === $type;
    }
}
