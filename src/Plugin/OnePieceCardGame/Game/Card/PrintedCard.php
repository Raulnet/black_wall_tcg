<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Card;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * What a card PRINTS, as the engine reads it: the characteristics a rule needs, never its text.
 *
 * The category (2.2) and the colours (2.3) reuse the plugin's closed vocabularies (`Entity/`, plain enums with no
 * Doctrine). `life` is the Leader's Life value (read by 5.2.1.7); `cost`, `power` and `counter` are null where the
 * card prints none. `attributes` (2.5) are the corpus' identifiers (`sagesse`), `types` (2.4) and `name` (2.1) the
 * ENGLISH face's (ADR 0208): the artefact's references are English texts, so a condition compares English to English.
 * The engine never stores them in a state (E5-5): it reads them here, by card number.
 */
#[Draft]
final readonly class PrintedCard
{
    /**
     * @param list<OnePieceColor> $colors
     * @param list<string>        $attributes
     * @param list<string>        $types
     */
    public function __construct(
        public string $number,
        public OnePieceCardCategory $category,
        public array $colors,
        public ?int $life = null,
        public ?int $cost = null,
        public ?int $power = null,
        public ?int $counter = null,
        public array $attributes = [],
        public array $types = [],
        public ?string $name = null,
    ) {
    }

    /** 5.1.2.2, as the plugin's deck legality reads it: at least one colour of this card is one of the other's. */
    public function sharesAColourWith(self $other): bool
    {
        foreach ($this->colors as $colour) {
            if (in_array($colour, $other->colors, true)) {
                return true;
            }
        }

        return false;
    }
}
