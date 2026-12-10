<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Card\CardType;

/**
 * <a id="un-declencheur"></a>
 * A trigger keyword the engine puts effects pending for — cyberpunk E8/2.12, registered in {@see Handlers}: its
 * keyword (`play`, `attack`, `call`, `defeated` — 10.17) and the types of card whose trigger it fires. The moment is
 * the gesture's: the code of that gesture asks {@see Triggered::pend()} with the keyword, and a card whose type this
 * handler does not fire keeps its effect skipped and counted (ADR 0692).
 */
interface TriggerHandler
{
    public function keyword(): string;

    public function fires(CardType $type): bool;
}
