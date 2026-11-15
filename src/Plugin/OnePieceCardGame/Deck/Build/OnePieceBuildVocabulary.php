<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build;

use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Query\OnePieceCardVocabulary;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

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
 * **Why the file is read here and not through `OnePieceKeywordDictionary`**: that reader keeps the printed form and
 * the rule only, and the English form is not among them. Reading the same file once more, at construction, costs no
 * query and leaves the `/cards` reader as it is.
 */
final readonly class OnePieceBuildVocabulary
{
    /** @var list<array{id: string, printed: string, english: ?string}> */
    private array $keywords;

    public function __construct(
        private OnePieceCardVocabulary $vocabulary,
        #[Autowire('%kernel.project_dir%/src/Plugin/OnePieceCardGame/Resources/Dictionary/keywords.json')]
        string $dictionaryPath,
    ) {
        $raw = @file_get_contents($dictionaryPath);
        if ($raw === false) {
            throw new \RuntimeException("Could not read the keyword dictionary at {$dictionaryPath}");
        }
        $decoded = json_decode($raw, true, 512, \JSON_THROW_ON_ERROR);
        if (!\is_array($decoded) || !\is_array($decoded['keywords'] ?? null)) {
            throw new \RuntimeException("No keyword list in {$dictionaryPath}");
        }

        $keywords = [];
        foreach ($decoded['keywords'] as $entry) {
            $english = $entry['english']['printed'] ?? null;
            $keywords[] = [
                'id' => (string) $entry['id'],
                'printed' => (string) $entry['printed'],
                'english' => \is_string($english) && $english !== '' ? $english : null,
            ];
        }
        $this->keywords = $keywords;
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
            'keywords' => $this->keywords,
        ];
    }
}
