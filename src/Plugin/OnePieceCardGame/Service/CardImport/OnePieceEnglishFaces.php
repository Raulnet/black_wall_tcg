<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * **The English face of every number the English list serves** (one-piece E4/1.1, ADR 0208, ADR 0206). Pure.
 *
 * Read from EVERY English printing of the raw document (1.4: the whole English list), before
 * {@see OnePieceEnglishSupplement::fold()} keeps out what the French serves — the corpus takes its cards from the
 * supplement only, the face is read from the whole list:
 *
 * - **the face** is the name, types, text and `[Trigger]` text ({@see PrintedCharacteristics::face()}) of the
 *   English BASE printing of the number, else of its first English printing in natural order of its id — the rule of
 *   {@see PrintingLanguages::reference()}, in English;
 * - **an English printing whose face differs from that reference** is a {@see DivergentPrinting} on those raw fields
 *   (`name`, `types`, `text`, `trigger`), both values — published, never chosen in silence (E1/2.1.4);
 * - **the same id served twice with two different faces**, or a reference whose face does not read, makes the face
 *   a {@see CardRefusal} — the number then has no face, and says why; the card itself stands.
 *
 * A number the English list does not serve has no face ({@see self::face()} gives `null`).
 *
 * @phpstan-type Face array{name: string, types: list<string>, text: string|null, triggerText: string|null}
 */
final readonly class OnePieceEnglishFaces
{
    /** The raw fields a face is read from, in raw order. */
    public const FIELDS = ['name', 'types', 'text', 'trigger'];

    /**
     * @param array<string, Face> $faces
     * @param list<DivergentPrinting> $divergent
     * @param list<CardRefusal>       $refusals
     */
    private function __construct(public array $faces, public array $divergent, public array $refusals)
    {
    }

    /**
     * @param list<array<string, string|null>> $printings the raw printings, every value a string or `null`
     */
    public static function of(array $printings): self
    {
        $byNumber = [];
        foreach ($printings as $printing) {
            if (($printing['language'] ?? null) === OnePieceEnglishSupplement::ENGLISH) {
                $byNumber[(string) $printing['number']][(string) $printing['id']][] = $printing;
            }
        }
        ksort($byNumber, \SORT_STRING);
        $faces = [];
        $divergent = [];
        $refusals = [];
        foreach ($byNumber as $number => $ids) {
            try {
                [$faces[(string) $number], $differing] = self::read((string) $number, $ids);
                array_push($divergent, ...$differing);
            } catch (UnclassifiedValue $value) {
                $refusals[] = new CardRefusal((string) $number, $value->field, $value->value, $value->reason);
            }
        }

        return new self($faces, $divergent, $refusals);
    }

    /**
     * @return Face|null
     */
    public function face(string $number): ?array
    {
        return $this->faces[$number] ?? null;
    }

    /**
     * @param array<string, non-empty-list<array<string, string|null>>> $ids printing id => its copies
     *
     * @return array{0: Face,
     *               1: list<DivergentPrinting>}
     */
    private static function read(string $number, array $ids): array
    {
        uksort($ids, static fn (string|int $a, string|int $b): int => strnatcmp((string) $a, (string) $b));
        $printings = [];
        foreach ($ids as $id => $copies) {
            $faces = array_unique(array_map(static fn (array $copy): string => serialize(self::raw($copy)), $copies));
            if (\count($faces) > 1) {
                throw new UnclassifiedValue('id', (string) $id, 'deux faces anglaises sous cet identifiant');
            }
            $printings[(string) $id] = $copies[0];
        }
        $reference = $printings[$number] ?? $printings[array_key_first($printings)];
        $divergent = [];
        foreach ($printings as $id => $printing) {
            $differences = [];
            foreach (self::FIELDS as $field) {
                if ($printing[$field] !== $reference[$field]) {
                    $differences[$field] = ['base' => $reference[$field], 'printing' => $printing[$field]];
                }
            }
            if ($differences !== []) {
                $nature = DivergentPrinting::natureOf($number, (string) $id);
                $divergent[] = new DivergentPrinting($number, (string) $id, $nature, $differences);
            }
        }

        return [PrintedCharacteristics::face($reference), $divergent];
    }

    /**
     * @param array<string, string|null> $printing
     *
     * @return list<string|null>
     */
    private static function raw(array $printing): array
    {
        return array_map(static fn (string $field): ?string => $printing[$field] ?? null, self::FIELDS);
    }
}
