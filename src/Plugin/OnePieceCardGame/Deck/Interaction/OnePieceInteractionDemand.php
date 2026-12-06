<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Interaction;

/**
 * One thing a card asks for — one-piece E8/2.1.
 *
 * `$form` is the identifier of a key of the dictionary (`type`, `life_low`, `opponent_bound`…), `$key` the key
 * COMPOSED at reading (ADR 0612): the form and the complete description (`type:character_card|cost:or_less:2&type:Impel
 * Down`), or the form and its bound (`life_low:2`), or the form alone. `$value` fills the `{value}` of the form's
 * screen label. `$description` is the CardAst description a printed card must answer WHOLE to provide the key
 * ({@see \App\Plugin\OnePieceCardGame\Kpi\OnePieceCardDescription::matches()}) — the Leader leaf for a Leader
 * condition, null for a key no printed characteristic fills. `$effect` and `$node` name where the CardAst carries it,
 * `$printed` its English text.
 */
final readonly class OnePieceInteractionDemand
{
    /** @param array<string, mixed>|null $description */
    public function __construct(
        public string $form,
        public string $key,
        public OnePieceInteractionSide $side,
        public ?string $value,
        public string $printed,
        public string $effect,
        public string $node,
        public ?array $description = null,
    ) {
    }
}
