<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build;

/**
 * A write to a One Piece deck that {@see OnePieceDeckMutator} refused — one-piece E2/3.4.
 *
 * It carries its reason as a closed code ({@see OnePieceDeckMutationRefusal}) and, when the refusal is about a card, the
 * card number it was asked for. Nothing has been written when it is thrown.
 */
final class OnePieceDeckMutationRefused extends \DomainException
{
    public function __construct(
        public readonly OnePieceDeckMutationRefusal $reason,
        string $message,
        public readonly ?string $cardNumber = null,
    ) {
        parent::__construct($message);
    }
}
