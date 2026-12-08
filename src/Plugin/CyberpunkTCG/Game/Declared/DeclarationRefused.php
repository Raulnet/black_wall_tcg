<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Declared;

/**
 * A declaration that cannot be the declaration of this game — cyberpunk E8/2.4: a key it does not know, a throw of
 * the d20 that cannot be (7.5.1, ADR 0670), a card the list does not have, more copies of a card than the list holds, a
 * card named twice, or a declaration given to a game with a seed (ADR 0665). It says WHERE (`$where`, the key of the
 * declaration) and WHY; the declaration is wrong, never the game.
 */
final class DeclarationRefused extends \InvalidArgumentException
{
    public function __construct(public readonly string $where, string $why)
    {
        parent::__construct(sprintf('Declaration refused at "%s": %s', $where, $why));
    }
}
