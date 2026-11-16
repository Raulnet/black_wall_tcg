<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Entity;

use App\Core\Card\Entity\Card;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * One Piece Card Game side of the CTI `card` table (`card_one_piece`, discriminator `one_piece`).
 *
 * Every column is a characteristic the chapter 2 of the Règles complètes (version 1.2.1) puts on a card, each with
 * the rule that founds it. The name (2.1) is the CTI root's `name`. What the rules say has no bearing on play gets no
 * column: the copyright notice (2.12.1), the illustration (2.16.1) and the illustrator's name (2.17.1).
 *
 * **Rarity (2.13) and the block symbol (2.15) are kept although the rules say the same of them** (2.13.1, 2.15.1:
 * « aucune incidence sur la manière de jouer »): they are what a catalogue filters on, and the block is what
 * tournament formats rotate on — a rule outside this rulebook.
 *
 * **Nullability follows the category, and the rules say which**: only Leader and Character have a power (2.6.2),
 * only Character, Event and Stage have a cost (2.7.5), only the Leader has a Life (2.9.3), only the Character has a
 * Counter (2.10.2), only Leader and Character have attributes (2.5.5). A null is "this card prints none", never
 * "unknown".
 *
 * Colours and attributes are closed vocabularies of the plugin, stored as JSON lists of their values; types and
 * keywords are open lists of strings here (the keyword vocabulary is the plugin's dictionary, not this entity's).
 * Mapping a source value to a case is the normalizer's job.
 *
 * **`$language` is not a characteristic of the rules**: it says in which language the corpus prints the name, the
 * text and the types of this row (one-piece E1/1.2.1, ADR 0199, ADR 0200) — two rows of different languages do not
 * share their types, and a reader that compares them must know it.
 */
#[ORM\Entity]
#[ORM\Table(name: 'card_one_piece')]
class CardOnePiece extends Card
{
    /**
     * The card number (2.14), such as `OP16-001`. 2.14.2 bounds a deck to 4 cards sharing it, so it is the identity
     * a deck is built against — not the row id, since a parallel printing shares its card's number.
     */
    #[ORM\Column(length: 32)]
    private ?string $cardNumber = null;

    /** The category (2.2), one of the five of 2.2.2. */
    #[ORM\Column(length: 16, enumType: OnePieceCardCategory::class)]
    private ?OnePieceCardCategory $category = null;

    /**
     * The colours (2.3): every card has at least one (2.3.2), some have several (2.3.4).
     *
     * @var list<string> values of OnePieceColor
     */
    #[ORM\Column(type: Types::JSON)]
    private array $colors = [];

    /**
     * The types (2.4), as printed; several are separated by a slash on the card (2.4.2), one entry each here.
     *
     * @var list<string>
     */
    #[ORM\Column(type: Types::JSON)]
    private array $types = [];

    /**
     * The attributes (2.5): empty for any card that is neither a Leader nor a Character (2.5.5).
     *
     * @var list<string> values of OnePieceAttribute
     */
    #[ORM\Column(type: Types::JSON)]
    private array $attributes = [];

    /** The printed power (2.6); Leader and Character only (2.6.2). */
    #[ORM\Column(nullable: true)]
    private ?int $power = null;

    /** The printed cost (2.7); Character, Event and Stage only (2.7.5) — a Leader and a DON!! card have none. */
    #[ORM\Column(nullable: true)]
    private ?int $cost = null;

    /** The printed Life value (2.9); Leader only (2.9.3). */
    #[ORM\Column(nullable: true)]
    private ?int $life = null;

    /**
     * The printed Counter value (2.10); Character only (2.10.2). A Character may print none either: the source
     * renders `-` for it, which is a null here.
     */
    #[ORM\Column(nullable: true)]
    private ?int $counter = null;

    /** The card text (2.8), its effects. */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $text = null;

    /**
     * The `[Déclenchement]` text (2.11). 2.11.2 makes it part of the card text; it has its own column because the
     * card prints it in a separate box and 2.11.1 gives it a moment of its own (a Life card taken as damage).
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $triggerText = null;

    /** The rarity (2.13) as printed: `L`, `C`, `UC`, `R`, `SR`, `SEC`, `SP CARD`, `TR` on the measured Set. */
    #[ORM\Column(length: 16, nullable: true)]
    private ?string $rarity = null;

    /**
     * The block symbol (2.15). A short string and not an integer: the source prints `5`, `4`, `3` and `X`.
     */
    #[ORM\Column(length: 4, nullable: true)]
    private ?string $block = null;

    /**
     * The keywords the card prints, as identifiers of the plugin's keyword dictionary.
     *
     * @var list<string>
     */
    #[ORM\Column(type: Types::JSON)]
    private array $keywords = [];

    /** The language its name, text and types are printed in, in the corpus (1.2.1, ADR 0200). */
    #[ORM\Column(length: 2, enumType: OnePieceCardLanguage::class)]
    private OnePieceCardLanguage $language = OnePieceCardLanguage::French;

