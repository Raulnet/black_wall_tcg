<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Request;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * The answer to « may this seat do this now? »: accepted with the action of the offer, or refused with the rule that
 * refuses it and the reason, word for word.
 *
 * Only `Offer::judge()` builds one: there is ONE definition of « legal », membership in the offer of the state.
 */
#[Draft]
final readonly class ActionVerdict
{
    private function __construct(
        public ?LegalAction $action,
        public ?string $rule,
        public ?string $reason,
    ) {
    }

    public static function accept(LegalAction $action): self
    {
        return new self($action, null, null);
    }

    public static function refuse(string $rule, string $reason): self
    {
        return new self(null, $rule, $reason);
    }

    public function isAccepted(): bool
    {
        return null !== $this->action;
    }
}
