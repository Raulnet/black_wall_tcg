<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build;

/**
 * What the catalogue's implicit rules hide, counted and said — one-piece E2/3.3, specification §3: « Ce que le
 * filtre cache est compté et écrit » (a list shortened without saying so reads as exhaustive).
 *
 * Two disjoint counts, both taken UNDER the explicit criteria the reader chose (search, colour, cost…), so they say
 * how many more entries undoing an implicit rule would reveal:
 *
 * - `byCategory` — without a Leader, every entry that is not a Leader (specification §2); with one, the Leaders and
 *   DON!! (5.1.2.1: a deck is made of Characters, Events and Stages); while a deck that has one picks another
 *   (`pick=leader`, E2/5.2.1, `$replacingLeader`), every entry that is not a Leader, without « choose one first »;
 * - `byLeaderColours` — with a Leader and « couleurs du Leader seulement » on, the deck cards none of whose colours
 *   is the Leader's (5.1.2.2). Zero otherwise.
 */
final readonly class OnePieceBuildHidden
{
    public function __construct(
        public int $byCategory,
        public int $byLeaderColours,
        public bool $hasLeader,
        public bool $replacingLeader = false,
    ) {
    }

    public function total(): int
    {
        return $this->byCategory + $this->byLeaderColours;
    }

    /**
     * « 2 007 cartes cachées : hors des couleurs du Leader, ou pas des cartes de deck », or `null` when nothing is.
     */
    public function label(): ?string
    {
        $total = $this->total();
        if ($total === 0) {
            return null;
        }
        $reasons = array_column(array_filter($this->reasons(), static fn (array $r): bool => $r['count'] > 0), 'label');

        return sprintf(
            '%s %s : %s',
            number_format($total, 0, ',', "\u{202F}"),
            $total === 1 ? 'carte cachée' : 'cartes cachées',
            implode(', ou ', $reasons),
        );
    }

    /**
     * @return array{
     *     total: int, byCategory: int, byLeaderColours: int, label: ?string,
     *     reasons: list<array{reason: string, count: int, label: string, rule: string}>
     * }
     */
    public function toArray(): array
    {
        return [
            'total' => $this->total(),
            'byCategory' => $this->byCategory,
            'byLeaderColours' => $this->byLeaderColours,
            'label' => $this->label(),
            'reasons' => $this->reasons(),
        ];
    }

    /** @return list<array{reason: string, count: int, label: string, rule: string}> colours first, as §3 writes it */
    private function reasons(): array
    {
        if (!$this->hasLeader) {
            return [[
                'reason' => 'category',
                'count' => $this->byCategory,
                'label' => $this->replacingLeader ? 'pas des Leaders' : 'pas des Leaders — posez d\'abord un Leader',
                'rule' => '5.1.2.2',
            ]];
        }

        return [
            [
                'reason' => 'leaderColours',
                'count' => $this->byLeaderColours,
                'label' => 'hors des couleurs du Leader',
                'rule' => '5.1.2.2',
            ],
            [
                'reason' => 'category',
                'count' => $this->byCategory,
                'label' => 'pas des cartes de deck',
                'rule' => '5.1.2.1',
            ],
        ];
    }
}
