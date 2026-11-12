<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\Playbook;

use App\Plugin\Riftbound\Service\Playbook\DeckCardSource;

/**
 * Une liste de deck **déclarée** (task E3/5.2) : les identifiants qu'une fixture écrit, sans base. `null` est la
 * réponse « aucun deck en base ne porte ce slug » de {@see DeckCardSource}.
 */
final readonly class DeclaredDeckCardSource implements DeckCardSource
{
    /** @param list<string>|null $cards */
    public function __construct(private ?array $cards)
    {
    }

    public function cardIdsOf(string $slug): ?array
    {
        return $this->cards;
    }
}
