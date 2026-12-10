<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Effect;

use App\Plugin\CyberpunkTCG\Game\Request\ActionVerdict;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\ActionRules;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * The rules of an effect request whose answers are a closed list built by {@see EffectOffer} in the order it serves
 * them — cyberpunk E8/1.8: `optional_effect` (apply, then decline), `choose_option` (the options in printed order),
 * `choose_number` (the largest first), `order_effects` (the pending effects in their order of arrival). An answer
 * outside the list is refused with the rule of THIS choice and the list it could have named.
 */
final readonly class ListedRules implements ActionRules
{
    /** @param list<LegalAction> $listed in the order served */
    public function __construct(private array $listed, private string $rule)
    {
        if ([] === $listed) {
            throw new \LogicException('A listed choice lists at least one answer.');
        }
    }

    public function kinds(): array
    {
        $kinds = [];
        foreach ($this->listed as $action) {
            $kinds[$action->kind->value] = $action->kind;
        }

        return array_values($kinds);
    }

    public function candidates(GameState $state, int $seat): array
    {
        return $this->listed;
    }

    public function refusal(GameState $state, int $seat, LegalAction $action): ?ActionVerdict
    {
        foreach ($this->listed as $listed) {
            if ($listed->id === $action->id) {
                return null;
            }
        }

        return ActionVerdict::refuse($this->rule, sprintf(
            '"%s" is not an answer of this choice: %s.',
            $action->id,
            implode(', ', array_map(static fn (LegalAction $a): string => $a->id, $this->listed)),
        ));
    }
}
