<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Exception;

use RuntimeException;

/**
 * **Une opération aléatoire que le scénario ne déclare pas** — levée par
 * {@see \App\Plugin\Riftbound\Game\Random\DeclaredRandomOperations} plutôt qu'un repli sur une graine
 * (fiche 2.4, guideline §9.1). `$operation` est le nom qualifié demandé (`shuffle:main_deck:0`),
 * `$occurrence` le rang de cette demande sous ce nom, compté depuis zéro.
 */
final class NoDeclaredOrder extends RuntimeException
{
    private function __construct(string $message, public readonly string $operation, public readonly int $occurrence)
    {
        parent::__construct($message);
    }

    /** @param 'order'|'pick' $kind */
    public static function for(string $operation, string $kind): self
    {
        return new self(sprintf(
            'No declared %s for random operation "%s": a declared game never falls back on a seed.',
            $kind,
            $operation,
        ), $operation, 0);
    }

    /**
     * Le schéma du scénario (1.10) déclare UNE réponse par nom d'opération qualifié : une seconde
     * occurrence du même nom n'y a pas de clef, et aucune convention n'est inventée ici.
     */
    public static function secondOccurrence(string $operation, int $occurrence): self
    {
        return new self(sprintf(
            'Random operation "%s" is requested for time #%d: a scenario declares only its first'
            .' occurrence, a further occurrence of the same operation is not declarable yet.',
            $operation,
            $occurrence + 1,
        ), $operation, $occurrence);
    }
}
