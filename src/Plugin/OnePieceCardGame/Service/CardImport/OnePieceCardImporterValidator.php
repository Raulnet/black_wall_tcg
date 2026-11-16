<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardLanguage;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;

/**
 * Reads the normalized corpus (`Cards.schema.json` 1.4) for {@see OnePieceCardImporter}, BEFORE anything is written
 * (one-piece E1/3.1).
 *
 * **No JSON Schema validator runs in `src/`** (`NoopJsonSchemaValidator`; the subset of the tests stays in the tests).
 * This class therefore checks what the importer's WRITE depends on, and nothing more:
 *
 * - the document: `version` is exactly {@see self::SCHEMA_VERSION} (another version is refused whole, never read
 *   « au mieux »), `sets` is a list of objects with a string `seriesId` listed once, a string `name` and a string or
 *   null `code`, `cards` is a list of objects;
 * - a card: a non-empty `number` and `name`; its `set` is listed in `sets`; its `language` a value of
 *   `OnePieceCardLanguage` (1.4); `category`, `colors` (at least one) and
 *   `attributes` are values of their enum (`from()` raises); `types` a list of strings; `power`, `cost`, `life`,
 *   `counter` an integer or null; `text`, `triggerText`, `block` a string or null; `keywords` a list of `{id, value?}`
 *   with a string `id`; `printings` holds EXACTLY one `base: true`, listed in the card's Set, and every printing an
 *   `id`, a Set listed in `sets`, a `https://` image and a string or null rarity — one row each (3.1.1). The uniqueness of a number is the importer's (it sees the whole list).
 *
 * **Left to the schema and to the corpus invariants of the tests**, which the normalizer holds by construction: the
 * pattern of a number, what a category may carry (power, cost, Life, Counter, attributes — the `if`/`then` of 1.2),
 * two colours at most and without repetition, a keyword known to the dictionary with a `value` iff it declares a
 * parameter, the other printings (`_pN`, `_rN` : id prefix, their Set, their rarity), the `extension` of a printing
 * (1.2, a product label nothing imports), `additionalProperties`, `source`, and the `source` of a Set (1.4: the
 * language of the list that names it — `CardSet` is the Core's and has no column for it, so it is not imported).
 */
final readonly class OnePieceCardImporterValidator
{
    /** The only version of `Cards.schema.json` this importer reads. */
    public const SCHEMA_VERSION = OnePieceCardNormalizer::VERSION;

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
     * Reads one card into ONE ROW PER PRINTING (3.1.1, ADR 0191), base first, or names the first field that stops
     * the card — a card is refused whole, never one printing of it.
     *
     * @param array<string, array{code: ?string, name: string}> $sets
     * @return non-empty-list<OnePieceCardImporterRow>
     *
     * @throws OnePieceCardImporterRefusedCard
     */
    public function rows(mixed $card, array $sets): array
    {
        if (!\is_array($card)) {
            throw OnePieceCardImporterRefusedCard::of('card', $card, 'une carte est un objet');
        }
        $set = $card['set'] ?? null;
        if (!\is_string($set) || !isset($sets[$set])) {
            throw OnePieceCardImporterRefusedCard::of('set', $set, 'aucun Set de « sets » ne porte cet identifiant');
        }
        $printings = $this->printings($card['printings'] ?? null, $set, $sets);
        $read = [
            'number' => $this->text($card, 'number'),
            'language' => $this->language($card['language'] ?? null),
            'name' => $this->text($card, 'name'),
            'category' => $this->category($card['category'] ?? null),
            'colors' => $this->colors($card['colors'] ?? null),
            'types' => $this->strings($card['types'] ?? null, 'types'),
            'attributes' => $this->attributes($card['attributes'] ?? null),
            'power' => $this->integer($card, 'power'),
            'cost' => $this->integer($card, 'cost'),
            'life' => $this->integer($card, 'life'),
            'counter' => $this->integer($card, 'counter'),
            'text' => $this->nullableText($card, 'text'),
            'triggerText' => $this->nullableText($card, 'triggerText'),
            'block' => $this->nullableText($card, 'block'),
            'keywords' => $this->keywords($card['keywords'] ?? null),
            'english' => $this->english($card),
        ];

        return array_map(
            static fn (array $printing): OnePieceCardImporterRow => new OnePieceCardImporterRow(...$printing + $read),
            $printings,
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
     * Every printing of the card, base first: exactly one base, in the card's Set; each with an id, a listed Set, a
     * `https://` image and a string or null rarity.
     *
     * @param array<string, array{code: ?string, name: string}> $sets
     * @return non-empty-list<array{printing: string, set: string, rarity: ?string, image: string}>
     */
    private function printings(mixed $printings, string $set, array $sets): array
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
        if (($bases[0]['set'] ?? null) !== $set) {
            throw OnePieceCardImporterRefusedCard::of('printings.set', $bases[0]['set'] ?? null, "hors du Set {$set}");
        }
        $read = [$this->printing($bases[0], $sets)];
        foreach ($printings as $printing) {
            if ($printing !== $bases[0]) {
                $read[] = $this->printing($printing, $sets);
            }
        }

        return $read;
    }

    /**
     * @param array<string, array{code: ?string, name: string}> $sets
     * @return array{printing: string, set: string, rarity: ?string, image: string}
     */
    private function printing(mixed $printing, array $sets): array
    {
        $printing = \is_array($printing) ? $printing : [];
        $id = $printing['id'] ?? null;
        if (!\is_string($id) || $id === '') {
            throw OnePieceCardImporterRefusedCard::of('printings.id', $id, 'une chaîne non vide est attendue');
        }
        $set = $printing['set'] ?? null;
        if (!\is_string($set) || !isset($sets[$set])) {
            throw OnePieceCardImporterRefusedCard::of('printings.set', $set, "le Set de {$id} n'est pas dans « sets »");
        }
        $image = $printing['image'] ?? null;
        if (!\is_string($image) || !str_starts_with($image, 'https://')) {
            throw OnePieceCardImporterRefusedCard::of('printings.image', $image, 'une URL https:// est attendue');
        }
        $rarity = $printing['rarity'] ?? null;
        if (!\is_string($rarity) && $rarity !== null) {
            throw OnePieceCardImporterRefusedCard::of('printings.rarity', $rarity, 'une chaîne ou null');
        }

        return ['printing' => $id, 'set' => $set, 'rarity' => $rarity, 'image' => $image];
    }

    private function language(mixed $value): OnePieceCardLanguage
    {
        try {
            return OnePieceCardLanguage::from(\is_string($value) ? $value : '');
        } catch (\ValueError) {
            throw OnePieceCardImporterRefusedCard::of('language', $value, 'hors de OnePieceCardLanguage (fr, en)');
        }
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

    /**
     * The English face (1.6, E4/1.1): `null` or an object with a non-empty `name`, a list of `types`, and a string or
     * null `text` and `triggerText`. The key is required by the schema, which the normalizer holds; the importer
     * reads an absent key as no face — it writes nothing it would have to invent, as for any other nullable column.
     *
     * @param array<mixed> $card
     */
    private function english(array $card): ?OnePieceEnglishFace
    {
        $face = $card['english'] ?? null;
        if ($face === null) {
            return null;
        }
        if (!\is_array($face)) {
            throw OnePieceCardImporterRefusedCard::of('english', $face, 'un objet ou null');
        }

        return new OnePieceEnglishFace(
            $this->text($face, 'name'),
            $this->strings($face['types'] ?? null, 'english.types'),
            $this->nullableText($face, 'text'),
            $this->nullableText($face, 'triggerText'),
        );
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
