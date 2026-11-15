<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * One `<dl class="modalCol">` block of the official list, EVERY FIELD A STRING AS PRINTED (one-piece E1/2.1.1).
 *
 * Nothing is interpreted: a `-` stays `-`, two colours stay `Vert/Bleu`, a category stays in capitals. Each value is
 * the text of its element with its `<h3>` label removed ({@see CardListText}), except `$costLabel`, which IS that
 * label: the same `.cost` element carries a cost or a life, and only its `<h3>` says which.
 *
 * - `$id` is the block's `id` (`OP16-001_p1`); `$number` is the first `<span>` of `.infoCol`, which a parallel
 *   printing shares with its card (`OP16-001`) — the link the normalizer groups by;
 * - `$rarity`, `$category` are the second and third `<span>` of `.infoCol`;
 * - `$trigger` is `null` when the block has no `.trigger` element, never an empty string;
 * - `$extension` is the `.getInfo` that is not `.remarks`; `$note` is the `.remarks` note ({@see CardListNote}), or
 *   `null` when the block has none (2.1.2); `$image` is the `data-src` of the image in `.frontCol`, made ABSOLUTE
 *   against the page URL, its `?version` query kept (the schema of the normalized corpus keeps it, 1.2).
 *
 * The series a printing was SERVED by is not printed in its block: the fetch knows it, and gives it to
 * {@see self::toArray()} (2.1.2, ADR 0187) — and so is the language of the list that page belongs to (1.2.1, ADR 0200).
 */
final readonly class CardListPrinting
{
    public function __construct(
        public string $id,
        public string $number,
        public string $rarity,
        public string $category,
        public string $name,
        public string $costLabel,
        public string $cost,
        public string $attribute,
        public string $power,
        public string $counter,
        public string $color,
        public string $block,
        public string $types,
        public string $text,
        public ?string $trigger,
        public string $extension,
        public ?CardListNote $note,
        public string $image,
    ) {
    }

    /**
     * The printing in the raw `cards.json` (`CardsRaw.schema.json` 1.2), keys in a stable order: the series that
     * served it and the language of its list first, then the order of the constructor.
     *
     * @return array<string, string|array{text: string, url: string, otherUrls?: list<string>}|null>
     */
    public function toArray(string $seriesId, string $language): array
    {
        return [
            'seriesId' => $seriesId,
            'language' => $language,
            ...get_object_vars($this),
            'note' => $this->note?->toArray(),
        ];
    }
}
