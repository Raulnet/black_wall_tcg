<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Policy;

use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;

/**
 * The closed vocabulary of the seat policies of this plugin — the name a CPU answer carries into
 * `session_decisions.decided_by` (fiche 4.2).
 *
 * <a id="aveux"></a>
 * **Each one is a NAMED ADMISSION** (ADR 0663, ADR 0065): it gives one answer, always the same, without reading the
 * hand, the deck nor any number. A policy is named after the answer it gives:
 *
 * - `go_first` — to the request `first_or_second` (7.5.2), the player chosen goes first;
 * - `keep_hand` — to the request `mulligan` (7.9.2), the player declares they will not mulligan.
 *
 * What a mulligan policy is worth is MEASURED, never decided here: a policy that reads a hand enters with its
 * measure, under its own name. The requests of the turn bring their policies with their palier.
 */
enum PolicyName: string
{
    case GoFirst = 'go_first';
    case KeepHand = 'keep_hand';

    /** The answer this policy gives, whatever the offer's order. */
    public function gives(): ActionKind
    {
        return match ($this) {
            self::GoFirst => ActionKind::GoFirst,
            self::KeepHand => ActionKind::KeepHand,
        };
    }

    /** The one request this policy answers — the request its answer answers. */
    public function answers(): RequestKind
    {
        return $this->gives()->request();
    }
}
