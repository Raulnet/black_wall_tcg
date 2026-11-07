<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Exception;

use App\Plugin\Riftbound\Game\AwaitingKind;
use RuntimeException;

/**
 * **Une réponse déclarée que le moteur n'offre pas** — levée par une politique déclarée (fiche 2.5,
 * guideline §9.1) quand l'identifiant que la déclaration donne pour la prochaine question de ce genre
 * n'est pas dans l'offre de la vue. Rien n'est remplacé par une action voisine ni approché : le scénario
 * se corrige, et le message dit ce qu'il fallait choisir parmi.
 *
 * `$kind` nomme le genre d'attente, `$declared` l'identifiant déclaré, `$offered` l'offre telle que la vue
 * la portait, dans son ordre.
 */
final class DeclaredAnswerNotOffered extends RuntimeException
{
    /**
     * @param list<string> $offered
     */
    private function __construct(
        string $message,
        public readonly AwaitingKind $kind,
        public readonly string $declared,
        public readonly array $offered,
    ) {
        parent::__construct($message);
    }

    /**
     * @param list<string> $offered les identifiants que la vue offrait
     */
    public static function for(AwaitingKind $kind, string $declared, array $offered): self
    {
        return new self(sprintf(
            'Declared answer "%s" for awaiting kind "%s" is not offered: the offer is [%s].',
            $declared,
            $kind->value,
            implode(', ', $offered),
        ), $kind, $declared, $offered);
    }
}
