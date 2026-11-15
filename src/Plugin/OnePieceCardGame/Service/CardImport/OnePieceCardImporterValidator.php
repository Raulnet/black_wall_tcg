<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;

/**
 * Reads the normalized corpus (`Cards.schema.json` 1.2) for {@see OnePieceCardImporter}, BEFORE anything is written
 * (one-piece E1/3.1).
 *
 * **No JSON Schema validator runs in `src/`** (`NoopJsonSchemaValidator`; the subset of the tests stays in the tests).
 * This class therefore checks what the importer's WRITE depends on, and nothing more:
 *
 * - the document: `version` is exactly {@see self::SCHEMA_VERSION} (another version is refused whole, never read
 *   « au mieux »), `sets` is a list of objects with a string `seriesId` listed once, a string `name` and a string or
 *   null `code`, `cards` is a list of objects;
 * - a card: a non-empty `number` and `name`; its `set` is listed in `sets`; `category`, `colors` (at least one) and
 *   `attributes` are values of their enum (`from()` raises); `types` a list of strings; `power`, `cost`, `life`,
 *   `counter` an integer or null; `text`, `triggerText`, `block` a string or null; `keywords` a list of `{id, value?}`
 *   with a string `id`; `printings` holds EXACTLY one `base: true`, listed in the card's Set, with a `https://` image
 *   and a string or null rarity. The uniqueness of a number is the importer's (it sees the whole list).
 *
 * **Left to the schema and to the corpus invariants of the tests**, which the normalizer holds by construction: the
 * pattern of a number, what a category may carry (power, cost, Life, Counter, attributes — the `if`/`then` of 1.2),
 * two colours at most and without repetition, a keyword known to the dictionary with a `value` iff it declares a
 * parameter, the other printings (`_pN`, `_rN` : id prefix, their Set, their rarity), the `extension` of a printing
 * (1.2, a product label nothing imports), `additionalProperties`, `source`.
 */
