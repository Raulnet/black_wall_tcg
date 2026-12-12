<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native;

use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * Sérialise un GameState Cyberpunk en JSON compact pour le moteur natif.
 *
 * Le natif parse ce JSON en {@see \App\...\Board} (board.h). Les clés correspondent
 * à {@see GameState::toArray()}.
 */
final class CyberpunkStateSerializer
{
    public function serialize(GameState $state): string
    {
        $json = json_encode($state->toArray(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            throw new \RuntimeException('Impossible de sérialiser le GameState.');
        }
        return $json;
    }
}
