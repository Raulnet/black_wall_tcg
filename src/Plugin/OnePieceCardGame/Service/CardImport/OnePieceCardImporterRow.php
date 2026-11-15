<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;

/**
 * One card of the normalized corpus once {@see OnePieceCardImporterValidator} has read it: every value typed, the
 * three closed vocabularies as cases of their enum (one-piece E1/3.1). `$rarity` and `$image` are those of the BASE
 * printing (relevé de la 1.2); `$keywords` are the dictionary identifiers, in corpus order, without repetition.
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
        public string $number,
        public string $set,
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
        public ?string $rarity,
        public string $image,
    ) {
    }
}
