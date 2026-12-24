<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\DeckHarvest;

/**
 * One community deck as the source describes it, from an item of the list (no cards: `$zones` is null) or from its
 * own answer. It is a reading and judges nothing. **Its identity is its UUID**, never its slug nor its name.
 *
 * <a id="l-auteur"></a>
 * **The author never leaves this object.** The source publishes a display name; it stays private here (Raulnet,
 * 2026-12-24): no tracked file and no report line carries it. `$authors` holds it only so that a deck whose own name
 * or slug contains it can be refused ({@see self::namesItsAuthor()}).
 */
final readonly class CyberpunkCommunityDeck
{
    private const string UUID = '/^[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$/D';

    /** From this length on, an author is looked for inside words too; a shorter one as a whole word only. */
    private const int INSIDE_WORDS = 5;

    /**
     * @param list<string> $authors never written, never displayed
     * @param array<string, list<array{quantity: int, name: string}>>|null $zones zone code => cards
     */
    private function __construct(
        public string $id,
        public string $name,
        public string $slug,
        public bool $valid,
        public string $format,
        public string $updatedAt,
        private array $authors,
        public ?array $zones,
    ) {
    }

    /** @param array<mixed> $data an item of the list, or the answer for one deck */
    public static function of(array $data): self
    {
        $id = self::text($data, 'id');
        if (!self::isId($id)) {
            throw new \InvalidArgumentException('Un deck de la source n\'a pas d\'identifiant UUID.');
        }
        $updatedAt = self::text($data, 'updated_at');
        if (1 !== preg_match('/^\d{4}-\d\d-\d\dT[\d:.]+Z$/D', $updatedAt)) {
            throw new \InvalidArgumentException(\sprintf('Le deck %s n\'a pas de date updated_at lisible.', $id));
        }
        $name = (string) preg_replace(['/\s+/u', '/\p{C}+/u'], [' ', ''], self::text($data, 'name'));
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower(self::text($data, 'slug'))), '-');
        $owner = \is_array($data['owner'] ?? null) ? $data['owner'] : [];
        $format = \is_array($data['format'] ?? null) ? $data['format'] : [];

        return new self(
            $id,
            trim(mb_substr(trim($name), 0, 200)),
            '' === $slug ? 'deck' : substr($slug, 0, 80),
            true === ($data['is_valid'] ?? null),
            self::text($format, 'code'),
            $updatedAt,
            array_values(array_filter([self::text($owner, 'display_name'), self::text($data, 'credit')])),
            \is_array($data['zones'] ?? null) ? self::zones($data['zones'], $id) : null,
        );
    }

    /** A UUID as the source writes it — the only form that may enter a URL or a file name. */
    public static function isId(string $id): bool
    {
        return 1 === preg_match(self::UUID, $id);
    }

    /** The first eight characters of the identifier: the stable suffix of a slug or a name already taken. */
    public function shortId(): string
    {
        return substr($this->id, 0, 8);
    }

    /** True when the deck's name or slug contains its author's name: nothing of it may then be written or shown. */
    public function namesItsAuthor(): bool
    {
        foreach ($this->authors as $author) {
            $author = self::words($author);
            if ('' === $author) {
                continue;
            }
            foreach ([self::words($this->name), self::words($this->slug)] as $text) {
                $inside = mb_strlen($author) >= self::INSIDE_WORDS
                    && str_contains(str_replace(' ', '', $text), str_replace(' ', '', $author));
                if ($inside || str_contains(" $text ", " $author ")) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function words(string $text): string
    {
        return trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($text)));
    }

    /**
     * @param array<mixed> $zones
     *
     * @return array<string, list<array{quantity: int, name: string}>>
     */
    private static function zones(array $zones, string $id): array
    {
        $read = [];
        foreach ($zones as $zone) {
            $cards = \is_array($zone) ? ($zone['cards'] ?? null) : null;
            if (!\is_array($zone) || !\is_array($cards)) {
                throw new \InvalidArgumentException(\sprintf('Le deck %s a une zone illisible.', $id));
            }
            $code = self::text($zone, 'zone_code');
            $read[$code] ??= [];
            foreach ($cards as $line) {
                $card = \is_array($line) && \is_array($line['card'] ?? null) ? $line['card'] : [];
                $quantity = \is_array($line) ? ($line['quantity'] ?? null) : null;
                $name = self::text($card, 'display_name');
                if (!\is_int($quantity) || $quantity < 1 || '' === $name) {
                    throw new \InvalidArgumentException(\sprintf('Le deck %s a une ligne de carte illisible.', $id));
                }
                $read[$code][] = ['quantity' => $quantity, 'name' => $name];
            }
        }

        return $read;
    }

    /** @param array<mixed> $from */
    private static function text(array $from, string $field): string
    {
        return \is_string($from[$field] ?? null) ? $from[$field] : '';
    }
}
