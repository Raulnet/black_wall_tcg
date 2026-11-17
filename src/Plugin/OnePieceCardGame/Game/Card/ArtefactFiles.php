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
 * none until `make onepiece-ast-generate` runs. A file whose shape is not the expected one throws too.
 */
#[Draft]
final class ArtefactFiles implements CompiledTexts
{
    public const string DIRECTORY = __DIR__ . '/../../Resources/Knowledge/CardAst';

    /** @var array<string, list<string>> */
    private array $windows = [];

    public function __construct(private readonly string $directory = self::DIRECTORY)
    {
    }

    public function windows(string $number): array
    {
        return $this->windows[$number] ??= $this->read($number);
    }

    /** @return list<string> */
    private function read(string $number): array
    {
        $path = $this->directory . '/' . $number . '.json';
        if (!is_file($path)) {
            throw new \OutOfBoundsException(sprintf(
                'No CardAst artefact for "%s" at %s: `make onepiece-ast-generate` writes them.',
                $number,
                $path,
            ));
        }
        $artefact = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $text = is_array($artefact) ? ($artefact['text'] ?? null) : null;
        if (!is_array($text)) {
            throw new \UnexpectedValueException($path . ': no `text` list.');
        }
        $windows = [];
        foreach ($text as $effect) {
            $listed = is_array($effect) && is_array($effect['windows'] ?? null) ? $effect['windows'] : [];
            foreach ($listed as $window) {
                $keyword = is_array($window) ? ($window['keyword'] ?? null) : null;
                if (is_string($keyword)) {
                    $windows[] = $keyword;
                }
            }
        }

        return $windows;
    }
}
