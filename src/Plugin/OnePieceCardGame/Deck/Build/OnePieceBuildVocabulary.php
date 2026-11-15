<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build;

use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Query\OnePieceCardVocabulary;
use App\Plugin\OnePieceCardGame\Query\OnePieceKeywordDictionary;

/**
 * The two closed lists the builder's catalogue offers as selectors — one-piece E2/5.2.1, specification §3: the Sets of
 * the game and the keywords of the dictionary. The screen makes two drop-down lists of them and computes neither.
 *
 * - **The Sets** are those of `/cards`' selector, read by {@see OnePieceCardVocabulary::sets()} and kept in its order
 *   (`OnePieceSetOrder`: by family, then by number) — composed, not rewritten, so both screens list the same Sets in
 *   the same order with the same label. Its per-Set count is not served: it counts printings, the builder shows numbers.
 * - **The keywords** are `Resources/Dictionary/keywords.json`, in its order (chapter 10's): the id `keyword` accepts,
 *   the French printed form (the reference locale, ADR 0180) and the English one when the dictionary records it.
 *
 * **Read through {@see OnePieceKeywordDictionary}** (5.1.4): the dictionary keeps the English form since then, so the
 * file has one reader for the screens; the shape served (`{id, printed, english|null}`) and the order are unchanged.
 */
final readonly class OnePieceBuildVocabulary
{
    public function __construct(
        private OnePieceCardVocabulary $vocabulary,
        private OnePieceKeywordDictionary $dictionary,
    ) {
    }

    /**
     * @return array{
     *     sets: list<array{id: string, label: string}>,
     *     keywords: list<array{id: string, printed: string, english: ?string}>
     * }
     */
    public function of(Game $game): array
    {
        return [
            'sets' => array_map(
                static fn (array $set): array => ['id' => $set['value'], 'label' => $set['label']],
                $this->vocabulary->sets((int) $game->getId()),
            ),
            'keywords' => $this->keywords(),
        ];
    }

    /** @return list<array{id: string, printed: string, english: ?string}> */
    private function keywords(): array
    {
        $keywords = [];
        foreach ($this->dictionary->entries() as $id => $entry) {
            $keywords[] = ['id' => $id, 'printed' => $entry['printed'], 'english' => $entry['english']];
        }

        return $keywords;
    }
}
