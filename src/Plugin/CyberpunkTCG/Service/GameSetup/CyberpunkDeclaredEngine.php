<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\SeatRequest;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * A declaration judged, and followed to a point, by the engine
 * [that plays the sessions](CyberpunkSessionMotor.php#le-reglage) — cyberpunk E12/4.4. The two give the same start, to the
 * byte.
 */
final readonly class CyberpunkDeclaredEngine
{
    public function __construct(
        private CyberpunkPhpDeclaredGame $php,
        private CyberpunkRustDeclaredGame $rust,
        #[Autowire(env: 'enum:' . CyberpunkSessionMotor::class . ':CYBERPUNK_SESSION_ENGINE')]
        private CyberpunkSessionMotor $motor,
    ) {
    }

    /**
     * The game from its origin, its declaration whole.
     *
     * @param array<int, SeatRequest> $seats
     * @param array<mixed>            $declaration as its author wrote it: only `rolls` is required
     */
    public function atOrigin(array $seats, array $declaration): CyberpunkDeclaredStart
    {
        return $this->motor->isRust()
            ? $this->rust->atOrigin($seats, $declaration)
            : $this->php->atOrigin($seats, $declaration);
    }

    /**
     * <a id="reprise-au-point"></a>
     * The game from a state it goes through: the declaration is followed from the origin, every seat answering what it
     * declares, a human's included, and the answers given before the point are taken off. A point the declaration does not
     * pass through is refused.
     *
     * @param array<int, SeatRequest> $seats
     * @param array<mixed>            $declaration
     */
    public function atPoint(array $seats, array $declaration, CyberpunkStatePayload $point): CyberpunkDeclaredStart
    {
        return $this->motor->isRust()
            ? $this->rust->atPoint($seats, $declaration, $point)
            : $this->php->atPoint($seats, $declaration, $point);
    }
}
