<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Belief;

/**
 * **Le comptage des cartes adverses vues** — la case `seen_cards_count` du niveau 2 (guideline §2.2) : par siège
 * adverse, carte → nombre vu et première zone. Un objet porté, que `SeenCardsCounter` (task 2.13) remplira ;
 * aucun nombre n'y est calculé.
 *
 * Une carte jamais vue n'a pas de ligne, et {@see self::count()} rend `0` pour elle : « vue zéro fois » est une
 * réponse du comptage. Un siège absent, lui, est refusé — il n'a pas été compté.
 */
final readonly class SeenCards
{
    /** @var array<int, array<string, SeenCard>> */
    private array $seats;

    /**
     * @param array<int, list<SeenCard>> $seats par index de siège adverse
     */
    public function __construct(array $seats)
    {
        $indexed = [];
        foreach ($seats as $seat => $cards) {
            $indexed[$seat] = [];
            foreach ($cards as $card) {
                if (isset($indexed[$seat][$card->cardId])) {
                    throw new \InvalidArgumentException(sprintf(
                        'Card "%s" is counted twice for seat %d.',
                        $card->cardId,
                        $seat,
                    ));
                }
                $indexed[$seat][$card->cardId] = $card;
            }
        }
        $this->seats = $indexed;
    }

    /** @return list<SeenCard> */
    public function of(int $seat): array
    {
        return array_values($this->seatCards($seat));
    }

    public function count(int $seat, string $cardId): int
    {
        $cards = $this->seatCards($seat);

        return isset($cards[$cardId]) ? $cards[$cardId]->count : 0;
    }

    /** @return list<int> */
    public function seatIndexes(): array
    {
        return array_keys($this->seats);
    }

    /** @return array<string, SeenCard> */
    private function seatCards(int $seat): array
    {
        return $this->seats[$seat] ?? throw new \OutOfBoundsException(sprintf('Seat %d was not counted.', $seat));
    }
}
