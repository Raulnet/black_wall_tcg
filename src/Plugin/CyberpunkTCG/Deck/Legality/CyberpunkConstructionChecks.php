<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Legality;

use App\Core\Deck\Legality\LegalityCheck;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkCopyLimit;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkCopyViolation;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;

/**
 * The deck requirements of rule 7.3 that count cards — cyberpunk E4/3.1. Each line cites its rule, read in
 * `document/RULE_Cyberpunk_TCG_EN_2026.md` (révision « NOV 17, 2026 »):
 *
 * - 7.3 — « contains 3 Legend cards and a “main deck” of 40-50 non-Legend cards » (two lines: the Legends, and no
 *   Legend in the main deck);
 * - 7.3.1 — « You cannot use multiple Legends with the same name » ({@see CyberpunkCopyLimit});
 * - 7.3.2 — « no fewer than 40 and no more than 50 cards »;
 * - 7.3.3 — « more than three (3) copies of a card with an identical name and subtitle » ({@see CyberpunkCopyLimit},
 *   the sideboard counted with the main deck: reading A of E4/2.3, open).
 *
 * **The sideboard is counted, not checked** (reading A of E4/1.1, open): no rule fixes its size, so its line is OPEN
 * and appears only when the deck has one — a deck without a sideboard has nothing to say about it.
 */
