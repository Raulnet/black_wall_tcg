<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck;

/**
 * The domain code of a deck, computed from the colors of its three Legends (cyberpunk E12/5.0, ADR 0903): one lower-case
 * letter per Legend, the color held twice first (`yyr`, `bbg`), three different colors in alphabetical order (`bgr`), a
 * single color three times (`bbb`). The order of the Legends never matters.
 *
 * <a id="le-nom"></a>
 * **The name of a list carries its code as a whole word**, wherever it stands and whatever its case ({@see
 * self::isIn()}); a name that lacks it receives it at its end ({@see self::title()}, {@see self::named()}), never twice.
 */
final readonly class CyberpunkDomainCode implements \Stringable
{
    private const int LEGENDS = 3;

    private function __construct(public string $code)
    {
    }

    /**
     * @param list<CyberpunkColor> $colors one per Legend
     *
     * @throws \InvalidArgumentException when they are not three
     */
    public static function of(array $colors): self
    {
        if (self::LEGENDS !== \count($colors)) {
            throw new \InvalidArgumentException(\sprintf(
                'code de domaines : %d Légende(s) au lieu de %d',
                \count($colors),
                self::LEGENDS,
            ));
        }
        $letters = array_map(static fn (CyberpunkColor $color): string => strtolower($color->value[0]), $colors);
        $copies = array_count_values($letters);
        usort($letters, static fn (string $a, string $b): int => [$copies[$b], $a] <=> [$copies[$a], $b]);

        return new self(implode('', $letters));
    }

    /** True when the code is a whole word of the name: a letter or a digit next to it makes it another word. */
    public function isIn(string $name): bool
    {
        return 1 === preg_match('/(?<![\p{L}\p{N}])'.$this->code.'(?![\p{L}\p{N}])/iu', $name);
    }

    /** The title with the code, in capitals: `Afterlife` → `Afterlife GGB`. */
    public function title(string $title): string
    {
        return $this->isIn($title) ? $title : $title.' '.strtoupper($this->code);
    }

    /** The file name, without its extension, with the code, as the harvest writes it: `new-deck-10` → `new-deck-10-ggb`. */
    public function named(string $file): string
    {
        return $this->isIn($file) ? $file : $file.'-'.$this->code;
    }

    public function __toString(): string
    {
        return $this->code;
    }
}
