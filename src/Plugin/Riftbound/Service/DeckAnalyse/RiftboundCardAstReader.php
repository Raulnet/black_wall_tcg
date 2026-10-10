<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckAnalyse;

use App\Plugin\Riftbound\Game\DeclaredTokenCharacteristics;

/**
 * Reads the generated `Resources/Knowledge/CardAst/{cardId}.json` artifacts.
 *
 * The AST is the only deterministic source for what a card *does* — the rules text is
 * prose, and matching it with a regex is exactly what `src/Plugin/Riftbound/document/deck-analyse/usage-bound.md#corpus` warns
 * against (that approach missed two recursion cards out of eight).
 *
 * The directory is injected rather than derived so tests can point at a fixture tree; the
 * production path is wired in `config/services.yaml`.
 *
 * A missing file is not an error: the corpus and the generated artifacts can drift, and
 * the caller decides what an unknown card means (here: no keyword, no recursion, and an
 * `astAvailable: false` marker in the payload).
 */
final class RiftboundCardAstReader
{
    /**
     * 187 (task-222) — the subdirectory where `riftbound:ast:generate` compiles the tokens the rulebook writes
     * (`RuleTokens.json`, `GenerateCardAstCommand` `#les-jetons-du-reglement`). A synthetic token identity
     * (`token:…`) is read there, and only there.
     */
    public const RULE_TOKENS = 'rule-tokens';

    /** @var array<string, array<string, mixed>|null> decoded ASTs, keyed by card id */
    private array $cache = [];

    public function __construct(
        private readonly string $cardAstDir,
    ) {
    }

    /**
     * @return array<string, mixed>|null
     */
    public function read(string $cardId): ?array
    {
        if (array_key_exists($cardId, $this->cache)) {
            return $this->cache[$cardId];
        }

        $path = str_starts_with($cardId, DeclaredTokenCharacteristics::CARD_ID_PREFIX)
            ? $this->cardAstDir . '/' . self::RULE_TOKENS . '/' . $cardId . '.json'
            : $this->cardAstDir . '/' . $cardId . '.json';
        if (!is_file($path)) {
            return $this->cache[$cardId] = null;
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return $this->cache[$cardId] = is_array($decoded) ? $decoded : null;
    }
}
