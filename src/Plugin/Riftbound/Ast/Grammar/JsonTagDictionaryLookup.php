<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

final class JsonTagDictionaryLookup implements TagIdLookupInterface
{
    /** @var array<string, string> lowercased tag -> printed-case tag */
    private readonly array $properCaseByLowercased;

    public function __construct(string $dictionaryPath)
    {
        $raw = file_get_contents($dictionaryPath);
        if ($raw === false) {
            throw new \RuntimeException("Could not read tag dictionary at {$dictionaryPath}");
        }
        $decoded = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);

        $map = [];
        foreach ($decoded['tags'] as $tag) {
            $map[mb_strtolower($tag)] = $tag;
        }
        $this->properCaseByLowercased = $map;
    }

    public function lookupTag(string $lowercasedSingular): ?string
    {
        return $this->properCaseByLowercased[$lowercasedSingular] ?? null;
    }
}
