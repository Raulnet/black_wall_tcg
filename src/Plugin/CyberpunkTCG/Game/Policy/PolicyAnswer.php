<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Policy;

/**
 * What a CPU seat answers: the identifier of one action of the offer, and the name of WHAT answered — the value fiche
 * 4.2 writes in `session_decisions.decided_by`.
 *
 * <a id="only-legal-action"></a>
 * **A request with one legal action is not a decision** (ADR 0663): its answer says `only_legal_action`, never the
 * name of a policy, so that a measure never counts an admission where nothing was chosen. Riftbound's journal says it
 * with the same words; the value is this plugin's, written here, not imported.
 */
final readonly class PolicyAnswer
{
    public const string ONLY_LEGAL_ACTION = 'only_legal_action';

    /** What answered for `random` ([`RandomLegalAction`](RandomLegalAction.php)), whatever the request. */
    public const string RANDOM_LEGAL_ACTION = 'random_legal_action';

    private function __construct(
        public string $actionId,
        public string $decidedBy,
    ) {
    }

    /** A policy chose among two actions or more. */
    public static function decided(PolicyName $policy, string $actionId): self
    {
        return new self($actionId, $policy->value);
    }

    /** `random` drew among two actions or more. */
    public static function drawn(string $actionId): self
    {
        return new self($actionId, self::RANDOM_LEGAL_ACTION);
    }

    /** The offer held one action: nothing was decided. */
    public static function onlyLegalAction(string $actionId): self
    {
        return new self($actionId, self::ONLY_LEGAL_ACTION);
    }

    /** Whether a policy decided, or `random` drew — `false` when the offer left no choice. */
    public function isDecision(): bool
    {
        return self::ONLY_LEGAL_ACTION !== $this->decidedBy;
    }
}
