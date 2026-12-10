<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Ability;

/**
 * The {@see Abilities} of a game — cyberpunk E8/1.6: the artifacts `cyberpunk:ast:generate` writes, one
 * `{slug}.json` per card under `Resources/Knowledge/CardAst/` (gitignored), each read once at its first use.
 *
 * It never compiles: an absent artifact throws, naming the card, the path and the command that writes it; an artifact
 * of an unknown schema throws the same way ({@see ArtifactReader}). `make db`, `db-test` and `db-e2e` run the
 * generation, and a fresh worktree runs `make cyberpunk-ast-generate` before its tests.
 */
final class KnowledgeAbilities implements Abilities
{
    /** The directory of the artifacts, relative to the plugin directory. */
    public const string DIRECTORY = 'Resources/Knowledge/CardAst';

    /** @var array<string, CardAbilities> by slug */
    private array $read = [];

    public function __construct(private readonly string $directory)
    {
    }

    public static function inPlugin(string $pluginDir): self
    {
        return new self($pluginDir . '/' . self::DIRECTORY);
    }

    public function abilities(string $card): CardAbilities
    {
        return $this->read[$card] ??= $this->load($card);
    }

    private function load(string $card): CardAbilities
    {
        $path = $this->directory . '/' . $card . '.json';
        if (1 !== preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $card) || !is_file($path)) {
            throw UnreadableAbilities::of($card, sprintf(
                'no artifact at %s — `make cyberpunk-ast-generate` (cyberpunk:ast:generate) writes them',
                $path,
            ));
        }
        try {
            $artifact = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $broken) {
            throw UnreadableAbilities::of($card, 'its artifact is not JSON: ' . $broken->getMessage());
        }

        return ArtifactReader::card(\is_array($artifact) ? $artifact : [], $card);
    }
}
