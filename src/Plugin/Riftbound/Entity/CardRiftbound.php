<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Entity;

use App\Core\Card\Entity\Card;
use Doctrine\ORM\Mapping as ORM;

/**
 * Riftbound side of the CTI `card` table, fed from
 * `Resources/Cards/cards.normalized.json` (one row per normalized card).
 *
 * The cost format is game-specific, so it stays out of the parent (`.agent/database.md`):
 * here it is the `energy` + `power` pair, normalized by `getConvertedCost()`. Domains and
 * classifications (card types, super types, tags) are not here either — they are shared
 * vocabularies carried by `Card::getDomains()` and `Card::getClassifications()`.
 */
#[ORM\Entity]
#[ORM\Table(name: 'card_riftbound')]
class CardRiftbound extends Card
{
    /** Printed code such as `UNL-131/219`. */
    #[ORM\Column(length: 32)]
    private ?string $publicCode = null;

    /** Rarity id of the closed vocabulary: common, uncommon, rare, epic, showcase. */
    #[ORM\Column(length: 32)]
    private ?string $rarity = null;

    /** Generic part of the cost; null when the card has no printed energy cost. */
    #[ORM\Column(nullable: true)]
    private ?int $energy = null;

    /** Domain power requirement; null when the card asks for none. */
    #[ORM\Column(nullable: true)]
    private ?int $power = null;

    /** Only units have a printed might. */
    #[ORM\Column(nullable: true)]
    private ?int $might = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $rulesText = null;

    public function getPublicCode(): ?string
    {
        return $this->publicCode;
    }

    public function setPublicCode(string $publicCode): static
    {
        $this->publicCode = $publicCode;

        return $this;
    }

    public function getRarity(): ?string
    {
        return $this->rarity;
    }

    public function setRarity(string $rarity): static
    {
        $this->rarity = $rarity;

        return $this;
    }

    public function getEnergy(): ?int
    {
        return $this->energy;
    }

    public function setEnergy(?int $energy): static
    {
        $this->energy = $energy;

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

    public function getMight(): ?int
    {
        return $this->might;
    }

    public function setMight(?int $might): static
    {
        $this->might = $might;

        return $this;
    }

    public function getRulesText(): ?string
    {
        return $this->rulesText;
    }

    public function setRulesText(?string $rulesText): static
    {
        $this->rulesText = $rulesText;

        return $this;
    }

    /**
     * Normalized cost required by `DeckAnalyzer` to trace a mana curve without knowing
     * the Riftbound cost format: total energy plus the power requirement.
     */
    public function getConvertedCost(): int
    {
        return ($this->energy ?? 0) + ($this->power ?? 0);
    }
}
