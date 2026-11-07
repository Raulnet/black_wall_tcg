<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Exception;

use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use RuntimeException;

/**
 * **Une information lue sans que sa case soit cochée** — levée par
 * {@see \App\Plugin\Riftbound\Game\Decision\Context\PlayGameContext} plutôt qu'un `null` qui se confondrait
 * avec « l'adversaire n'a pas de deck » (⚖️ n°3 de la task A, fiche 1.6). `$box` nomme la case manquante.
 */
final class InformationNotChecked extends RuntimeException
{
    private function __construct(string $message, public readonly InformationBox $box)
    {
        parent::__construct($message);
    }

    public static function box(InformationBox $box): self
    {
        return new self(sprintf('Information box "%s" is not checked: it cannot be read.', $box->value), $box);
    }
}
