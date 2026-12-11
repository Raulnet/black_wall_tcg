<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Effect\TriggerHandler;

/**
 * <a id="attack"></a>
 * The trigger `{ATTACK}` — cyberpunk E8/2.13, 11.25.1, 11.25.2: « when this Unit attacks », pending when the attacker
 * is spent to declare the attack (`Turn\AttackAnswers`), resolved before the Rival's React Step (11.25.2.2, 9.5, 9.6).
 *
 * The attacker's — a Unit, or a Legend on the field —, and a Gear's equipped to it: a Gear's bottom text is its
 * holder's (11.9.4), its `{Attack}` line borne by the equipped card (CardAst `bearer`, ADR 0558).
 */
final readonly class AttackTrigger implements TriggerHandler
{
    public function keyword(): string
    {
        return 'attack';
    }

    public function fires(CardType $type): bool
    {
        return \in_array($type, [CardType::Unit, CardType::Legend, CardType::Gear], true);
    }
}
