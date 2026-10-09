<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Exception;

use App\Plugin\Riftbound\Game\RefusalCode;
use RuntimeException;

/**
 * A turn structure rule that was asked to be broken — refused on the rule that forbids it.
 *
 * The turn engine's counterpart to `MulliganPolicyViolationException`, and the split is the same
 * one: that exception is a **decision** that broke its contract, this one is an **order** that
 * broke the turn's. Performing the Channel Phase's task while the game sits in its Draw Phase,
 * or passing a Main Phase for a seat that is not the Turn Player, are both this.
 *
 * It carries a rule number for the reason every refusal in this project does: the caller is a
 * service that has to turn it into a `422` naming the rule, and a refusal that cannot say which
 * rule refused is indistinguishable from a bug.
 *
 * **And it carries a `RefusalCode`, typed rather than spelled.** The rule number says *who*
 * refused, the code says *what* was wrong, and the two are not interchangeable: 416.1 refuses
 * both "already exhausted" and "already readied", so a screen that wants to tell them apart has
 * nothing but the sentence to read — which is precisely what no caller should ever parse. Taking
 * the enum in the constructor is what makes an anonymous refusal impossible to write here; the
 * Core's `SessionActionRefusedException` can only take the string, since a Core exception may not
 * know a plugin's vocabulary. `$refusalCode` is therefore the **value** on both, so that the one
 * caller catching the union (`RiftboundApplySessionAction`) reads one type.
 *
 * **And it is `$refusalCode` rather than `$code` because `\Exception` already owns that name** —
 * for an integer nobody here sets. Shadowing it is a fatal error, which is the loudest possible
 * way of being told that these two are not the same thing.
 *
 * The closed vocabulary, and the lexicon that governs how new code names things, both live on
 * `RefusalCode`.
 */
final class TurnRuleViolationException extends RuntimeException
{
    public readonly string $refusalCode;

    public function __construct(
        string $message,
        public readonly string $rule,
        RefusalCode $code,
    ) {
        parent::__construct($message);

        $this->refusalCode = $code->value;
    }
}
