<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Card;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * The CardAst artefacts on disk (`Resources/Knowledge/CardAst/{number}.json`) read as `CompiledTexts` — read, never
 * written: the compiler (`Ast/`, `onepiece:ast:generate`) is their only writer. Each file is read once, on the first
 * question about its card, and kept.
 *
 * A missing file THROWS with what writes it: the artefacts are not tracked (`.gitignore`), so a fresh checkout has
 * none until `make onepiece-ast-generate` runs. A file whose shape is not the expected one throws too, and so does a
 * `schemaVersion` the engine has not been written against (`KNOWN_VERSIONS`): a node of another version may not mean
 * what this engine reads in it.
 */
#[Draft]
final class ArtefactFiles implements CompiledTexts
{
    public const string DIRECTORY = __DIR__ . '/../../Resources/Knowledge/CardAst';

    /** The `CardAst.schema.json` versions this engine reads, as [major, minor]. */
    public const array KNOWN_VERSIONS = [[1, 6], [1, 7], [1, 8], [1, 9], [1, 10]];

    /** @var array<string, list<CompiledEffect>> */
    private array $effects = [];

    public function __construct(private readonly string $directory = self::DIRECTORY)
    {
    }

    public function windows(string $number): array
    {
        $windows = [];
        foreach ($this->effects($number) as $effect) {
            if (CompiledEffect::TEXT === $effect->section) {
                array_push($windows, ...$effect->windows());
            }
        }

        return $windows;
    }

    public function effects(string $number): array
    {
        return $this->effects[$number] ??= $this->read($number);
    }

    /**
     * <a id="version"></a>
     * **The version of the artefacts of these cards** (ADR 0366, ADR 0369): the `CardAst` schema number their
     * artefacts declare (`schemaVersion`, `1.10` today) — the same for every card of one compilation. It is what a
     * state names (`GameState::$artefacts`) and what a re-read compares (`GameStateVersion::resume()`). A fix of the
     * compiler that renumbers an effect without raising the schema is NOT seen by it: a known and accepted limit
     * (ADR 0369). A missing artefact THROWS, as for `effects()`; so do cards whose artefacts declare two schema numbers,
     * naming both — a game is played by one compilation (one-piece E5/4.4, a question recorded in its fiche).
     *
     * @param list<string> $numbers
     */
    public function version(array $numbers): string
    {
        $versions = [];
        foreach (array_unique($numbers) as $number) {
            $versions[$this->schemaOf($number)][] = $number;
        }
        if (1 !== count($versions)) {
            ksort($versions, SORT_STRING);
            throw new \UnexpectedValueException(sprintf(
                'The artefacts of one game declare %s: no single CardAst schema version names them.',
                [] === $versions ? 'no card' : implode(', ', array_map(
                    static fn (string $version, array $cards): string => sprintf('%s (%s…)', $version, $cards[0]),
                    array_keys($versions),
                    array_values($versions),
                )),
            ));
        }

        return (string) array_key_first($versions);
    }

    private function schemaOf(string $number): string
    {
        $artefact = json_decode($this->bytes($number), true, flags: JSON_THROW_ON_ERROR);

        return is_array($artefact) && is_string($artefact['schemaVersion'] ?? null) ? $artefact['schemaVersion'] : '';
    }

    /** @return list<CompiledEffect> */
    private function read(string $number): array
    {
        $path = $this->directory . '/' . $number . '.json';
        $artefact = json_decode($this->bytes($number), true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($artefact) || !is_array($artefact['text'] ?? null) || !is_array($artefact['trigger'] ?? null)) {
            throw new \UnexpectedValueException($path . ': no `text` and `trigger` lists.');
        }
        $version = is_string($artefact['schemaVersion'] ?? null) ? $artefact['schemaVersion'] : '';
        $known = array_map(static fn (array $pair): string => implode('.', $pair), self::KNOWN_VERSIONS);
        if (!in_array($version, $known, true)) {
            throw new \UnexpectedValueException(sprintf(
                '%s: CardAst schema "%s", the engine reads %s only.',
                $path,
                $version,
                implode(', ', $known),
            ));
        }
        $effects = [];
        foreach ([CompiledEffect::TEXT, CompiledEffect::TRIGGER] as $section) {
            foreach ($artefact[$section] as $effect) {
                if (!is_array($effect)) {
                    throw new \UnexpectedValueException(sprintf('%s: a `%s` effect is no object.', $path, $section));
                }
                $effects[] = new CompiledEffect($number, $section, new Node($effect));
            }
        }

        return $effects;
    }

    private function bytes(string $number): string
    {
        $path = $this->directory . '/' . $number . '.json';
        if (!is_file($path)) {
            throw new \OutOfBoundsException(sprintf(
                'No CardAst artefact for "%s" at %s: `make onepiece-ast-generate` writes them.',
                $number,
                $path,
            ));
        }

        return (string) file_get_contents($path);
    }
}
