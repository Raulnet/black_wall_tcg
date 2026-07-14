<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Segmentation;

/**
 * Backs KeywordIdLookupInterface with the real KeywordDictionary.json (22 ids,
 * verified 1:1 against rules 805-826 - see PROJECT_GUIDELINES.md §4.1).
 */
final class JsonKeywordDictionaryLookup implements KeywordIdLookupInterface
{
    /** @var array<string, true> */
    private readonly array $ids;

    public function __construct(string $keywordDictionaryPath)
    {
        $raw = file_get_contents($keywordDictionaryPath);
        if ($raw === false) {
            throw new \RuntimeException("Cannot read KeywordDictionary at {$keywordDictionaryPath}");
        }

        /** @var array{keywords?: list<array{id?: string}>} $decoded */
        $decoded = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);

        $ids = [];
        foreach ($decoded['keywords'] ?? [] as $keyword) {
            if (isset($keyword['id'])) {
                $ids[$keyword['id']] = true;
            }
        }

        $this->ids = $ids;
    }

    public function isKnownKeywordId(string $normalizedTerm): bool
    {
        return isset($this->ids[$normalizedTerm]);
    }
}
