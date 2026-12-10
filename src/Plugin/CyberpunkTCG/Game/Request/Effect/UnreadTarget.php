<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Effect;

/**
 * A form of target the candidates' reader does not read yet — cyberpunk E8/1.8: it names the card, the line, the
 * place and what is not read, rather than answering « no candidate », which would be 10.7 said in silence.
 */
final class UnreadTarget extends \LogicException
{
    public static function of(Asked $asked, string $role, string $what): self
    {
        return new self(sprintf(
            'The target `%s` of %s (line %d, %s) is not read yet: %s.',
            $role,
            $asked->effect->source->card,
            $asked->effect->line,
            $asked->next,
            $what,
        ));
    }
}
