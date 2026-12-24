<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

/**
 * Which engine plays the Cyberpunk sessions while both exist — cyberpunk E12/4.1, ⚖️ E12-c.
 *
 * <a id="le-reglage"></a>
 * **The environment variable `CYBERPUNK_SESSION_ENGINE`**, `php` or `rust`, `rust` by default since E12/5.1 (`.env`,
 * `config/services.yaml`); any other value is refused by the container when the setting is first read. It is read at
 * each request and stored nowhere: both engines write the same states and the same lines, so a session started under
 * one goes on under the other.
 *
 * <a id="une-partie-declaree"></a>
 * **A session without a seed follows the setting too** (E12/4.4): the Rust engine is sent its declaration.
 */
enum CyberpunkSessionMotor: string
{
    case Php = 'php';
    case Rust = 'rust';

    /** Whether the Rust engine plays the sessions, with a seed or declared. */
    public function isRust(): bool
    {
        return self::Rust === $this;
    }
}
