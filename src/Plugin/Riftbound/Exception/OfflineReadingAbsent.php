<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Exception;

use RuntimeException;

/**
 * **Une lecture précalculée demandée au contexte de jeu qui ne la porte pas** — levée par
 * {@see \App\Plugin\Riftbound\Game\Decision\Context\PlayGameContext} (task E3/1.4) pour l'index du deck, le Playbook
 * ou la classification, plutôt qu'un `null` qui se confondrait avec « ce deck n'a aucun usage » ou « cette carte
 * n'est pas classée ». C'est la discipline d'{@see InformationNotChecked} : l'absence est une réponse qu'on demande
 * avant de lire (`hasDeckIndex()`, `hasPlaybook()`, `hasClassification()`), jamais une valeur. `$reading` la nomme.
 */
final class OfflineReadingAbsent extends RuntimeException
{
    public const DECK_INDEX = 'deck_index';

    public const PLAYBOOK = 'playbook';

    public const CLASSIFICATION = 'classification';

    private function __construct(string $message, public readonly string $reading)
    {
        parent::__construct($message);
    }

    /** @param self::DECK_INDEX|self::PLAYBOOK|self::CLASSIFICATION $reading */
    public static function reading(string $reading): self
    {
        return new self(
            sprintf('The play context carries no "%s": ask has…() before reading it.', $reading),
            $reading,
        );
    }
}
