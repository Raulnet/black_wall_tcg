<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationCard;

/**
 * `ast_status` and `cost_changes` — cyberpunk E5/2.7, `document/deck-analyse/game-model.md#texte-compile`.
 *
 * - `ast_status` — the copies of the deck by the card-level status of their CardAst compiled in memory (ADR 0584):
 *   `complete`, `partial`, `unparsed`, `empty` (the schema's closed list), the main deck and the Legends apart,
 *   and every card that is neither `complete` nor `empty` NAMED: what the analysis reads of it is incomplete;
 * - `cost_changes` — the cards whose CardAst changes a cost, COUNTED and never applied to the budget (11.11.3,
 *   11.11.4: a reduction never goes under 1 €$, a card played for free pays nothing), by kind of the CardAst:
 *   `this_card` — a cost of this card or of this effect, changed or replaced (`ability.costChanges`, 10.19.1,
 *   11.1.2.1); `another` — the cost of another card or action (`costChange` on an instruction: « Play your first
 *   CYBERWARE Gear each turn for -3 €$ », « Rivals must pay +2 €$ to use {Go Solo} »); `free` — something played or
 *   called for free (`free: true`). A card can be in several kinds; `any` counts it once.
 */
final readonly class CyberpunkAstKpi
{
    public const string AST_STATUS = 'ast_status';
    public const string COST_CHANGES = 'cost_changes';

    /** The card-level statuses of the CardAst schema, in its order. */
    public const array STATUSES = ['complete', 'partial', 'unparsed', 'empty'];

    public const array COST_KINDS = ['this_card', 'another', 'free'];

    public function __construct(private CyberpunkCopiesRow $rows = new CyberpunkCopiesRow())
    {
    }

    /** @return array<string, array<mixed>> */
    public function payloads(CyberpunkDeckPopulation $population): array
    {
        return [
            self::AST_STATUS => $this->astStatus($population),
            self::COST_CHANGES => $this->costChanges($population),
        ];
    }

    /** @return array<string, mixed> */
    public function astStatus(CyberpunkDeckPopulation $population): array
    {
        $notComplete = [];
        foreach (['legends' => $population->legends, 'main' => $population->main] as $section => $cards) {
            foreach ($cards as $card) {
                if ('complete' !== $card->astStatus()) {
                    $notComplete[] = CyberpunkCopiesRow::card($card)
                        + ['section' => $section, 'status' => $card->astStatus()];
                }
            }
        }

        return [
            'rules' => [],
            'assumptions' => ['adr-0584'],
            'main' => self::byStatus($population->main),
            'legends' => self::byStatus($population->legends),
            'not_complete' => $notComplete,
        ];
    }

    /** @return array<string, mixed> */
    public function costChanges(CyberpunkDeckPopulation $population): array
    {
        $kinds = [];
        foreach (self::COST_KINDS as $kind) {
            $kinds[$kind] = $this->rows->row(
                $population,
                static fn (CyberpunkPopulationCard $card): bool => \in_array($kind, self::kinds($card->ast), true),
            );
        }

        return [
            'rules' => ['10.19.1', '11.1.1', '11.1.2.1', '11.11.3', '11.11.4'],
            'assumptions' => ['adr-0584', 'adr-0593'],
            'applied' => false,
            'population' => $population->mainSize(),
            'any' => $this->rows->row(
                $population,
                static fn (CyberpunkPopulationCard $card): bool => [] !== self::kinds($card->ast),
            ),
            'by_kind' => $kinds,
            'unread' => CyberpunkTextKpi::unread($population),
        ];
    }

    /**
     * The kinds of cost change a CardAst carries, each once, in the order of {@see self::COST_KINDS}.
     *
     * @return list<string>
     */
    public static function kinds(mixed $node): array
    {
        $found = [];
        self::walk($node, $found);

        return array_values(array_intersect(self::COST_KINDS, array_keys($found)));
    }

    /** @param array<string, true> $found */
    private static function walk(mixed $node, array &$found): void
    {
        if (!\is_array($node)) {
            return;
        }
        if (\is_array($node['costChanges'] ?? null) && [] !== $node['costChanges']) {
            $found['this_card'] = true;
            foreach ($node as $key => $child) {
                if ('costChanges' !== $key) {
                    self::walk($child, $found);
                }
            }

            return;
        }
        if (($node['kind'] ?? null) === 'instruction' && \is_array($node['costChange'] ?? null)) {
            $found['another'] = true;
        }
        if (($node['kind'] ?? null) === 'instruction' && true === ($node['free'] ?? null)) {
            $found['free'] = true;
        }
        foreach ($node as $child) {
            self::walk($child, $found);
        }
    }

    /**
     * @param list<CyberpunkPopulationCard> $cards
     *
     * @return array<string, int>
     */
    private static function byStatus(array $cards): array
    {
        $statuses = array_fill_keys(self::STATUSES, 0);
        foreach ($cards as $card) {
            $statuses[$card->astStatus()] = ($statuses[$card->astStatus()] ?? 0) + $card->copies;
        }

        return $statuses;
    }
}
