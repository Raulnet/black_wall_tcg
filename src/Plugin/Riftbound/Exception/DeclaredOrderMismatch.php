<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Exception;

use RuntimeException;

/**
 * **Une déclaration qui ne correspond pas à ce que le moteur demande** — levée par
 * {@see \App\Plugin\Riftbound\Game\Random\DeclaredRandomOperations} (fiche 2.4) : un ordre déclaré
 * qui ne contient pas EXACTEMENT les cartes reçues, multiplicité comprise, une carte reçue sans code
 * connu, ou un index déclaré hors des possibilités offertes. Rien n'est complété ni tronqué : le
 * scénario se corrige.
 */
final class DeclaredOrderMismatch extends RuntimeException
{
    /**
     * @param list<string> $missing les codes reçus que l'ordre déclaré ne place pas, une entrée par copie
     * @param list<string> $extra   les codes déclarés qu'aucune carte reçue ne porte, une entrée par copie
     */
    private function __construct(
        string $message,
        public readonly string $operation,
        public readonly array $missing = [],
        public readonly array $extra = [],
    ) {
        parent::__construct($message);
    }

    /**
     * @param list<string> $missing
     * @param list<string> $extra
     */
    public static function forCards(string $operation, array $missing, array $extra): self
    {
        return new self(sprintf(
            'Declared order for "%s" does not hold exactly the cards received: missing [%s], extra [%s].',
            $operation,
            implode(', ', $missing),
            implode(', ', $extra),
        ), $operation, $missing, $extra);
    }

    public static function forIndex(string $operation, int $index, int $count): self
    {
        return new self(sprintf(
            'Declared pick %d for "%s" is outside [0, %d]: %d possibilities offered.',
            $index,
            $operation,
            $count - 1,
            $count,
        ), $operation);
    }

    public static function uncodedCard(string $operation, string $instanceId, string $cardId): self
    {
        return new self(sprintf(
            'Card instance "%s" (card "%s") received by "%s" has no known code:'
            .' a declared order names cards by code.',
            $instanceId,
            $cardId,
            $operation,
        ), $operation);
    }
}
