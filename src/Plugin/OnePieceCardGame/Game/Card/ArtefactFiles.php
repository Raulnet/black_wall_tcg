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
     * **The version of the artefacts of these cards** (ADR 0366): the `sha256` digest of their bytes, number by number,
     * the numbers sorted and each counted once — so that the order of a list and a card's copies change nothing, and any
     * byte the compiler writes differently for one of them (an effect identifier, a node, a `schemaVersion`) changes
     * it. It is what a state names (`GameState::$artefacts`) and what a re-read compares
     * (`GameStateVersion::resume()`). A missing artefact THROWS, as for `effects()`.
     *
     * @param list<string> $numbers
     */
    public function version(array $numbers): string
    {
        $numbers = array_values(array_unique($numbers));
        sort($numbers, SORT_STRING);
        $context = hash_init('sha256');
        foreach ($numbers as $number) {
            hash_update($context, $number . "\n" . $this->bytes($number) . "\n");
        }

        return hash_final($context);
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
