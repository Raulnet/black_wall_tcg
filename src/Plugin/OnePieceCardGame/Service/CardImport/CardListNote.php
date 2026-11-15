<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * The NOTE the official list adds to a few printings, AS PRINTED (one-piece E1/2.1.2, ADR 0187):
 * `<div class="getInfo remarks"><h3>Notes</h3><a href='/topics/notice-st29.php'>Cartes Errata</a></div>`.
 *
 * `$text` is the element's text read by {@see CardListText} — its `<h3>` label dropped, so `Cartes Errata` followed
 * by the zero-width space (U+200B) the source prints, kept as every printed character is; `$url` is the `href` of
 * its only link, made ABSOLUTE against the page URL the way an image is ({@see CardListImageUrl}).
 */
final readonly class CardListNote
{
    public function __construct(
        public string $text,
        public string $url,
    ) {
    }

    /**
     * @return array{text: string, url: string}
     */
    public function toArray(): array
    {
        return ['text' => $this->text, 'url' => $this->url];
    }
}
