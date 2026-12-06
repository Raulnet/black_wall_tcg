<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Interaction;

/**
 * One key form a card provides — one-piece E8/2.1.
 *
 * `$by` is `text` (an instruction, a cost, a keyword line of its CardAst), `characteristic` (a printed characteristic,
 * ADR 0611) or `leader` (the card is a Leader, the provider of the Leader conditions, ADR 0613); the rule providers
 * belong to no card and are read from {@see OnePieceInteractionVocabulary::ruleProviders()} (ADR 0610). `$value` is
 * what is provided when it has one (the type `Elbaph`, the keyword `trigger`, `cost:3`). A form of the family
 * `opponent` is a thing the card does TO the opponent (ADR 0615).
 */
final readonly class OnePieceInteractionProvision
{
    public const string TEXT = 'text';
    public const string CHARACTERISTIC = 'characteristic';
    public const string LEADER = 'leader';

    public function __construct(
        public string $form,
        public string $by,
        public ?string $value,
        public string $printed,
        public string $effect = '',
    ) {
    }
}
