<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

/**
 * One reading of a Gig's value, or of the Street Cred, found in a CardAst — cyberpunk E5/2.8, ADR 0588.
 *
 * `$family` is `street_cred` (the sum, 11.2.1) or `gig` (a Gig's value, 6.3); `$form` names the shape the CardAst
 * gives it (`threshold`, `parity`, `value_pair`…) and `$params` its closed parameters, so that two cards reading the
 * same thing share one row. `$law` is its probability on the dice alone ({@see CyberpunkGigLaws}), or null with
 * `$reason` when the dice alone do not decide it.
 */
final readonly class CyberpunkGigReading
{
    public const string STREET_CRED = 'street_cred';
    public const string GIG = 'gig';

    /** Why a reading has no probability on the dice alone. */
    public const string RIVAL_GIGS = 'depends_on_the_rival_gigs';
    public const string CARD = 'depends_on_a_card_characteristic';
    public const string REFERENCE = 'reads_a_gig_designated_by_reference';
    public const string CHANGED = 'depends_on_a_change_of_the_gig';
    public const string QUANTITY = 'a_quantity_not_a_condition';

    /**
     * @param array<string, mixed> $params
     * @param (\Closure(list<int>, ?int): float)|null $law
     */
    public function __construct(
        public string $family,
        public string $form,
        public array $params,
        public string $printed,
        public ?\Closure $law = null,
        public ?string $reason = null,
    ) {
    }

    /** The identity of the row the reading falls in: its family, form and parameters. */
    public function key(): string
    {
        return $this->family.'|'.$this->form.'|'.json_encode($this->params, \JSON_THROW_ON_ERROR);
    }
}
