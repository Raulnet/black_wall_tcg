<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Effect\TriggerHandler;

/**
 * <a id="defeated"></a>
 * The trigger `{DEFEATED}` — cyberpunk E8/2.13, 11.23.1, 11.23.2: « when this Unit, Legend, or Gear is defeated »,
 * pending once the piece defeated has moved (`Turn\Fight`), read on what it WAS on the field (11.23.3, 10.10.1: its
 * Power kept in `EffectSource`), the piece considered in the trash (11.6.2).
 *
 * A Gear's `{Defeated}` borne by the equipped card (ADR 0558, ADR 0551) is its holder's (11.9.4): it triggers when the
 * holder is defeated, the Gear moving with it (11.6.3).
 */
final readonly class DefeatedTrigger implements TriggerHandler
{
    public function keyword(): string
    {
        return 'defeated';
    }

    public function fires(CardType $type): bool
    {
        return \in_array($type, [CardType::Unit, CardType::Legend, CardType::Gear], true);
    }
}
