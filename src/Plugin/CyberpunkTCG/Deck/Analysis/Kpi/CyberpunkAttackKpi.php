<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Core\Math\Hypergeometric;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstFacets;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationCard;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkSeat;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkTurn;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkTurnModel;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;

/**
 * `attackers`, `steal_power` and `reactions` — cyberpunk E5/2.7, `document/deck-analyse/game-model.md#lag` and `#vol`.
 *
 * - `attackers` — P(on turn T, a Unit of the main deck can attack): a Unit enters with Lag and cannot attack the turn
 *   it is played (4.7, 11.3.1.1), Lag ends at the end of each turn (11.3.2), so it attacks on turn T if it was seen and
 *   affordable on turn T − 1 — its printed cost at most the €$ ceiling of that turn (ADR 0580); a Unit that carries
 *   `{Adrenaline}` attacks the turn it is played (11.27.1, 11.27.2), seen and affordable on turn T. A STATIC reading
 *   of the cards seen: no €$ is spent on another card, no cost change is applied, the opponent does not exist. The
 *   event is exact on one shuffle (`reading: static_on_cards_seen`). The Legends with `{Go Solo}` attack the turn they
 *   are played too (11.29.1); never drawn, they are listed with the first turn their printed cost fits the ceiling,
 *   the call (11.14.1) not counted (ADR 0583);
 * - `steal_power` — the main deck's Unit copies by the Gigs their PRINTED power steals: 0 for power 0 (9.20.1.1),
 *   ⌊P / 10⌋ + 1 from power 1 (9.20.1.2); `two_or_more` is the row of the Units of printed power 10 or more. The
 *   power of the Gear and of effects (3.17.2) is not read;
 * - `reactions` — the cards that carry `{Blocker}` (11.28) and `{Quick}` (11.30), the two ways to answer an attack,
 *   their copies and the probability of having seen one.
 */
