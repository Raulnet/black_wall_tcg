<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native;

use App\Core\Simulation\Native\NativeGameEngineUnavailable;

/**
 * The Rust service (`engine`, cyberpunk E11/1.5) cannot be used: it does not answer, or answers outside its contract
 * (`native/core/CONTRACT.md`) — its `/health` unreadable, a contract or a content version this client does not speak,
 * no engine for `cyberpunk_tcg`. It is the `NativeGameEngineUnavailable` of the Core contract: whoever asks through the
 * Core catches that one.
 *
 * <a id="ce-qui-est-ecrit"></a>
 * **The message says nothing of what is written**: only its caller knows. A session asks every question of a move before
 * writing it, but reads the rank once it is written — a service that falls in between leaves that rank stored
 * ([a failure](../Service/GameSetup/CyberpunkRustEngine.php#ce-qui-leve)).
 */
final class NativeEngineUnavailable extends NativeGameEngineUnavailable
{
    public static function unreachable(string $url, string $why): self
    {
        return new self(sprintf(
            'Le service Rust ne répond pas à %s (%s). Démarrez-le par `docker compose up -d engine` (ou `make start`).',
            $url,
            $why,
        ));
    }

    /** It took the request and said nothing in time: it may still be working on it, and starting it is no answer. */
    public static function silent(string $url, float $seconds): self
    {
        return new self(sprintf(
            'Le service Rust de %s n\'a pas répondu en %s s : il travaille peut-être encore '
            . '(`docker compose logs engine`).',
            $url,
            $seconds,
        ));
    }

    public static function outOfContract(string $url, string $why): self
    {
        return new self(sprintf('Le service Rust de %s est hors contrat : %s.', $url, $why));
    }
}
