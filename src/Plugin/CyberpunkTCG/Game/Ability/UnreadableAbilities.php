<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Ability;

/**
 * A card whose CardAst the engine cannot read — cyberpunk E8/1.6: no artifact, an artifact of an unknown schema, or a
 * value outside the closed vocabularies. The message names the card and what is wrong; the engine never recompiles.
 */
final class UnreadableAbilities extends \RuntimeException
{
    public static function of(string $card, string $why): self
    {
        return new self(sprintf('The CardAst of the card %s cannot be read: %s.', $card, $why));
    }
}
