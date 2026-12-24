<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Played;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkCopyEntry;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkCopyLimit;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkRamFit;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkRamLimits;

/**
 * The deck requirements of 7.3 on a presented deck — cyberpunk E8/2.2, over the printed corpus and never a database.
 * Each fault cites its rule, read in `document/RULE_Cyberpunk_TCG_EN_2026.md` (révision « NOV 17, 2026 »):
 *
 * - 7.3 — « *contains 3 Legend cards and a "main deck" of 40-50 non-Legend cards* »: three Legends, every card of the
 *   `legends` section a Legend, no Legend in the main deck;
 * - 7.3.1 — no two Legends of one NAME (3.9.4), by the plugin's {@see CyberpunkCopyLimit};
 * - 7.3.2 — 40 to 50 cards in the main deck;
 * - 7.3.3 — three copies of one `Name: Subtitle` at most in the main deck AND the sideboard together, by
 *   {@see CyberpunkCopyLimit} fed both (its `COUNTED_SECTIONS`): the builder's count (ADR 0569), held for a game
 *   too (ADR 0676); a fault accuses the lines of both sections;
 * - 7.3.4 — each main-deck card within the RAM Limit of its colour (3.20.5.2), by the plugin's
 *   {@see CyberpunkRamLimits}; a Legend or main-deck card that prints no RAM is refused (ADR 0571). The sideboard,
 *   which no game plays (ADR 0664), is read for 7.3.3 alone.
 *
 * <a id="ce-qu-il-reprend"></a>
 * **What it reuses of the builder's legality, and why not the rest.** `CyberpunkCopyLimit` and `CyberpunkRamLimits`
 * are pure and are called as they are: the SAME readings of 7.3.1, 7.3.3 and 3.20. `CyberpunkConstructionChecks` and
 * `CyberpunkRamCheck` read `CardCyberpunk` and `DeckCard` (Doctrine) and answer `LegalityCheck` (the Core), where a
 * list is read here without either, so their counts — three Legends, the type of a section, 40 to 50 — are written again
 * here over {@see DeckLine}, a few lines each. 7.3.5 (none in the corpus, held by the builder's test), 7.3.6 (the
 * format's legality, `card_legality`) and 7.3.7 (sleeves) are not read: out of the scope of the fiche.
 */
