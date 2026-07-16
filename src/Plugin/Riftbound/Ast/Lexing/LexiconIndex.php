<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Lexing;

/**
 * Loads Lexicon.json into a phrase -> (canonical, type) map for maximal-munch
 * matching. Multi-word aliases (e.g. "at least", "until end of turn", "as long
 * as") are stored under their full lowercased phrase, keyed the same way as
 * single-word aliases - the Lexer tries the longest possible word window first.
 *
 * NUMBER is skipped here deliberately: it is defined by a regex pattern in
 * Lexicon.json, not an alias list, and is handled separately by Lexer.
 */
final class LexiconIndex
{
    /** @var array<string, array{canonical: string, type: string}> */
    private readonly array $aliasMap;

    private readonly int $maxAliasWordCount;

    public function __construct(string $lexiconPath)
    {
        $raw = file_get_contents($lexiconPath);
        if ($raw === false) {
            throw new \RuntimeException("Cannot read Lexicon at {$lexiconPath}");
        }

        /** @var array{tokens?: list<array{type: string, canonical: string, aliases: list<string>, pattern: ?string}>} $decoded */
        $decoded = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);

        $map = [];
        $maxWords = 1;

        foreach ($decoded['tokens'] ?? [] as $tokenDef) {
            if (($tokenDef['pattern'] ?? null) !== null) {
                continue; // e.g. NUMBER - matched by regex in Lexer, not by alias
            }

            foreach ($tokenDef['aliases'] ?? [] as $alias) {
                $key = mb_strtolower(trim($alias));
                if ($key === '') {
                    continue;
                }
                $map[$key] = ['canonical' => $tokenDef['canonical'], 'type' => $tokenDef['type']];
                $wordCount = substr_count($key, ' ') + 1;
                $maxWords = max($maxWords, $wordCount);
            }
        }

        $this->aliasMap = $map;
        $this->maxAliasWordCount = $maxWords;
    }

    /**
     * @return array{canonical: string, type: string}|null
     */
    public function lookup(string $lowercasedPhrase): ?array
    {
        return $this->aliasMap[$lowercasedPhrase] ?? null;
    }

    public function maxAliasWordCount(): int
    {
        return $this->maxAliasWordCount;
    }
}
