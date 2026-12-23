<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\Native;

use App\Core\Session\Entity\GameSession;
use App\Plugin\CyberpunkTCG\Game\Declared\Declaration;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSessionDeclarations;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * The declaration of ONE game held in memory — cyberpunk E12/1.3
 * ([`NativeViewGame`](NativeViewGame.php#la-partie-en-memoire)); its origin is its rank 0, so none is kept beside it.
 */
#[Exclude]
final readonly class MemoryDeclarations implements CyberpunkSessionDeclarations
{
    /** @param Declaration|null $declaration `null` for a game with a seed */
    public function __construct(private ?Declaration $declaration)
    {
    }

    public function declarationOf(GameSession $session): ?Declaration
    {
        return $this->declaration;
    }

    public function originOf(GameSession $session): ?GameState
    {
        return null;
    }
}
