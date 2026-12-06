<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Legality;

use App\Core\Deck\Legality\LegalityCheck;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkColor;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckRamLimits;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkRam;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkRamFit;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkRamLimits;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;

/**
 * Rule 7.3.4 — « Your main deck may only include cards within its RAM Limits » — cyberpunk E4/3.1, by
 * {@see CyberpunkRamLimits} (3.20.4, 3.20.5.1, 3.20.5.2).
 *
 * The limits are those of the Legends of the `legends` section that ARE Legends (a misplaced card is the 7.3 line's
 * fault, not a source of RAM). Every main-deck card is compared to the limit of its colour; the line accuses the cards
 * over it. The sideboard is not bounded by the limits: 7.3.4 speaks of the main deck.
 *
 * **A card that prints no RAM is refused wherever it is in the deck** (ADR 0571: the three cards of the corpus without
 * RAM — Guts, and the Legends David Martinez and Rebecca — are unusable promo cards; « une carte sans RAM dans un
 * deck fait rougir la checklist »): the line fails and accuses it, its label giving its own reason, never « over ».
 */
final readonly class CyberpunkRamCheck
{
    public const string RULE = '7.3.4';

    public function __construct(private CyberpunkRamLimits $ramLimits)
    {
    }

    public function check(CyberpunkDeckPiles $piles): LegalityCheck
    {
        $limits = $this->limits($piles);
        $over = $this->over($piles, $limits);
        $noRam = [];
        foreach ($piles->all() as $line) {
            if (null === $line['card']->getRam()) {
                $noRam[(int) $line['card']->getId()] = (string) $line['card']->getName();
            }
        }
        $shown = implode(', ', array_map(
            static fn (string $color, int $limit): string => $color.' '.$limit,
            array_keys($limits->toArray()),
            $limits->toArray(),
        ));
        $label = sprintf('Limites de RAM : %s — %s', $shown, [] === $over
            ? 'aucune carte du main deck au-dessus'
            : 'au-dessus : '.implode(' ; ', $over));
        if ([] !== $noRam) {
            $label .= ' ; sans RAM, carte(s) promo refusée(s) (ADR 0571) : '.implode(', ', $noRam);
        }

        return new LegalityCheck(
            $label,
            [] === $over && [] === $noRam ? LegalityCheck::PASS : LegalityCheck::FAIL,
            self::RULE,
            array_values(array_unique([...array_keys($over), ...array_keys($noRam)])),
            'ramLimits',
            \count($over) + \count($noRam),
            0,
        );
    }

    /** @return array<int, string> the main-deck cards over the limit of their colour, by id */
    private function over(CyberpunkDeckPiles $piles, CyberpunkDeckRamLimits $limits): array
    {
        $over = [];
        foreach ($piles->section(CyberpunkDeckSection::Main) as $line) {
            $color = CyberpunkColor::tryFrom((string) $line['card']->getColor());
            if (null === $color) {
                continue;
            }
            $verdict = $this->ramLimits->check($limits, $color, $line['card']->getRam());
            if (CyberpunkRamFit::Over === $verdict->fit) {
                $over[(int) $line['card']->getId()] = sprintf(
                    '%s (%s %d > %d)',
                    $line['card']->getName(),
                    $color->value,
                    (int) $verdict->ram,
                    $verdict->limit,
                );
            }
        }

        return $over;
    }

    /**
     * The RAM Limits the Legends of the `legends` section give (3.20.5.1), the ones this line compares to — also read
     * by the deck page, which shows them colour by colour (cyberpunk E4/5.1).
     */
    public function limits(CyberpunkDeckPiles $piles): CyberpunkDeckRamLimits
    {
        return $this->ramLimits->limits($this->legendRams($piles));
    }

    /** @return list<?CyberpunkRam> the RAM of each Legend of the `legends` section, once per copy */
    private function legendRams(CyberpunkDeckPiles $piles): array
    {
        $rams = [];
        foreach ($piles->section(CyberpunkDeckSection::Legends) as $line) {
            $card = $line['card'];
            if (CyberpunkDeckSection::LEGEND_TYPE !== $card->getCardType()) {
                continue;
            }
            for ($copy = 0; $copy < $line['quantity']; ++$copy) {
                $rams[] = $this->ram($card);
            }
        }

        return $rams;
    }

    private function ram(CardCyberpunk $card): ?CyberpunkRam
    {
        $color = CyberpunkColor::tryFrom((string) $card->getColor());

        return null === $color || null === $card->getRam() ? null : new CyberpunkRam($color, $card->getRam());
    }
}
