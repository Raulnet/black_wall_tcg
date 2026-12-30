<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboKey;

/**
 * What given cards open in the index of the plays (cyberpunk E18/2.4, `document/playbook/README.md#pool-approche`): the
 * pools they complete, and those they approach with the cards that are missing. Built once from an index
 * ({@see BookReader::index()}), then asked as often as needed: it reads no file.
 *
 * It ranks nothing and has no threshold, and a complete pool does not say that one of its plays can be played.
 *
 * @phpstan-import-type Index from PlayIndex
 * @phpstan-import-type IndexedPlay from PlayIndex
 *
 * @phpstan-type Complete array{cards: list<string>, plays: list<IndexedPlay>}
 * @phpstan-type Approached array{cards: list<string>, missing: non-empty-list<string>, plays: list<IndexedPlay>}
 */
final readonly class PlayPools
{
    /** @var array<string, list<int>> the ranks of the pools of a card */
    private array $ranks;

    /** @var list<Complete> */
    private array $pools;

    /** @param Index $index */
    public function __construct(array $index)
    {
        $this->pools = $index['pools'];
        $rank = array_flip(array_map(ComboKey::of(...), array_column($index['pools'], 'cards')));
        $ranks = [];
        foreach ($index['cards'] as ['card' => $card, 'pools' => $pools]) {
            $ranks[$card] = array_map(static fn (array $pool): int => $rank[ComboKey::of($pool)], $pools);
        }
        $this->ranks = $ranks;
    }

    /**
     * @param list<string> $cards those of a hand and of a board, or a single one; repeated or not, in any order. One
     *                            that is in no play opens nothing, and nothing says so
     *
     * @return array{complete: list<Complete>, approached: list<Approached>} both in the order of the index
     */
    public function of(array $cards): array
    {
        $ranks = [];
        foreach ($cards as $card) {
            $ranks += array_flip($this->ranks[$card] ?? []);
        }
        ksort($ranks);
        $complete = $approached = [];
        foreach (array_keys($ranks) as $rank) {
            $pool = $this->pools[$rank];
            $missing = array_values(array_diff($pool['cards'], $cards));
            if ([] === $missing) {
                $complete[] = $pool;
            } else {
                $approached[] = ['cards' => $pool['cards'], 'missing' => $missing, 'plays' => $pool['plays']];
            }
        }

        return ['complete' => $complete, 'approached' => $approached];
    }
}
