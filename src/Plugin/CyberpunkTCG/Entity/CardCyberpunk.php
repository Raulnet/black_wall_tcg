<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Entity;

use App\Core\Card\Entity\Card;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Cyberpunk TCG side of the CTI `card` table (`card_cyberpunk`, discriminator `cyberpunk_tcg`) — cyberpunk E1/1.1.
 *
 * **One row per PRINTING** (ADR 0502): `Card::$originId` is the printing's id in the source, and every version of a
 * card — normal, alternative, retail, beta, each language — is a row of its own, in its own Set. What counts "per
 * card" counts by `$sourceCardId`, the id the source gives the card all its printings share.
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
class CardCyberpunk extends Card
{
    /** The id the source gives the CARD (a UUID), shared by all its printings. */
    #[ORM\Column(length: 64)]
    private ?string $sourceCardId = null;

    /** The card's readable id in the source (`cb-v-streetkid`), shared by all its printings. */
    #[ORM\Column(length: 128)]
    private ?string $externalId = null;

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
}