    /**
     * **The English face** of the card (one-piece E4/1.1, ADR 0208): name, types, text and `[Trigger]` text as the
     * English list prints them — what the compiler reads (ADR 0206), never what a screen shows. The same on every
     * printing of a number (ADR 0191); for a card the corpus only knows in English, its own name, types and texts.
     * `$englishName` is `null` exactly when the English list does not serve the number, and the three others with it.
     */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $englishName = null;

    /** @var list<string>|null */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $englishTypes = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $englishText = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $englishTriggerText = null;

    /**
     * The printed cost (2.7), or `0` for a card that prints none — a Leader or a DON!! card (2.7.5).
     */
    public function getConvertedCost(): int
    {
        return $this->cost ?? 0;
    }

    public function getCardNumber(): ?string
    {
        return $this->cardNumber;
    }

    public function setCardNumber(string $cardNumber): static
    {
        $this->cardNumber = $cardNumber;

        return $this;
    }

    public function getCategory(): ?OnePieceCardCategory
    {
        return $this->category;
    }

    public function setCategory(OnePieceCardCategory $category): static
    {
        $this->category = $category;

        return $this;
    }

    /** @return list<OnePieceColor> */
    public function getColors(): array
    {
        return array_map(OnePieceColor::from(...), $this->colors);
    }

    /** @param list<OnePieceColor> $colors */
    public function setColors(array $colors): static
    {
        $this->colors = array_map(static fn (OnePieceColor $color): string => $color->value, $colors);

        return $this;
    }

    /** @return list<string> */
    public function getTypes(): array
    {
        return $this->types;
    }

    /** @param list<string> $types */
    public function setTypes(array $types): static
    {
        $this->types = $types;

        return $this;
    }

    /** @return list<OnePieceAttribute> */
    public function getAttributes(): array
    {
        return array_map(OnePieceAttribute::from(...), $this->attributes);
    }

    /** @param list<OnePieceAttribute> $attributes */
    public function setAttributes(array $attributes): static
    {
        $this->attributes = array_map(
            static fn (OnePieceAttribute $attribute): string => $attribute->value,
            $attributes,
        );

        return $this;
    }

    public function getPower(): ?int
    {
        return $this->power;
    }

    public function setPower(?int $power): static
    {
        $this->power = $power;

        return $this;
    }

    public function getCost(): ?int
    {
        return $this->cost;
    }

    public function setCost(?int $cost): static
    {
        $this->cost = $cost;

        return $this;
    }

    public function getLife(): ?int
    {
        return $this->life;
    }

    public function setLife(?int $life): static
    {
        $this->life = $life;

        return $this;
    }

    public function getCounter(): ?int
    {
        return $this->counter;
    }

    public function setCounter(?int $counter): static
    {
        $this->counter = $counter;

        return $this;
    }

    public function getText(): ?string
    {
        return $this->text;
    }

    public function setText(?string $text): static
    {
        $this->text = $text;

        return $this;
    }

    public function getTriggerText(): ?string
    {
        return $this->triggerText;
    }

    public function setTriggerText(?string $triggerText): static
    {
        $this->triggerText = $triggerText;

        return $this;
    }

    public function getRarity(): ?string
    {
        return $this->rarity;
    }

    public function setRarity(?string $rarity): static
    {
        $this->rarity = $rarity;

        return $this;
    }

    public function getBlock(): ?string
    {
        return $this->block;
    }

    public function setBlock(?string $block): static
    {
        $this->block = $block;

        return $this;
    }

    /** @return list<string> */
    public function getKeywords(): array
    {
        return $this->keywords;
    }

    /** @param list<string> $keywords */
    public function setKeywords(array $keywords): static
    {
        $this->keywords = $keywords;

        return $this;
    }

    public function getLanguage(): OnePieceCardLanguage
    {
        return $this->language;
    }

    public function setLanguage(OnePieceCardLanguage $language): static
    {
        $this->language = $language;

        return $this;
    }

    public function getEnglishName(): ?string
    {
        return $this->englishName;
    }

    public function setEnglishName(?string $englishName): static
    {
        $this->englishName = $englishName;

        return $this;
    }

    /** @return list<string>|null */
    public function getEnglishTypes(): ?array
    {
        return $this->englishTypes;
    }

    /** @param list<string>|null $englishTypes */
    public function setEnglishTypes(?array $englishTypes): static
    {
        $this->englishTypes = $englishTypes;

        return $this;
    }

    public function getEnglishText(): ?string
    {
        return $this->englishText;
    }

    public function setEnglishText(?string $englishText): static
    {
        $this->englishText = $englishText;

        return $this;
    }

    public function getEnglishTriggerText(): ?string
    {
        return $this->englishTriggerText;
    }

    public function setEnglishTriggerText(?string $englishTriggerText): static
    {
        $this->englishTriggerText = $englishTriggerText;

        return $this;
    }
}
