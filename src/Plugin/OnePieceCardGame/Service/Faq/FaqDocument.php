<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\Faq;

/**
 * One FAQ PDF the official page links (one-piece E4/5.4): its name (`qa_op06`, the file name without `.pdf`), its
 * absolute URL with the revision suffix the page writes (`?20240419`), the revision as the page's `<time datetime>`
 * says it (`2024-04-19`), and the title of its tile (`BOOSTER PACK -WINGS OF THE CAPTAIN- [OP-06]`).
 */
final readonly class FaqDocument
{
    public function __construct(
        public string $name,
        public string $url,
        public string $revision,
        public string $title,
    ) {
    }
}
