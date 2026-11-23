<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;

/**
 * One card NUMBER of a measured deck and what the KPI read of it — one-piece E3/2.1.
 *
 * The copies are summed over every printing of the number (ADR 0191: two printings of one number are the same card,
 * 2.14, 5.1.2.3). The characteristics are those of the FIRST printing met in the deck: two printings of a number
 * share their characteristics in the rules, and only their language may make the printed types differ (ADR 0200).
 *
 * Every field is a column of `CardOnePiece`, copied as stored: a null is « this card prints none » (its docblock),
 * never « unknown ». The English name and types (added by the E3/2.9) are read only by the KPI that match a card
 * against a description of the compiled text, which is English (ADR 0206). `$hasTrigger` says only that a
 * `[Déclenchement]` box is printed (2.11) — no effect text is read.
 */
final readonly class OnePiecePopulationCard
{
    /**
     * @param list<OnePieceColor>     $colors
     * @param list<string>            $types
     * @param list<OnePieceAttribute> $attributes
     * @param list<string>            $keywords     identifiers of the plugin's keyword dictionary
     * @param list<string>            $englishTypes the types of the English face (ADR 0208), empty without one
     */
    public function __construct(
        public string $number,
        public int $copies,
        public ?OnePieceCardCategory $category,
        public array $colors,
        public array $types,
        public array $attributes,
        public ?int $cost,
        public ?int $power,
        public ?int $counter,
        public bool $hasTrigger,
        public array $keywords,
        public ?string $englishName = null,
        public array $englishTypes = [],
    ) {
    }

    public static function of(CardOnePiece $card, int $copies): self
    {
        $trigger = $card->getTriggerText();

        return new self(
            (string) $card->getCardNumber(),
            $copies,
            $card->getCategory(),
            $card->getColors(),
            $card->getTypes(),
            $card->getAttributes(),
            $card->getCost(),
            $card->getPower(),
            $card->getCounter(),
            $trigger !== null && trim($trigger) !== '',
            $card->getKeywords(),
            $card->getEnglishName(),
            array_map('strval', $card->getEnglishTypes() ?? []),
        );
    }
}
