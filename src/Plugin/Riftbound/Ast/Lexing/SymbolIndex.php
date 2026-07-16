<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Lexing;

/**
 * Resolves ":rb_xxx:" tokens against SymbolDictionary.json: first the exact
 * "symbols" list (e.g. ":rb_might:", ":rb_exhaust:", ":rb_rune_fury:"), then the
 * regex-based "patterns" list (e.g. ":rb_energy_N:" for any N).
 */
final class SymbolIndex
{
    /** @var array<string, string> exact token -> symbolId */
    private readonly array $exactTokens;

    /** @var list<array{regex: string, symbolId: string, valueGroup: int}> */
    private readonly array $patterns;

    public function __construct(string $symbolDictionaryPath)
    {
        $raw = file_get_contents($symbolDictionaryPath);
        if ($raw === false) {
            throw new \RuntimeException("Cannot read SymbolDictionary at {$symbolDictionaryPath}");
        }

        /** @var array{
         *   symbols?: list<array{token: string, symbolId: string}>,
         *   patterns?: list<array{regularExpression: string, symbolId: string, valueGroup: int}>
         * } $decoded
         */
        $decoded = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);

        $exact = [];
        foreach ($decoded['symbols'] ?? [] as $symbol) {
            $exact[$symbol['token']] = $symbol['symbolId'];
        }
        $this->exactTokens = $exact;

        $patterns = [];
        foreach ($decoded['patterns'] ?? [] as $pattern) {
            $patterns[] = [
                'regex' => '/' . str_replace('/', '\/', $pattern['regularExpression']) . '/',
                'symbolId' => $pattern['symbolId'],
                'valueGroup' => $pattern['valueGroup'],
            ];
        }
        $this->patterns = $patterns;
    }

    /**
     * @return array{symbolId: string, value: ?int}|null null if the token does not
     *     match anything known - the Lexer should raise a diagnostic in that case,
     *     since an unresolvable ":rb_xxx:" token means the game added a symbol
     *     SymbolDictionary.json does not know about yet.
     */
    public function resolve(string $token): ?array
    {
        if (isset($this->exactTokens[$token])) {
            return ['symbolId' => $this->exactTokens[$token], 'value' => null];
        }

        foreach ($this->patterns as $pattern) {
            if (preg_match($pattern['regex'], $token, $m) === 1) {
                return [
                    'symbolId' => $pattern['symbolId'],
                    'value' => isset($m[$pattern['valueGroup']]) ? (int) $m[$pattern['valueGroup']] : null,
                ];
            }
        }

        return null;
    }
}
