<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Exception;

use App\Plugin\Riftbound\Game\AwaitingKind;
use RuntimeException;

/**
 * **Une question que la déclaration ne répond pas** — levée par
 * {@see \App\Plugin\Riftbound\Game\Decision\Declared\DeclaredAnswers::next()} plutôt qu'une réponse
 * inventée (fiche 1.9, guideline §9.1). `$kind` nomme le genre d'attente, `$rank` le rang de la question
 * dans ce genre, compté depuis zéro : la `$rank + 1`-ième fois que ce genre est demandé.
 */
final class NoDeclaredAnswer extends RuntimeException
{
    private function __construct(string $message, public readonly AwaitingKind $kind, public readonly int $rank)
    {
        parent::__construct($message);
    }

    public static function for(AwaitingKind $kind, int $rank): self
    {
        return new self(sprintf(
            'No declared answer for awaiting kind "%s" at rank %d: %d declared, question #%d is unanswered.',
            $kind->value,
            $rank,
            $rank,
            $rank + 1,
        ), $kind, $rank);
    }
}
