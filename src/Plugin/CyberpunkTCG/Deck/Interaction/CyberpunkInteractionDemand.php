<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction;

/**
 * One thing a card asks for, as a key of the closed vocabulary — cyberpunk E5/2.9.
 *
 * `$key` is an instantiated key (`tag:ARASAKA`, `gig:parity`, `rival:event:steal`); `$form` names the CardAst node
 * that carries it (`event`, `condition`, `filter`, `trigger`, a Gig reading's form…), `$printed` its text. `$accepts`
 * are the card types the demand names (`unit`, `program`…), empty when it names none: a printed characteristic
 * feeds it only from a card of one of these types.
 */
final readonly class CyberpunkInteractionDemand
{
    /** @param list<string> $accepts */
    public function __construct(
        public string $key,
        public CyberpunkInteractionSide $side,
        public string $form,
        public string $printed,
        public array $accepts = [],
    ) {
    }
}
