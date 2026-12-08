<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Policy;

use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;

/** A behaviour asked a request kind it has no policy for — the profile is incomplete, never filled by a default. */
final class NoPolicyForRequest extends \LogicException
{
    public static function of(CpuBehaviour $behaviour, RequestKind $kind): self
    {
        return new self(sprintf(
            'The behaviour `%s` has no policy for the `%s` request (%s).',
            $behaviour->value,
            $kind->value,
            $kind->rule(),
        ));
    }
}
