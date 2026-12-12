<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native;

use App\Core\Contract\NativeStateSerializerInterface;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Sérialise un GameState Cyberpunk en JSON compact pour le moteur natif.
 *
 * Le natif parse ce JSON en Board (board.h). Les clés correspondent
 * à {@see GameState::toArray()}.
 */
#[AutoconfigureTag('app.native_state_serializer')]
final class CyberpunkStateSerializer implements NativeStateSerializerInterface
{
    public function gameName(): string
    {
        return 'cyberpunk';
    }

    public function serialize(object $gameState): string
    {
        if (!$gameState instanceof GameState) {
            throw new \InvalidArgumentException('Attendu: ' . GameState::class);
        }
        $json = json_encode($gameState->toArray(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            throw new \RuntimeException('Impossible de sérialiser le GameState.');
        }
        return $json;
    }
}
