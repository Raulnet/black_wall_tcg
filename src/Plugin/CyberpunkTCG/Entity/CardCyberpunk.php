<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Entity;

use App\Core\Card\Entity\Card;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Cyberpunk TCG side of the CTI `card` table (`card_cyberpunk`, discriminator `cyberpunk_tcg`) — cyberpunk E1/1.1.
 *
 * **One row per PRINTING** (ADR 0502): every version of a card — normal, alternative, retail, beta, each language —
 * is a row of its own, in its own Set. What counts "per card" counts by `$sourceCardId`, the id the source gives the
 * card all its printings share.
 *
 * **`Card::$originId` is the printing's Set and collection number** (`welcometonightcityretail-fr-012`, ADR 0509,
 * ADR 0510), unique in the game; **`$collectorNumber` is the number alone** (`012`, `β012`), indexed to filter by it,
 * unique only within a Set: 349 numbers for 867 printings, 75 of them carried by several cards (cyberpunk E1/1.2's
 * survey). The printing's id in the source is `$printingId`, the import's key and its image's file name. **One printing per card is its
 * default one** (`$defaultPrinting`, the source's `printing_id`); the others are its variants.
 *
 * The columns are what the harvest carries, as the source names them; no rule of this game is implemented, so none
 * is cited. A null is "the source prints none" (a Legend has no cost in 21 cases), never "unknown".
 *
 * **`$keywords` are read in the English text, not in the source's `keywords` field**, which is empty on every card
 * (ADR 0503): every term printed between braces (`{Blocker}`), in the order of the text, once — and every such term
 * is a keyword, with no sorting by the rules (ADR 0504).
 *
 * **`$rulesText` is the text PRINTED on this printing** (French on a French printing), `$referenceRulesText` the
 * card's official English text, the same on all its printings (ADR 0206's stance: English is the reference).
 */
#[ORM\Entity]
#[ORM\Table(name: 'card_cyberpunk')]
#[ORM\Index(name: 'idx_card_cyberpunk_printing_id', columns: ['printing_id'])]
#[ORM\Index(name: 'idx_card_cyberpunk_source_card_id', columns: ['source_card_id'])]
#[ORM\Index(name: 'idx_card_cyberpunk_collector_number', columns: ['collector_number'])]
class CardCyberpunk extends Card
{
    /**
     * The printing's id in the source (a UUID): the import's key, and the file name of its image. Unique WITHIN A GAME,
     * which the importer holds; not a unique index, since `game_id` lives on `card` and not on this table.
     */
    #[ORM\Column(length: 64)]
    private ?string $printingId = null;

    /** True on the one printing the source serves as the card's default (`printing_id`); false on a variant. */
    #[ORM\Column(options: ['default' => false])]
    private bool $defaultPrinting = false;

    /** The id the source gives the CARD (a UUID), shared by all its printings. */
    #[ORM\Column(length: 64)]
    private ?string $sourceCardId = null;

    /** The card's readable id in the source (`cb-v-streetkid`), shared by all its printings. */
    #[ORM\Column(length: 128)]
    private ?string $externalId = null;

    /** The collection number alone (`005a`, `β005a`), unique only within a Set — what a filter by number reads. */
    #[ORM\Column(length: 32)]
    private ?string $collectorNumber = null;

    /** The language of this printing (`en`, `fr`): the name and the printed text are in it. */
    #[ORM\Column(length: 8)]
    private ?string $language = null;

    #[ORM\Column(length: 32)]
    private ?string $color = null;

    #[ORM\Column(length: 32)]
    private ?string $cardType = null;

    /**
     * Named so because `Card` already owns a `$classifications` collection (the Core's shared vocabulary).
     *
     * @var list<string>
     */
    #[ORM\Column(type: Types::JSON)]
    private array $printedClassifications = [];

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $keywords = [];

    #[ORM\Column(nullable: true)]
    private ?int $cost = null;

    #[ORM\Column(nullable: true)]
    private ?int $power = null;

    #[ORM\Column(nullable: true)]
    private ?int $ram = null;

    #[ORM\Column]
    private bool $eddiable = false;

    /** The rarity of this printing, which differs from the card's in 254 printings (`Iconic Legend`…). */
    #[ORM\Column(length: 32)]
    private ?string $rarity = null;

    #[ORM\Column(length: 128, nullable: true)]
    private ?string $artist = null;

    /** Null on every printing harvested on 2026-12-02; kept because the source names the field. */
    #[ORM\Column(length: 32, nullable: true)]
    private ?string $finish = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $rulesText = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $referenceRulesText = null;