final readonly class CyberpunkAttackKpi
{
    public const string ATTACKERS = 'attackers';
    public const string STEAL_POWER = 'steal_power';
    public const string REACTIONS = 'reactions';

    private const string UNIT = 'Unit';

    public function __construct(
        private Hypergeometric $hypergeometric = new Hypergeometric(),
        private CyberpunkKpiTable $table = new CyberpunkKpiTable(),
        private CyberpunkCopiesRow $rows = new CyberpunkCopiesRow(),
        private CyberpunkTurnModel $turns = new CyberpunkTurnModel(),
    ) {
    }

    /** @return array<string, array<mixed>> */
    public function payloads(CyberpunkDeckPopulation $population): array
    {
        return [
            self::ATTACKERS => $this->attackers($population),
            self::STEAL_POWER => $this->stealPower($population),
            self::REACTIONS => $this->reactions($population),
        ];
    }

    /** @return array<string, mixed> */
    public function attackers(CyberpunkDeckPopulation $population): array
    {
        $units = self::units($population);
        $adrenaline = array_values(array_filter($units, self::hasAdrenaline(...)));

        return [
            'rules' => ['4.7', '11.3.1.1', '11.3.2', '11.27.1', '11.27.2', '11.29.1'],
            'assumptions' => ['adr-0580', 'adr-0583', 'adr-0593'],
            'reading' => 'static_on_cards_seen',
            'population' => $population->mainSize(),
            'units' => CyberpunkCopiesRow::copies($units),
            'adrenaline_units' => array_map(CyberpunkCopiesRow::card(...), $adrenaline),
            'by_seat' => $this->table->bySeat(
                fn (CyberpunkTurn $turn): float => CyberpunkKpiTable::round($this->canAttack($population, $turn)),
            ),
            'go_solo_legends' => $this->goSoloLegends($population),
        ];
    }

    /** @return array<string, mixed> */
    public function stealPower(CyberpunkDeckPopulation $population): array
    {
        $bySteals = [];
        $noPower = 0;
        foreach (self::units($population) as $card) {
            if (null === $card->power) {
                $noPower += $card->copies;
                continue;
            }
            $steals = self::steals($card->power);
            $bySteals[$steals] = ($bySteals[$steals] ?? 0) + $card->copies;
        }
        ksort($bySteals);
        $rows = [];
        foreach ($bySteals as $steals => $copies) {
            $rows[] = ['steals' => $steals, 'copies' => $copies];
        }

        return [
            'rules' => ['3.17.2', '9.20.1', '9.20.1.1', '9.20.1.2'],
            'assumptions' => ['adr-0593'],
            'printed_power_only' => true,
            'population' => $population->mainSize(),
            'by_steals' => $rows,
            'no_power' => $noPower,
            'two_or_more' => $this->rows->row(
                $population,
                static fn (CyberpunkPopulationCard $card): bool => self::UNIT === $card->type
                    && null !== $card->power && self::steals($card->power) >= 2,
            ),
        ];
    }

    /** @return array<string, mixed> */
    public function reactions(CyberpunkDeckPopulation $population): array
    {
        $carries = static fn (string $keyword): \Closure => static fn (CyberpunkPopulationCard $card): bool
            => \in_array($keyword, CyberpunkAstFacets::of($card->ast)[CyberpunkAstFacets::KEYWORDS], true);

        return [
            'rules' => ['11.28', '11.28.1', '11.28.2', '11.30', '11.30.1', '11.30.2'],
            'assumptions' => ['adr-0584', 'adr-0593'],
            'population' => $population->mainSize(),
            'blocker' => $this->rows->row($population, $carries('blocker')),
            'quick' => $this->rows->row($population, $carries('quick')),
        ];
    }

    /** The Gigs a Unit of power P steals: 0 for 0 (9.20.1.1), ⌊P / 10⌋ + 1 from 1 (9.20.1.2). */
    public static function steals(int $power): int
    {
        return $power <= 0 ? 0 : intdiv($power, 10) + 1;
    }

    /**
     * P(a Unit seen and affordable on turn T − 1, or a `{Adrenaline}` Unit seen and affordable on turn T): on one
     * shuffle, 1 − P(none of the first set among the cards seen on T − 1) × P(none of the `{Adrenaline}` ones among
     * the cards drawn since).
     */
    private function canAttack(CyberpunkDeckPopulation $population, CyberpunkTurn $turn): float
    {
        $size = $population->mainSize();
        $before = 1 === $turn->turn ? null : $this->turns->turn($turn->seat, $turn->turn - 1);
        $seenBefore = null === $before ? 0 : $before->cardsSeen;
        $lagged = null === $before ? 0 : self::affordable($population, $before->ceiling(), false);
        $quick = self::affordable($population, $turn->ceiling(), true);
        $none = $this->hypergeometric->none($size, $lagged + $quick, $seenBefore)
            * $this->hypergeometric->none($size - $seenBefore, $quick, $turn->cardsSeen - $seenBefore);

        return 1.0 - $none;
    }

    /** The main deck's Unit copies with (or without) `{Adrenaline}` whose printed cost is at most the ceiling. */
    private static function affordable(CyberpunkDeckPopulation $population, int $ceiling, bool $adrenaline): int
    {
        $copies = 0;
        foreach (self::units($population) as $card) {
            if (null !== $card->cost && $card->cost <= $ceiling && self::hasAdrenaline($card) === $adrenaline) {
                $copies += $card->copies;
            }
        }

        return $copies;
    }

    /** @return list<array<string, mixed>> */
    private function goSoloLegends(CyberpunkDeckPopulation $population): array
    {
        $legends = [];
        foreach ($population->legends as $card) {
            $keywords = CyberpunkAstFacets::of($card->ast)[CyberpunkAstFacets::KEYWORDS];
            if (CyberpunkDeckSection::LEGEND_TYPE !== $card->type || !\in_array('go_solo', $keywords, true)) {
                continue;
            }
            $firstTurn = [];
            foreach (CyberpunkSeat::cases() as $seat) {
                $firstTurn[$seat->value] = self::firstAffordable($this->table->turns($seat), $card->cost);
            }
            $legends[] = CyberpunkCopiesRow::legend($card) + ['cost' => $card->cost, 'first_turn' => $firstTurn];
        }

        return $legends;
    }

    /** @param list<CyberpunkTurn> $turns */
    private static function firstAffordable(array $turns, ?int $cost): ?int
    {
        foreach ($turns as $turn) {
            if (null !== $cost && $cost <= $turn->ceiling()) {
                return $turn->turn;
            }
        }

        return null;
    }

    /** @return list<CyberpunkPopulationCard> */
    private static function units(CyberpunkDeckPopulation $population): array
    {
        return array_values(array_filter(
            $population->main,
            static fn (CyberpunkPopulationCard $card): bool => self::UNIT === $card->type,
        ));
    }

    private static function hasAdrenaline(CyberpunkPopulationCard $card): bool
    {
        return \in_array('adrenaline', CyberpunkAstFacets::of($card->ast)[CyberpunkAstFacets::KEYWORDS], true);
    }
}
