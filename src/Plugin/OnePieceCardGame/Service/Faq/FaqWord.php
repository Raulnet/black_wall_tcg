<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\Faq;

/**
 * One word of a FAQ PDF as `pdftotext -bbox-layout` places it (one-piece E4/5.4): its text, unescaped, the page it is
 * on (from 1), and its box in points. Only `xMin`, `yMin` and `xMax` are read — a cell's text is left-aligned and its
 * lines share their `yMin`.
 */
final readonly class FaqWord
{
    public function __construct(
        public float $x,
        public float $y,
        public float $xMax,
        public string $text,
        public int $page = 1,
    ) {
    }
}
