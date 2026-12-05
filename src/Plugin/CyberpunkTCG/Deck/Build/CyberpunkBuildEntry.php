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
 *   them; it is always admitted to `legends`.
 * - **Any other card carries the verdict of `CyberpunkRamLimits::check()`** (3.20.5.2), the limit being the main
 *   deck's (7.3.4): `over` is refused, with its reason; `no_ram` is admitted and said so — reading A of the E4/2.2
 *   question, the one the checklist follows. The sideboard is not bounded by RAM (7.3.4 speaks of the main deck): a
 *   refused card may still go there, the entry says « refused » of the main deck only.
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

    /** Whether the deck's RAM Limits admit the card to the section it is offered to — a Legend always. */
    public function admitted(): bool
    {
        return null === $this->verdict || $this->verdict->admitted();
    }

    /** Why the main deck refuses it, citing the rule; null when admitted. */
    public function refusal(): ?string
    {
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