final readonly class CyberpunkConstructionChecks
{
    public const string RULE_DECK = '7.3';

    /** 7.3 — « contains 3 Legend cards ». */
    public const int LEGENDS = 3;

    public const string RULE_MAIN_SIZE = '7.3.2';

    /** 7.3.2 — « no fewer than 40 and no more than 50 cards ». */
    public const int MAIN_MIN = 40;

    public const int MAIN_MAX = 50;

    public function __construct(private CyberpunkCopyLimit $copyLimit)
    {
    }

    /** @return list<LegalityCheck> */
    public function checks(CyberpunkDeckPiles $piles): array
    {
        $violations = $this->copyLimit->check($piles->copyEntries());

        $checks = [
            $this->legends($piles),
            $this->legendNames($piles, $violations),
            $this->mainSize($piles),
            $this->noLegendInMain($piles),
            $this->copies($piles, $violations),
        ];
        $sideboard = $this->sideboard($piles);

        return null === $sideboard ? $checks : [...$checks, $sideboard];
    }

    private function legends(CyberpunkDeckPiles $piles): LegalityCheck
    {
        $count = $piles->size(CyberpunkDeckSection::Legends);
        $wrong = $this->ids($piles, CyberpunkDeckSection::Legends, false);
        $label = [] === $wrong
            ? sprintf('Legends : %d (exactement %d)', $count, self::LEGENDS)
            : sprintf('Legends : %d, dont %d carte(s) qui ne sont pas des Legends', $count, \count($wrong));

        return new LegalityCheck(
            $label,
            self::LEGENDS === $count && [] === $wrong ? LegalityCheck::PASS : LegalityCheck::FAIL,
            self::RULE_DECK,
            $wrong,
            'legends',
            $count,
            self::LEGENDS,
        );
    }

    /** @param list<CyberpunkCopyViolation> $violations */
    private function legendNames(CyberpunkDeckPiles $piles, array $violations): LegalityCheck
    {
        $faults = $this->of($violations, CyberpunkCopyLimit::RULE_LEGEND_NAMES);
        $label = [] === $faults
            ? 'Legends : aucun nom en double'
            : 'Legends du même nom : '.implode(' ; ', array_map(
                static fn (CyberpunkCopyViolation $v): string => sprintf('%s (%s)', $v->key, implode(', ', $v->cards)),
                $faults,
            ));

        return new LegalityCheck(
            $label,
            [] === $faults ? LegalityCheck::PASS : LegalityCheck::FAIL,
            CyberpunkCopyLimit::RULE_LEGEND_NAMES,
            $piles->idsOfNames(array_merge([], ...array_map(static fn ($v): array => $v->cards, $faults))),
            'legendNames',
            \count($faults),
            0,
        );
    }

    private function mainSize(CyberpunkDeckPiles $piles): LegalityCheck
    {
        $count = $piles->size(CyberpunkDeckSection::Main);

        return new LegalityCheck(
            sprintf('Main deck : %d cartes (%d à %d)', $count, self::MAIN_MIN, self::MAIN_MAX),
            $count >= self::MAIN_MIN && $count <= self::MAIN_MAX ? LegalityCheck::PASS : LegalityCheck::FAIL,
            self::RULE_MAIN_SIZE,
            [],
            'mainSize',
            $count,
            sprintf('%d-%d', self::MAIN_MIN, self::MAIN_MAX),
        );
    }

    private function noLegendInMain(CyberpunkDeckPiles $piles): LegalityCheck
    {
        $legends = $this->ids($piles, CyberpunkDeckSection::Main, true);

        return new LegalityCheck(
            [] === $legends
                ? 'Main deck : aucune Legend'
                : sprintf('Main deck : %d Legend(s), il ne porte que des non-Legends', \count($legends)),
            [] === $legends ? LegalityCheck::PASS : LegalityCheck::FAIL,
            self::RULE_DECK,
            $legends,
            'mainLegends',
            \count($legends),
            0,
        );
    }

    /** @param list<CyberpunkCopyViolation> $violations */
    private function copies(CyberpunkDeckPiles $piles, array $violations): LegalityCheck
    {
        $faults = $this->of($violations, CyberpunkCopyLimit::RULE_COPIES);
        $label = [] === $faults
            ? sprintf('Exemplaires : %d au plus par nom et sous-titre', CyberpunkCopyLimit::MAX_COPIES)
            : 'Exemplaires au-delà de '.CyberpunkCopyLimit::MAX_COPIES.' : '.implode(' ; ', array_map(
                static fn (CyberpunkCopyViolation $v): string => sprintf('%s ×%d', $v->key, $v->count),
                $faults,
            ));

        return new LegalityCheck(
            $label,
            [] === $faults ? LegalityCheck::PASS : LegalityCheck::FAIL,
            CyberpunkCopyLimit::RULE_COPIES,
            $piles->idsOfNames(array_map(static fn (CyberpunkCopyViolation $v): string => $v->key, $faults)),
            'copies',
            \count($faults),
            0,
        );
    }

    /** OPEN: 1.7.1 names the side deck and no rule defines it; null when the deck has none. */
    private function sideboard(CyberpunkDeckPiles $piles): ?LegalityCheck
    {
        $count = $piles->size(CyberpunkDeckSection::Sideboard);
        if (0 === $count) {
            return null;
        }

        return new LegalityCheck(
            sprintf('Sideboard : %d carte(s), compté et non contrôlé — aucune règle n\'en fixe la taille', $count),
            LegalityCheck::OPEN,
            null,
            [],
            'sideboard',
            $count,
            null,
        );
    }

    /**
     * @param list<CyberpunkCopyViolation> $violations
     *
     * @return list<CyberpunkCopyViolation>
     */
    private function of(array $violations, string $rule): array
    {
        return array_values(array_filter(
            $violations,
            static fn (CyberpunkCopyViolation $v): bool => $v->rule === $rule,
        ));
    }

    /** @return list<int> the ids of the section's cards that are (`$legend`) or are not Legends */
    private function ids(CyberpunkDeckPiles $piles, CyberpunkDeckSection $section, bool $legend): array
    {
        $ids = [];
        foreach ($piles->section($section) as $line) {
            if ((CyberpunkDeckSection::LEGEND_TYPE === $line['card']->getCardType()) === $legend) {
                $ids[] = (int) $line['card']->getId();
            }
        }

        return $ids;
    }
}
