<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Exception;

use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use RuntimeException;

/**
 * **Un ensemble de cases qui ne tient pas** — refusé à la construction de
 * {@see \App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes}, en nommant ce qui le rend invalide.
 *
 * Trois refus, et chacun dit sa matière : une case cochée sans une case qu'elle requiert (la case ET la
 * dépendance), `full_state` coché pour une partie (guideline §2.2, « *jamais cochable en partie* »), un
 * identifiant que le vocabulaire ne connaît pas. `$box` et `$dependency` restent `null` quand le refus ne les
 * a pas, et `$id` porte l'identifiant inconnu tel qu'il est arrivé.
 */
final class InformationBoxesException extends RuntimeException
{
    private function __construct(
        string $message,
        public readonly ?InformationBox $box = null,
        public readonly ?InformationBox $dependency = null,
        public readonly ?string $id = null,
    ) {
        parent::__construct($message);
    }

    public static function missingDependency(InformationBox $box, InformationBox $dependency): self
    {
        return new self(
            sprintf('Information box "%s" requires "%s", which is not checked.', $box->value, $dependency->value),
            $box,
            $dependency,
        );
    }

    public static function notCheckableInPlay(InformationBox $box): self
    {
        return new self(
            sprintf('Information box "%s" is never checkable in play (guideline §2.2).', $box->value),
            $box,
        );
    }

    public static function unknownId(string $id): self
    {
        return new self(sprintf('Unknown information box "%s".', $id), id: $id);
    }
}
