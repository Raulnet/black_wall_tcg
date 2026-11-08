<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Belief;

use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **Le relevé d'où {@see SeenCards} se lit** — par carte adverse, la première zone et les **instances** vues. C'est
 * ce que `SeenCardsCounter` accumule pas à pas (task 3.8) : `SeenCards` ne garde que le nombre, et un nombre ne
 * s'étend pas — revoir au pas suivant une instance déjà comptée ne doit rien ajouter (`SeenCardsCounter.php#copies`),
 * ce que seul l'ensemble des instances permet de savoir sans relire l'historique.
 *
 * Porté par la Connaissance quand `seen_cards_count` est cochée ({@see BeliefTrail}), jamais sérialisé : des
 * identifiants que le masque a déjà servis, rien de plus.
 */
final readonly class SeenTally
{
    /**
     * @param array<string, array{zone: ZoneId, instances: array<string, true>}> $cards carte → première zone, instances
     */
    public function __construct(
        public int $opponentSeat,
        private array $cards = [],
    ) {
    }

    /** @return array<string, array{zone: ZoneId, instances: array<string, true>}> */
    public function cards(): array
    {
        return $this->cards;
    }

    /** Le compte que la case `seen_cards_count` porte : une ligne par carte, dans l'ordre de première vue. */
    public function seenCards(): SeenCards
    {
        $cards = [];
        foreach ($this->cards as $cardId => $entry) {
            $cards[] = new SeenCard((string) $cardId, \count($entry['instances']), $entry['zone']);
        }

        return new SeenCards([$this->opponentSeat => $cards]);
    }
}
