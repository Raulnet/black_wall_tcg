<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * One option of the list's `<select name="series">`, as printed (one-piece E1/2.1.1).
 *
 * `$seriesId` is the option's `value` (`622116`), the key a fetch posts back. `$label` is its text read by
 * {@see CardListText::ofMarkup()}: the source escapes that text TWICE (`&lt;br class="spInline"&gt;`,
 * `L&amp;apos;`), so the decoded option is itself a fragment of markup, read again — its `<br>` becomes `\n`, its
 * entities are decoded. The Set code between brackets is NOT extracted here: the normalizer reads it (2.1).
 *
 * `$source` is the language of the list whose selector names the Set (`fr`, `en` — 1.2.1, ADR 0200): the list a fetch
 * reads its page from. A plain string, closed by the normalizer.
 */
final readonly class CardListSet
{
    public function __construct(
        public string $seriesId,
        public string $label,
        public string $source,
    ) {
    }

    /**
     * @return array{seriesId: string, label: string, source: string}
     */
    public function toArray(): array
    {
        return ['seriesId' => $this->seriesId, 'label' => $this->label, 'source' => $this->source];
    }
}
