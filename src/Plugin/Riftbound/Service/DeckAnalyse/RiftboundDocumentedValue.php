<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckAnalyse;

/**
 * One number a document publishes about one deck, with everything needed to measure it
 * again: which deck, which KPI payload, which field inside it, and what the document claims.
 *
 * `$decimals` carries the **precision the document chose**, not a tolerance chosen here. A
 * table printing `+0,500` is claiming three decimals and nothing more; comparing it to
 * `0.4999997` at six would report a drift the reader could not see, and comparing it at two
 * would hide one they could. The published precision is the only defensible tolerance,
 * because it is the only one the document itself asserts.
 */
final readonly class RiftboundDocumentedValue
{
    public function __construct(
        public string $document,
        public int $line,
        public string $deck,
        public string $kpi,
        public string $path,
        public float $published,
        public int $decimals,
    ) {
    }

    public function reference(): string
    {
        return sprintf('%s:%d', $this->document, $this->line);
    }

    public function field(): string
    {
        return sprintf('%s.%s', $this->kpi, $this->path);
    }

    /**
     * Rounds a measured value to the published precision before comparing. Both sides are
     * rounded: the document's own number is re-rounded too, so a table that printed `0,50`
     * for a field carrying three decimals is compared as `0,50`, never as `0,500`.
     */
    public function matches(float $measured): bool
    {
        return round($measured, $this->decimals) === round($this->published, $this->decimals);
    }

    public function format(float $value): string
    {
        return number_format($value, $this->decimals, ',', '');
    }
}