    /**
     * The AST facets of the card (cyberpunk E2/5.1, `Ast/CyberpunkAstFacets`), the same on all its printings: the
     * braced keywords, the genres of its abilities, the verbs of its instructions — dictionary ids, sorted. Derived by
     * the import from the compiled artifact, never typed in; `null` is « never derived » (a base migrated before its
     * next import), `[]` « derived, none ».
     *
     * @var list<string>|null
     */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $astKeywords = null;

    /** @var list<string>|null */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $astGenres = null;

    /** @var list<string>|null */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $astVerbs = null;

    /**
     * The card's legality per FORMAT as the source gives it (`{"sealed": "legal", "standard": "legal"}`), the same on
     * all its printings — cyberpunk E4/3.1, read by the deck checklist for rule 7.3.6. A characteristic the import
     * derives from the corpus and rewrites at every run, like the cost; it is NOT the Core's per-format list, which is
     * curated by hand and which no import writes. `null` is « never derived » (a base migrated before its next import).
     *
     * @var array<string, string>|null
     */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $legalities = null;

    /**
     * The cost as one integer, for a reader that does not know this game (`.agent/plugin.md`): the printed cost, and 0
     * when the card prints none — the 21 Legends without a cost.
     */
    public function getConvertedCost(): int
    {
        return $this->cost ?? 0;
    }

    /**
     * Every characteristic, read in one call — the importer compares and writes them as a whole.
     *
     * @return array<string, mixed>
     */
    public function characteristics(): array
    {
        return [
            'printingId' => $this->printingId,
            'defaultPrinting' => $this->defaultPrinting,
            'sourceCardId' => $this->sourceCardId,
            'externalId' => $this->externalId,
            'collectorNumber' => $this->collectorNumber,
            'language' => $this->language,
            'color' => $this->color,
            'cardType' => $this->cardType,
            'printedClassifications' => $this->printedClassifications,
            'keywords' => $this->keywords,
            'cost' => $this->cost,
            'power' => $this->power,
            'ram' => $this->ram,
            'eddiable' => $this->eddiable,
            'rarity' => $this->rarity,
            'artist' => $this->artist,
            'finish' => $this->finish,
            'rulesText' => $this->rulesText,
            'referenceRulesText' => $this->referenceRulesText,
            'astKeywords' => $this->astKeywords,
            'astGenres' => $this->astGenres,
            'astVerbs' => $this->astVerbs,
            'legalities' => $this->legalities,
        ];
    }

    /**
     * Writes the characteristics {@see characteristics()} names; a key it does not name is refused.
     *
     * @param array<string, mixed> $values
     */
    public function setCharacteristics(array $values): static
    {
        foreach ($values as $field => $value) {
            if (!\array_key_exists($field, $this->characteristics())) {
                throw new \InvalidArgumentException(\sprintf('Caractéristique inconnue : « %s ».', $field));
            }
            $this->{$field} = $value;
        }

        return $this;
    }

    public function getPrintingId(): ?string
    {
        return $this->printingId;
    }

    public function getCollectorNumber(): ?string
    {
        return $this->collectorNumber;
    }

    public function isDefaultPrinting(): bool
    {
        return $this->defaultPrinting;
    }

    public function getSourceCardId(): ?string
    {
        return $this->sourceCardId;
    }

    public function getLanguage(): ?string
    {
        return $this->language;
    }

    /** @return list<string> */
    public function getKeywords(): array
    {
        return $this->keywords;
    }

    public function getCost(): ?int
    {
        return $this->cost;
    }

    public function getPower(): ?int
    {
        return $this->power;
    }

    /** `Legend`, `Unit`, `Gear` or `Program` — what a deck's section is checked against (rule 7.3). */
    public function getCardType(): ?string
    {
        return $this->cardType;
    }

    public function getColor(): ?string
    {
        return $this->color;
    }

    public function getRam(): ?int
    {
        return $this->ram;
    }

    /**
     * Whether the card prints a Sell Tag (rule 3.12.1): a card in hand that has one may be sold as an action, and a
     * face-up Legend without one cannot be spent for 1 €$ (3.12.2, 5.7.2.2). The source's `is_eddiable`, as printed.
     */
    public function isEddiable(): bool
    {
        return $this->eddiable;
    }

    /** @return array<string, string>|null format => the source's value (`legal`, `not-legal`); null: never derived */
    public function getLegalities(): ?array
    {
        return $this->legalities;
    }
}
