<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardLanguage;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;

/**
 * One PRINTING of the normalized corpus once {@see OnePieceCardImporterValidator} has read it — one `card` row each
 * (one-piece E1/3.1, 3.1.1, ADR 0191): every value typed, the three closed vocabularies as cases of their enum.
 *
 * `$printing` (`OP15-001`, `OP15-001_p1`) is the key of the row, `$set`, `$rarity` and `$image` are those of THAT
 * printing; every other value is its card's, shared by all its printings — the text included, whatever a divergent
 * reprint prints (⚖️ E1-17) — and its `$language` (1.2.1).
 * `$keywords` are the dictionary identifiers, in corpus order, without repetition. `$english` is the card's English
 * face (1.6, E4/1.1), `null` when the English list does not serve its number.
 */
final readonly class OnePieceCardImporterRow
{
    /**
     * @param list<OnePieceColor>     $colors
     * @param list<string>            $types
     * @param list<OnePieceAttribute> $attributes
     * @param list<string>            $keywords
     */
    public function __construct(
        public string $printing,
        public string $set,
        public ?string $rarity,
        public string $image,
        public string $number,
        public OnePieceCardLanguage $language,
        public string $name,
        public OnePieceCardCategory $category,
        public array $colors,
        public array $types,
        public array $attributes,
        public ?int $power,
        public ?int $cost,
        public ?int $life,
        public ?int $counter,
        public ?string $text,
        public ?string $triggerText,
        public ?string $block,
        public array $keywords,
        public ?OnePieceEnglishFace $english = null,
    ) {
    }
}
