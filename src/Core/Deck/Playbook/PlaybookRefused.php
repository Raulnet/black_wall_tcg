<?php

declare(strict_types=1);

namespace App\Core\Deck\Playbook;

/** Le livre d'un jeu ne répond pas, et son plugin dit pourquoi. */
final class PlaybookRefused extends \RuntimeException
{
    /** @param list<array<string, string>> $violations les lignes refusées, quand il y en a */
    public function __construct(
        public readonly PlaybookRefusal $refusal,
        string $message,
        ?\Throwable $previous = null,
        public readonly array $violations = [],
    ) {
        parent::__construct($message, previous: $previous);
    }
}
