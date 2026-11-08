<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Exception;

use RuntimeException;

/**
 * **Un siège de session sans deck** — refusé par
 * {@see \App\Plugin\Riftbound\Service\GameSetup\PlayGameContextFactory} plutôt que lu comme une decklist vide.
 *
 * `game_session_seats.deck_id` est `ON DELETE SET NULL` (`.agent/database.md`) : une partie survit au deck qui l'a
 * montée, mais sa decklist ne se reconstruit plus. Une composition vide dirait « ce siège joue zéro carte », ce
 * qu'aucune partie n'a jamais joué ; le refus nomme la position et la session.
 */
final class SeatWithoutDeck extends RuntimeException
{
    private function __construct(string $message, public readonly int $position, public readonly ?int $sessionId)
    {
        parent::__construct($message);
    }

    public static function at(int $position, ?int $sessionId): self
    {
        return new self(
            sprintf('Seat %d of session %s has no deck: its decklist cannot be rebuilt.', $position, $sessionId ?? '?'),
            $position,
            $sessionId,
        );
    }
}
