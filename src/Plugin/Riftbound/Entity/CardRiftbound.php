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

    /**
     * The Might Bonus printed in the lower right corner (rule 137), which "modulates the Might
     * of the card to which the card that has the Might Bonus is Attached" (137.3). Rule 150.2
     * attaches it to Equipment: "Equipment have effect text and a Might bonus."
     *
     * It sits next to `might` rather than in the CardAst artifact because it is a **printed
     * characteristic** (137.1) and not ability text — the schema says so of itself: "Printed
     * identity/cost/might/type live in the normalized card record and are cross-referenced by
     * cardId, not duplicated here."
     *
     * `0` and `null` are different answers and never collapse: 137.2 says the bonus "can be
     * +0", which 6 corpus cards print, against 1 140 that carry none at all.
     */
    #[ORM\Column(nullable: true)]
    private ?int $mightBonus = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $rulesText = null;

    /**
     * The Effect Text (rule 136) — "a separate section of text below the Rules Text" (136.1).
     *
     * A **separate column** and not an appendix to `rulesText`, for the reason the normalizer
     * carries at length: 136.2.c makes these the abilities of the card the Equipment is
     * *Attached* to, inactive otherwise (136.2.b), and 136.2.d makes "this" mean the attachment
     * where "I" means the bearer. Concatenated, `Eye of the Herald`'s "When I move" would read
     * as the gear's own Move.
     */
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $effectText = null;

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

    public function getMightBonus(): ?int
    {
        return $this->mightBonus;
    }

    public function setMightBonus(?int $mightBonus): static
    {
        $this->mightBonus = $mightBonus;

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

    public function getEffectText(): ?string
    {
        return $this->effectText;
    }

    public function setEffectText(?string $effectText): static
    {
        $this->effectText = $effectText;

        return $this;
    }

    /**
     * Normalized cost required by `DeckAnalyzer` to trace a mana curve without knowing the
     * Riftbound cost format: **the number of runes the card needs on the board**, which is
     * `max(energy, power)` and not their sum.
     *
     * A basic rune has two abilities and they are not exclusive over a turn (rule 164.2):
     *
     * - `164.2.a` — `[E]: Add 1 Energy`. The cost is exhausting, so it needs a ready rune.
     * - `164.2.b` — `Recycle this: Add 1 Power` of that rune's Domain. The cost is
     *   **recycling, not exhausting** — no `[E]` symbol — so an *already exhausted* rune
     *   still pays it. Rule 415.1.b only forbids exhausting twice; it says nothing about
     *   recycling something exhausted.
     *
     * So a card costing 12 Energy and 4 Power is paid by exhausting 12 runes for the Energy
     * and then recycling 4 of those same twelve for the Power: 12 runes, not 16. What is
     * left afterwards is 8 exhausted runes on the board, the 4 recycled ones having gone to
     * the bottom of the Rune Deck (417.1.b).
     *
     * **Power is therefore not paid in the same currency as Energy.** It does not raise the
     * runes a turn must supply; it costs runes *permanently* — board attrition, repaid only
     * by channelling again. Summing the two, which this method used to do, counted that
     * attrition as if it were a second turn of Energy and overstated every card carrying
     * Power. Measured on the corpus it moved the top end from a genuine 12 to a phantom 16,
     * which is above the whole 12-card Rune Deck (103.4.a) and made three real cards look
     * structurally uncastable.
     *
     * The `power` half still constrains *which* runes: the recycled ones must carry one of
     * the card's Domains (164.2.b.1). That is `playability()`'s question, not this one.
     */
    public function getConvertedCost(): int
    {
        return max($this->energy ?? 0, $this->power ?? 0);
    }
}
