<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Effect\TriggerHandler;

/**
 * <a id="call"></a>
 * The trigger `{CALL}` — cyberpunk E8/2.13, 11.22.1, 11.22.2, 11.14.1.4: « when you flip this Legend face-up through
 * the "Call a Legend" action », pending when the called Legend is revealed — by `call_legend` in the Main Phase as by
 * `react_call_legend` in the React Step (`Turn\CallALegend`, 11.14.2.1, 11.14.2.2). A Legend only.
 */
final readonly class CallTrigger implements TriggerHandler
{
    public function keyword(): string
    {
        return 'call';
    }

    public function fires(CardType $type): bool
    {
        return CardType::Legend === $type;
    }
}
