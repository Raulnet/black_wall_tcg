<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

/**
 * **What the assembler compiles of one card number** (one-piece E4/3.1): the language its sections are printed in and
 * its two sections — the card text and the `[Trigger]` text, `null` when the card prints none (2.8.5). For the
 * reference language this is the card's English face (`english.text`, `english.triggerText`, ADR 0208), read the same
 * way for every number whatever its printings (ADR 0206): a number has one face, never one per printing.
 */
final readonly class CardFace
{
    public function __construct(
        public string $language,
        public ?string $text,
        public ?string $triggerText,
    ) {
    }
}
