<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction;

/**
 * One key a card provides — cyberpunk E5/2.9.
 *
 * `$by` is `text` (an instruction or a keyword line of its CardAst) or `characteristic` (its printed tag, color or
 * type, ADR 0598); `$form` names what provides (the verb, the Gig change's genre, `tag`…). `$toRival` marks a text
 * that does the thing to the rival (« A Rival discards 1 », « Defeat a rival Unit »): it is counted, never an edge,
 * since the graph says what the list does for itself.
 */
final readonly class CyberpunkInteractionProvision
{
    public const string TEXT = 'text';
    public const string CHARACTERISTIC = 'characteristic';

    public function __construct(
        public string $key,
        public string $by,
        public string $form,
        public string $printed,
        public bool $toRival = false,
    ) {
    }
}
