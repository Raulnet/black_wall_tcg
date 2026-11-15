<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * The NOTE the official list adds to a few printings, AS PRINTED (one-piece E1/2.1.2, ADR 0187):
 * `<div class="getInfo remarks"><h3>Notes</h3><a href='/topics/notice-st29.php'>Cartes Errata</a></div>`.
 *
 * `$text` is the element's text read by {@see CardListText} — its `<h3>` label dropped, so `Cartes Errata` followed
 * by the zero-width space (U+200B) the source prints, kept as every printed character is; `$url` is the `href` of
 * its first link, made ABSOLUTE against the page URL the way an image is ({@see CardListImageUrl}).
 *
 * `$otherUrls` are the `href` of its other links, in order, made absolute the same way (E1/2.1.5, ADR 0202): the
 * English list prints two links in one note on five blocks (`OP01-016` : `#errata_01` and `#errata_02`), the French
 * list never more than one. A note of one link has none, and its array has no `otherUrls` key — the raw 1.2 of a
 * French page is the same bytes as before.
 */
final readonly class CardListNote
{
    /**
     * @param list<string> $otherUrls
     */
    public function __construct(
        public string $text,
        public string $url,
        public array $otherUrls = [],
    ) {
    }

    /**
     * @return array{text: string, url: string, otherUrls?: list<string>}
     */
    public function toArray(): array
    {
        $note = ['text' => $this->text, 'url' => $this->url];

        return $this->otherUrls === [] ? $note : $note + ['otherUrls' => $this->otherUrls];
    }
}
