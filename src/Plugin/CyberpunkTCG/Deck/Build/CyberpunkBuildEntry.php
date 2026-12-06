<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Build;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkRamVerdict;
use App\Plugin\CyberpunkTCG\Deck\Legality\CyberpunkDeckPiles;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;

/**
 * One entry of the deck builder's catalogue — cyberpunk E4/3.3: a CARD, read on its default printing (ADR 0563), the
 * sections that may take it, and whether the deck's RAM Limits admit it.
 *
 * - **A Legend is offered to `legends` only, any other card to `main` and `sideboard`** (rule 7.3: three Legend
 *   cards, a main deck of non-Legend cards; the sideboard takes any non-Legend card the builder offers).
 * - **A Legend has no RAM verdict** (`$verdict === null`): it gives the deck its limits (3.20.3), it is not bounded by
 *   them; it is admitted to `legends` unless it prints no RAM.
 * - **Any other card carries the verdict of `CyberpunkRamLimits::check()`** (3.20.5.2), the limit being the main
 *   deck's (7.3.4): `over` is refused, with its reason. The sideboard is not bounded by RAM (7.3.4 speaks of the main
 *   deck): a card over the limit may still go there, the entry says « refused » of the main deck only.
 * - **A card that prints no RAM is refused, Legend or not** (ADR 0571: unusable promo cards), with its own reason —
 *   the checklist's 7.3.4 line accuses it in any section.
 */
final readonly class CyberpunkBuildEntry
{
    public function __construct(public CardCyberpunk $card, public ?CyberpunkRamVerdict $verdict)
    {
    }

    public function isLegend(): bool
    {
        return CyberpunkDeckSection::LEGEND_TYPE === $this->card->getCardType();
    }

    /** @return list<CyberpunkDeckSection> the sections the builder offers this card to */
    public function sections(): array
    {
        return $this->isLegend()
            ? [CyberpunkDeckSection::Legends]
            : [CyberpunkDeckSection::Main, CyberpunkDeckSection::Sideboard];
    }

    /** Whether the deck's RAM Limits admit the card to the section it is offered to — never a card without RAM. */
    public function admitted(): bool
    {
        return !$this->withoutRam() && (null === $this->verdict || $this->verdict->admitted());
    }

    /** ADR 0571 — the card prints no RAM: an unusable promo card. */
    public function withoutRam(): bool
    {
        return null === $this->card->getRam();
    }

    /** Why the deck refuses it, citing the rule or the decision; null when admitted. */
    public function refusal(): ?string
    {
        if ($this->withoutRam()) {
            return 'Aucune RAM imprimée : carte promo inutilisable, refusée (ADR 0571)';
        }
        if (null === $this->verdict || $this->verdict->admitted()) {
            return null;
        }

        return sprintf(
            'RAM %d %s au-dessus de la limite %s %d (règle %s)',
            (int) $this->verdict->ram,
            $this->verdict->color->value,
            $this->verdict->color->value,
            $this->verdict->limit,
            $this->verdict->rule,
        );
    }

    /**
     * @return array{
     *     id: int, name: string, subtitle: ?string, displayName: string, type: ?string, color: ?string, cost: ?int,
     *     power: ?int, ram: ?int, image: ?string, sections: list<string>, admitted: bool,
     *     verdict: array{fit: string, color: string, ram: ?int, limit: int, rule: string}|null, refusal: ?string
     * }
     */
    public function toArray(): array
    {
        $displayName = (string) $this->card->getName();
        [$name, $subtitle] = CyberpunkDeckPiles::split($displayName);

        return [
            'id' => (int) $this->card->getId(),
            'name' => $name,
            'subtitle' => $subtitle,
            'displayName' => $displayName,
            'type' => $this->card->getCardType(),
            'color' => $this->card->getColor(),
            'cost' => $this->card->getCost(),
            'power' => $this->card->getPower(),
            'ram' => $this->card->getRam(),
            'image' => $this->card->getImgUrl(),
            'sections' => array_map(static fn (CyberpunkDeckSection $s): string => $s->value, $this->sections()),
            'admitted' => $this->admitted(),
            'verdict' => null === $this->verdict ? null : [
                'fit' => $this->verdict->fit->value,
                'color' => $this->verdict->color->value,
                'ram' => $this->verdict->ram,
                'limit' => $this->verdict->limit,
                'rule' => $this->verdict->rule,
            ],
            'refusal' => $this->refusal(),
        ];
    }
}