final readonly class OnePieceCardImporterValidator
{
    /** The only version of `Cards.schema.json` this importer reads. */
    public const SCHEMA_VERSION = '1.2';

    /**
     * Checks the document and returns its Sets.
     *
     * @param array<mixed> $document the decoded `cards.normalized.json`
     * @return array<string, array{code: ?string, name: string}> seriesId => code and name
     *
     * @throws OnePieceCardImporterRefusedDocument
     */
    public function sets(array $document): array
    {
        $version = $document['version'] ?? null;
        if ($version !== self::SCHEMA_VERSION) {
            throw new OnePieceCardImporterRefusedDocument(\sprintf(
                'Le corpus normalisé est en version %s ; cet importeur ne lit que la version %s de Cards.schema.json.',
                \is_string($version) ? '« ' . $version . ' »' : 'absente ou illisible',
                self::SCHEMA_VERSION,
            ));
        }
        if (!\is_array($document['cards'] ?? null) || !array_is_list($document['cards'])) {
            throw new OnePieceCardImporterRefusedDocument('Le corpus normalisé n\'a pas de liste « cards ».');
        }
        if (!\is_array($document['sets'] ?? null) || !array_is_list($document['sets'])) {
            throw new OnePieceCardImporterRefusedDocument('Le corpus normalisé n\'a pas de liste « sets ».');
        }

        $sets = [];
        foreach ($document['sets'] as $index => $set) {
            [$seriesId, $described] = $this->set($set, $index);
            if (isset($sets[$seriesId])) {
                throw new OnePieceCardImporterRefusedDocument("Le Set « {$seriesId} » est listé deux fois.");
            }
            $sets[$seriesId] = $described;
        }

        return $sets;
    }

    /**
     * Reads one card, or names the first field that stops it.
     *
     * @param array<string, array{code: ?string, name: string}> $sets
     *
     * @throws OnePieceCardImporterRefusedCard
     */
    public function row(mixed $card, array $sets): OnePieceCardImporterRow
    {
        if (!\is_array($card)) {
            throw OnePieceCardImporterRefusedCard::of('card', $card, 'une carte est un objet');
        }
        $set = $card['set'] ?? null;
        if (!\is_string($set) || !isset($sets[$set])) {
            throw OnePieceCardImporterRefusedCard::of('set', $set, 'aucun Set de « sets » ne porte cet identifiant');
        }
        [$rarity, $image] = $this->basePrinting($card['printings'] ?? null, $set);

        return new OnePieceCardImporterRow(
            $this->text($card, 'number'),
            $set,
            $this->text($card, 'name'),
            $this->category($card['category'] ?? null),
            $this->colors($card['colors'] ?? null),
            $this->strings($card['types'] ?? null, 'types'),
            $this->attributes($card['attributes'] ?? null),
            $this->integer($card, 'power'),
            $this->integer($card, 'cost'),
            $this->integer($card, 'life'),
            $this->integer($card, 'counter'),
            $this->nullableText($card, 'text'),
            $this->nullableText($card, 'triggerText'),
            $this->nullableText($card, 'block'),
            $this->keywords($card['keywords'] ?? null),
            $rarity,
            $image,
        );
    }

    /**
     * @return array{0: string, 1: array{code: ?string, name: string}}
     */
    private function set(mixed $set, int $index): array
    {
        $seriesId = \is_array($set) ? ($set['seriesId'] ?? null) : null;
        $name = \is_array($set) ? ($set['name'] ?? null) : null;
        $code = \is_array($set) ? ($set['code'] ?? null) : null;
        $codeIsRead = \is_string($code) || $code === null;
        if (!\is_string($seriesId) || $seriesId === '' || !\is_string($name) || !$codeIsRead) {
            throw new OnePieceCardImporterRefusedDocument(
                "Le Set n° {$index} de « sets » n'a pas un seriesId et un nom en chaînes, et un code chaîne ou null.",
            );
        }

        return [$seriesId, ['code' => $code, 'name' => $name]];
    }

    /**
     * @return array{0: ?string, 1: string} the rarity and the image of the single base printing
     */
    private function basePrinting(mixed $printings, string $set): array
    {
        if (!\is_array($printings) || !array_is_list($printings)) {
            throw OnePieceCardImporterRefusedCard::of('printings', $printings, 'une liste d\'impressions est attendue');
        }
        $bases = array_values(array_filter(
            $printings,
            static fn (mixed $printing): bool => \is_array($printing) && ($printing['base'] ?? null) === true,
        ));
        if (\count($bases) !== 1) {
            throw OnePieceCardImporterRefusedCard::of('printings', \count($bases), 'exactement une impression de base');
        }
        [$base] = $bases;
        if (($base['set'] ?? null) !== $set) {
            throw OnePieceCardImporterRefusedCard::of('printings.set', $base['set'] ?? null, "hors du Set {$set}");
        }
        $image = $base['image'] ?? null;
        if (!\is_string($image) || !str_starts_with($image, 'https://')) {
            throw OnePieceCardImporterRefusedCard::of('printings.image', $image, 'une URL https:// est attendue');
        }
        $rarity = $base['rarity'] ?? null;
        if (!\is_string($rarity) && $rarity !== null) {
            throw OnePieceCardImporterRefusedCard::of('printings.rarity', $rarity, 'une chaîne ou null');
        }

        return [$rarity, $image];
    }

    private function category(mixed $value): OnePieceCardCategory
    {
        try {
            return OnePieceCardCategory::from(\is_string($value) ? $value : '');
        } catch (\ValueError) {
            throw OnePieceCardImporterRefusedCard::of('category', $value, 'hors de OnePieceCardCategory (2.2.2)');
        }
    }

    /** @return list<OnePieceColor> */
    private function colors(mixed $values): array
    {
        $colors = [];
        foreach ($this->strings($values, 'colors') as $value) {
            try {
                $colors[] = OnePieceColor::from($value);
            } catch (\ValueError) {
                throw OnePieceCardImporterRefusedCard::of('colors', $value, 'hors de OnePieceColor (2.3.3)');
            }
        }
        if ($colors === []) {
            throw OnePieceCardImporterRefusedCard::of('colors', $values, 'toute carte a une couleur (2.3.2)');
        }

        return $colors;
    }

    /** @return list<OnePieceAttribute> */
    private function attributes(mixed $values): array
    {
        $attributes = [];
        foreach ($this->strings($values, 'attributes') as $value) {
            try {
                $attributes[] = OnePieceAttribute::from($value);
            } catch (\ValueError) {
                throw OnePieceCardImporterRefusedCard::of('attributes', $value, 'hors de OnePieceAttribute (2.5.2)');
            }
        }

        return $attributes;
    }

    /**
     * The dictionary identifiers, in corpus order, each once: `CardOnePiece::$keywords` is a list of identifiers, so
     * the `value` of a parameterised keyword (`{don_x, 1}`) is checked here and not stored — the text keeps it.
     *
     * @return list<string>
     */
    private function keywords(mixed $values): array
    {
        if (!\is_array($values) || !array_is_list($values)) {
            throw OnePieceCardImporterRefusedCard::of('keywords', $values, 'une liste de {id, value?} est attendue');
        }
        $ids = [];
        foreach ($values as $keyword) {
            $id = \is_array($keyword) ? ($keyword['id'] ?? null) : null;
            $value = \is_array($keyword) ? ($keyword['value'] ?? null) : null;
            if (!\is_string($id) || $id === '' || !(\is_int($value) || $value === null)) {
                throw OnePieceCardImporterRefusedCard::of('keywords', $keyword, 'un {id: chaîne, value?: entier}');
            }
            $ids[$id] = true;
        }

        return array_map('strval', array_keys($ids));
    }

    /** @return list<string> */
    private function strings(mixed $values, string $field): array
    {
        if (!\is_array($values) || !array_is_list($values)) {
            throw OnePieceCardImporterRefusedCard::of($field, $values, 'une liste de chaînes est attendue');
        }
        foreach ($values as $value) {
            if (!\is_string($value) || $value === '') {
                throw OnePieceCardImporterRefusedCard::of($field, $value, 'une chaîne non vide est attendue');
            }
        }

        return $values;
    }

    /** @param array<mixed> $card */
    private function text(array $card, string $field): string
    {
        $value = $card[$field] ?? null;
        if (!\is_string($value) || $value === '') {
            throw OnePieceCardImporterRefusedCard::of($field, $value, 'une chaîne non vide est attendue');
        }

        return $value;
    }

    /** @param array<mixed> $card */
    private function nullableText(array $card, string $field): ?string
    {
        $value = $card[$field] ?? null;
        if ($value !== null && !\is_string($value)) {
            throw OnePieceCardImporterRefusedCard::of($field, $value, 'une chaîne ou null');
        }

        return $value;
    }

    /** @param array<mixed> $card */
    private function integer(array $card, string $field): ?int
    {
        $value = $card[$field] ?? null;
        if ($value !== null && !\is_int($value)) {
            throw OnePieceCardImporterRefusedCard::of($field, $value, 'un entier ou null');
        }

        return $value;
    }
}
