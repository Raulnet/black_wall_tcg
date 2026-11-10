<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Chain;

use App\Plugin\Riftbound\Game\Decision\Chain\CardLookup;

/**
 * Un {@see CardLookup} **déclaré** (E3/2.12) : la carte de chaque instance, les runes et la cible de chaque action,
 * écrites par le test. L'implémentation réelle lit la copie de l'arbitre (3.6).
 */
final readonly class DeclaredCardLookup implements CardLookup
{
    /**
     * @param array<string, string>       $cards   instance → carte imprimée
     * @param array<string, list<string>> $paid    action → jetons de runes payées
     * @param array<string, string>       $targets action → ce qu'elle désigne hors d'un lieu
     */
    public function __construct(
        private array $cards,
        private array $paid = [],
        private array $targets = [],
    ) {
    }

    public function printedCardOf(string $instanceId): ?string
    {
        return $this->cards[$instanceId] ?? null;
    }

    public function paidRunesOf(string $actionId): array
    {
        return $this->paid[$actionId] ?? [];
    }

    public function targetOf(string $actionId): ?string
    {
        return $this->targets[$actionId] ?? null;
    }
}
