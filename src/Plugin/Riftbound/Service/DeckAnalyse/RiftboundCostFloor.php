<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckAnalyse;

/**
 * The least a card can ever cost, and what has to happen for it to cost that.
 *
 * **A bound, never a cost.** The same discipline `payable` states at
 * [KPI 20](../../document/deck-analyse/kpi-permission.md#kpi-20) and `maxUses` at the usage
 * bound: this reads "the card *can* cost as little as this", never "it costs this". Nothing
 * here belongs in a probability, and no KPI field is computed from it — folding a ceiling into
 * a likelihood is precisely what the deck-analysis dossier forbids.
 *
 * It exists because `getConvertedCost()` reads the printed line and 27 corpus cards print a
 * cost their own text reduces, `Rhasa the Sunderer` most visibly: energy 10, in a deck where
 * over half the cards are payable on turn one. Every KPI that asks "is this payable" therefore
 * publishes a FLOOR, in one direction only — a card is never dearer than it prints.
 *
 * **Why the driver is carried and not just the floor.** Measured on the corpus: all 35
 * own-cost reductions sit behind something the offline pipeline cannot resolve — 17 a
 * condition, 9 a counted quantity, 5 an *optional* additional cost (a player's choice), 1 a
 * board statistic, 2 a triggering event. Not one lowers a printed cost on its own. A floor
 * published alone would therefore be unreadable: "Rhasa costs 1" is false without "with ten
 * cards in the trash". The pair is the answer; the number alone is a trap.
 *
 * **Components, never a converted scalar.** `energy` and `power` are reduced separately and
 * `max()` is taken afterwards, because the two are not interchangeable (rule 164.2): Rhasa's
 * text reduces Energy only, so its floor is `max(0, 1)` = one rune — of its own Domain, which
 * `powerDomains` carries. Subtracting 10 from a converted 10 would make it free, and it never
 * is.
 */
final readonly class RiftboundCostFloor
{
    /**
     * @param int          $printedEnergy   the Energy the card prints
     * @param int          $printedPower    the Power the card prints
     * @param int          $floorEnergy     the Energy left once every reduction is fully applied
     * @param int          $floorPower      the Power left, reduced only by Power-targeting reductions
     * @param list<string> $powerDomains    the Domains the remaining Power may be paid from
     *                                      (164.2.b.1) — a Power reduction naming one Domain does
     *                                      not reduce a rune of another, and dropping this is one
     *                                      of the two mistakes the step's own scoping forbids
     * @param list<array{kind: string, needed: int|null, detail: string}> $drivers
     *                                      what must hold for the floor to be reached, one entry
     *                                      per reduction. `needed` is how many of the counted
     *                                      thing it takes, and is null whenever the gate is not a
     *                                      quantity — a condition is met or not, it has no count
     */
    public function __construct(
        public int $printedEnergy,
        public int $printedPower,
        public int $floorEnergy,
        public int $floorPower,
        public array $powerDomains,
        public array $drivers,
    ) {
    }

    /** The printed cost as the rest of the project counts it — `CardRiftbound::getConvertedCost()`. */
    public function printedConverted(): int
    {
        return max($this->printedEnergy, $this->printedPower);
    }

    /**
     * The floor, converted the same way and **only at the end**. Recomputing `max()` here rather
     * than reducing a converted number is the whole point: the two currencies are reduced apart.
     */
    public function floorConverted(): int
    {
        return max($this->floorEnergy, $this->floorPower);
    }

    /**
     * Whether the card's own text can lower its cost at all.
     *
     * Read off the drivers rather than off a difference between the two costs: a reduction that
     * happens to remove nothing (a Power-only reduction on a card whose Energy dominates) is
     * still a reduction the card prints, and saying otherwise would hide it.
     */
    public function isReducible(): bool
    {
        return $this->drivers !== [];
    }
}
