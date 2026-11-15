<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Query;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * The closed keyword dictionary (`Resources/Dictionary/keywords.json`, one-piece E1/1.3) as the card browser needs
 * it: the ids that `keyword[]` accepts, and what each prints and where the rules define it — one-piece E1/2.4.
 *
 * **Why a reader of its own and not the extractor's**: `OnePieceKeywordExtractor` decodes the same file in its
 * constructor but keeps only compiled patterns, and exposes no id. This class is that same read (a path in, the file
 * decoded once at construction), kept outside {@see OnePieceCardFilter} so that the filter stays pure — the
 * catalogue (3.2) injects this and hands `ids()` to `OnePieceCardFilter::fromQuery()`, and reads `entries()` for its
 * labels.
 *
 * An unreadable dictionary throws at construction: that is a broken deployment, not user input.
 */
final readonly class OnePieceKeywordDictionary
{
    /** @var array<string, array{printed: string, rule: string}> */
    private array $entries;

    public function __construct(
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

        $entries = [];
        foreach ($decoded['keywords'] as $entry) {
            $entries[(string) $entry['id']] = [
                'printed' => (string) $entry['printed'],
                'rule' => (string) $entry['rule'],
            ];
        }
        $this->entries = $entries;
    }

    /**
     * The ids, in the dictionary's order (chapter 10's).
     *
     * @return list<string>
     */
    public function ids(): array
    {
        return array_keys($this->entries);
    }

    /**
     * Id => its printed form and its rule number, in the dictionary's order.
     *
     * @return array<string, array{printed: string, rule: string}>
     */
    public function entries(): array
    {
        return $this->entries;
    }
}
