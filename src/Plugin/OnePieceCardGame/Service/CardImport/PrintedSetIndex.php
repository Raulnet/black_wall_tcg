<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * **The Sets of the raw list, and the Set a printing belongs to** (one-piece E1/2.1). Pure.
 *
 * The raw list says which Set a printing is in only by its `extension`, the `.getInfo` text of its block
 * (`-L'HEURE DE LA BATAILLE DÉCISIVE- [OP-16]`); a Set is a selector option (`seriesId`, `label`), whose label
 * prefixes the product kind (`BOOSTER\n-L'HEURE DE LA BATAILLE DÉCISIVE- [OP-16]`, the `\n` being the source's
 * `<br class="spInline">`; `BOOSTER -SANG ROYAL- [OP-10]` without it).
 *
 * **The match**: an extension E belongs to the Set whose label is E, or ENDS with E preceded by a line break or a
 * space — byte for byte, nothing folded. Exactly one Set must match: none, or more than one, is an
 * {@see UnclassifiedValue} on `extension`, and the card is refused — never the closest label.
 *
 * **A Set in the corpus**: its `seriesId`; its `code`, the text between the last brackets of the label (`OP-16`,
 * `OP15-EB04`, `PRB-02`) or `null` when there are none (`Carte promo`); its `name`, the label without that code,
 * keeping only what follows the last line break — the product kind stays out when the source separates it
 * (`-L'HEURE DE LA BATAILLE DÉCISIVE-`), and stays in when it does not (`BOOSTER -SANG ROYAL-`).
 */
final readonly class PrintedSetIndex
{
    private const CODE = '/\s*\[([^\[\]]+)\]\s*$/u';

    /**
     * @param array<string, string> $labels seriesId => label
     */
    private function __construct(private array $labels)
    {
    }

    /**
     * The raw `sets` (`seriesId`, `label`); a seriesId met twice must carry the same label.
     *
     * @param list<array<string, string>> $sets
     */
    public static function fromRaw(array $sets): self
    {
        $labels = [];
        foreach ($sets as $set) {
            $known = $labels[$set['seriesId']] ?? null;
            if ($known !== null && $known !== $set['label']) {
                throw new \InvalidArgumentException("Le Set {$set['seriesId']} porte deux libellés.");
            }
            $labels[$set['seriesId']] = $set['label'];
        }

        return new self($labels);
    }

    public function seriesIdOf(string $extension): string
    {
        $matches = [];
        foreach ($this->labels as $seriesId => $label) {
            if ($label === $extension || str_ends_with($label, "\n" . $extension)
                || str_ends_with($label, ' ' . $extension)) {
                $matches[] = (string) $seriesId;
            }
        }
        if (count($matches) !== 1) {
            $reason = $matches === []
                ? 'aucun Set du sélecteur ne porte ce libellé'
                : \sprintf('%d Sets du sélecteur le portent (%s)', count($matches), implode(', ', $matches));

            throw new UnclassifiedValue('extension', $extension, $reason);
        }

        return $matches[0];
    }

    /**
     * @return array{seriesId: string, code: string|null, name: string}
     */
    public function describe(string $seriesId): array
    {
        $label = $this->labels[$seriesId] ?? throw new \OutOfBoundsException("Set {$seriesId} inconnu.");
        $code = preg_match(self::CODE, $label, $match) === 1 ? $match[1] : null;
        $name = $code === null ? $label : (string) preg_replace(self::CODE, '', $label);
        $lines = explode("\n", $name);

        return ['seriesId' => $seriesId, 'code' => $code, 'name' => trim(end($lines))];
    }
}