final readonly class DeckRequirements
{
    public const int LEGENDS = 3;
    public const int MAIN_MIN = 40;
    public const int MAIN_MAX = 50;

    public function __construct(
        private CyberpunkCopyLimit $copies = new CyberpunkCopyLimit(),
        private CyberpunkRamLimits $ram = new CyberpunkRamLimits(),
    ) {
    }

    /**
     * @param list<DeckLine> $lines the lines of a list, resolved, the sideboard's included
     *
     * @return list<DeckFault> empty when the deck follows 7.3
     */
    public function faults(array $lines): array
    {
        return [...$this->sections($lines), ...$this->copyFaults($lines), ...$this->ramFaults($lines)];
    }

    /**
     * 7.3 and 7.3.2: the two parts, by count and by type.
     *
     * @param list<DeckLine> $lines
     *
     * @return list<DeckFault>
     */
    private function sections(array $lines): array
    {
        $legends = self::of($lines, CyberpunkDeckSection::Legends);
        $main = self::of($lines, CyberpunkDeckSection::Main);
        $faults = [];
        if (self::LEGENDS !== self::count($legends)) {
            $faults[] = new DeckFault('7.3', 'legend_count', self::numbers($legends), sprintf(
                '%d Legend card(s), a deck contains %d',
                self::count($legends),
                self::LEGENDS,
            ));
        }
        $notLegends = array_values(array_filter($legends, static fn (DeckLine $l): bool => !$l->card->isLegend()));
        if ([] !== $notLegends) {
            $faults[] = new DeckFault('7.3', 'not_a_legend', self::numbers($notLegends), 'not a Legend card');
        }
        $inMain = array_values(array_filter($main, static fn (DeckLine $l): bool => $l->card->isLegend()));
        if ([] !== $inMain) {
            $faults[] = new DeckFault('7.3', 'legend_in_main', self::numbers($inMain), 'a Legend in the main deck');
        }
        $size = self::count($main);
        if ($size < self::MAIN_MIN || $size > self::MAIN_MAX) {
            $faults[] = new DeckFault('7.3.2', 'main_size', self::numbers($main), sprintf(
                'a main deck of %d cards, not %d to %d',
                $size,
                self::MAIN_MIN,
                self::MAIN_MAX,
            ));
        }

        return $faults;
    }

    /**
     * 7.3.1 and 7.3.3, by the plugin's copy limit.
     *
     * @param list<DeckLine> $lines
     *
     * @return list<DeckFault>
     */
    private function copyFaults(array $lines): array
    {
        $entries = array_map(
            static fn (DeckLine $l): CyberpunkCopyEntry => new CyberpunkCopyEntry(
                $l->section,
                $l->card->name,
                $l->card->subtitle,
                $l->quantity,
            ),
            $lines,
        );
        $faults = [];
        foreach ($this->copies->check($entries) as $violation) {
            $copies = CyberpunkCopyLimit::RULE_COPIES === $violation->rule;
            $sections = $copies ? CyberpunkCopyLimit::COUNTED_SECTIONS : [CyberpunkDeckSection::Legends];
            $named = array_values(array_filter(
                $lines,
                static fn (DeckLine $l): bool => \in_array($l->section, $sections, true)
                    && \in_array($l->card->displayName(), $violation->cards, true),
            ));
            $code = $copies ? 'copies' : 'legend_names';
            $faults[] = new DeckFault($violation->rule, $code, self::numbers($named), $violation->message());
        }

        return $faults;
    }

    /**
     * 7.3.4: the RAM Limits the Legends give (3.20.5.1), each main-deck card within its colour's (3.20.5.2), and no
     * card without RAM (ADR 0571).
     *
     * @param list<DeckLine> $lines
     *
     * @return list<DeckFault>
     */
    private function ramFaults(array $lines): array
    {
        $rams = [];
        foreach (self::of($lines, CyberpunkDeckSection::Legends) as $line) {
            if ($line->card->isLegend()) {
                array_push($rams, ...array_fill(0, $line->quantity, $line->card->ram()));
            }
        }
        $limits = $this->ram->limits($rams);
        $over = [];
        foreach (self::of($lines, CyberpunkDeckSection::Main) as $line) {
            $ram = $line->card->ram();
            $fit = null === $ram ? null : $this->ram->check($limits, $ram->color, $ram->amount)->fit;
            if (CyberpunkRamFit::Over === $fit) {
                $over[] = $line;
            }
        }
        $noRam = array_values(array_filter(
            $lines,
            static fn (DeckLine $l): bool => CyberpunkDeckSection::Sideboard !== $l->section && null === $l->card->ram(),
        ));
        $faults = [];
        if ([] !== $over) {
            $faults[] = new DeckFault('7.3.4', 'ram_over', self::numbers($over), 'over the RAM Limit of its colour');
        }
        if ([] !== $noRam) {
            $faults[] = new DeckFault('7.3.4', 'no_ram', self::numbers($noRam), 'a card without RAM (ADR 0571)');
        }

        return $faults;
    }

    /**
     * @param list<DeckLine> $lines
     *
     * @return list<DeckLine>
     */
    private static function of(array $lines, CyberpunkDeckSection $section): array
    {
        return array_values(array_filter($lines, static fn (DeckLine $l): bool => $l->section === $section));
    }

    /** @param list<DeckLine> $lines */
    private static function count(array $lines): int
    {
        return array_sum(array_map(static fn (DeckLine $l): int => $l->quantity, $lines));
    }

    /**
     * @param list<DeckLine> $lines
     *
     * @return list<int>
     */
    private static function numbers(array $lines): array
    {
        return array_map(static fn (DeckLine $l): int => $l->lineNumber, $lines);
    }
}
