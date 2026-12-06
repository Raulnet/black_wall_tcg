<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Core\Math\Hypergeometric;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationCard;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkTurn;

/**
 * The row every KPI of the compiled text shares — cyberpunk E5/2.7, 2.8: the cards of a deck that answer a question,
 * their copies, and the probability of having SEEN at least one of them.
 *
 * - `copies` and `cards` count the MAIN deck only, the population a draw reads (7.3);
 * - `probability` is P(at least one of these copies among the 6 + T cards seen on turn T) (7.9.1, 8.6.4, ADR 0593),
 *   per seat and turn 1 to 10, exact by {@see Hypergeometric};
 * - `legends` names the Legends that answer it too: they are never drawn — they start face down in their own zone
 *   (7.7.1 to 7.7.3) — so they are listed, never counted in a probability.
 */
final readonly class CyberpunkCopiesRow
{
    public function __construct(
        private Hypergeometric $hypergeometric = new Hypergeometric(),
        private CyberpunkKpiTable $table = new CyberpunkKpiTable(),
    ) {
    }

    /**
     * @param callable(CyberpunkPopulationCard): bool $answers
     *
     * @return array<string, mixed>
     */
    public function row(CyberpunkDeckPopulation $population, callable $answers): array
    {
        $main = array_values(array_filter($population->main, $answers));
        $legends = array_values(array_filter($population->legends, $answers));

        return [
            'copies' => self::copies($main),
            'probability' => $this->seen($population, self::copies($main)),
            'cards' => array_map(self::card(...), $main),
            'legends' => array_map(self::legend(...), $legends),
        ];
    }

    /**
     * P(at least one of `$copies` among the cards seen), per seat and turn.
     *
     * @return array<string, array{by_turn: array<int, int|float>}>
     */
    public function seen(CyberpunkDeckPopulation $population, int $copies): array
    {
        $size = $population->mainSize();

        return $this->table->bySeat(fn (CyberpunkTurn $turn): float => CyberpunkKpiTable::round(
            $this->hypergeometric->atLeastOne($size, $copies, $turn->cardsSeen),
        ));
    }

    /** @param list<CyberpunkPopulationCard> $cards */
    public static function copies(array $cards): int
    {
        return array_sum(array_map(static fn (CyberpunkPopulationCard $card): int => $card->copies, $cards));
    }

    /** @return array{card_id: string, name: string, copies: int} */
    public static function card(CyberpunkPopulationCard $card): array
    {
        return ['card_id' => $card->cardId, 'name' => $card->name, 'copies' => $card->copies];
    }

    /** @return array{card_id: string, name: string} */
    public static function legend(CyberpunkPopulationCard $card): array
    {
        return ['card_id' => $card->cardId, 'name' => $card->name];
    }
}
