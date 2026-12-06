<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationCard;

/**
 * The Gigs and Street Cred family of the Cyberpunk deck analysis — cyberpunk E5/2.8,
 * `document/deck-analyse/game-model.md#gigs`.
 *
 * - `street_cred_by_turn` — the expected Street Cred (11.2.1) per turn, DICE ONLY, under the two orders side by side
 *   (ADR 0587, {@see CyberpunkGigDice}); constant from turn 6 to 10. It depends on no deck, and on no seat: both
 *   players roll in a Gig at each of their Start Phases (8.6.5), the first turn included;
 * - `street_cred_conditions` — each reading of the Street Cred the deck's CardAst carries ({@see CyberpunkGigReader}),
 *   its copies, and P(the dice alone meet it) per turn under each order, exact on the law of the sum; a threshold also
 *   carries `at_least`, P(sum ≥ N);
 * - `gig_changes` — the cards that change a Gig's value, by genre ({@see CyberpunkGigChanges}), their copies, their
 *   total printed amount (`amount_is_maximum` when one prints « up to »), the probability of having seen one;
 * - `gig_conditions` — each reading of a Gig's value, its copies, and its probability on the dice alone when they
 *   decide it, else `null` and its reason.
 *
 * Neither the changes nor the stolen Gigs are applied to a probability (`steals: not_modelled`): the dice are the six
 * of the player, rolled in one per turn. A card whose CardAst is not read whole is named in `unread`.
 */
final readonly class CyberpunkGigKpi
{
    public const string STREET_CRED_BY_TURN = 'street_cred_by_turn';
    public const string STREET_CRED_CONDITIONS = 'street_cred_conditions';
    public const string GIG_CHANGES = 'gig_changes';
    public const string GIG_CONDITIONS = 'gig_conditions';

    public const array ASSUMPTIONS = ['adr-0587', 'adr-0588', 'adr-0589'];

    /** The forms in the order they are published. */
    private const array FORMS = [
        'threshold', 'parity', 'versus_rival', 'difference_with_rival', 'other',
        'value_threshold', 'min_max', 'die', 'all', 'value_pair', 'different_values', 'rolled_min_max', 'rolled_die',
        'value_versus_card', 'value_as_amount', 'changed_gig', 'referenced_gig', 'rival_gig',
    ];

    public function __construct(
        private CyberpunkGigDice $dice = new CyberpunkGigDice(),
        private CyberpunkGigReader $reader = new CyberpunkGigReader(),
        private CyberpunkGigChanges $changes = new CyberpunkGigChanges(),
        private CyberpunkCopiesRow $rows = new CyberpunkCopiesRow(),
    ) {
    }

    /** @return array<string, array<mixed>> */
    public function payloads(CyberpunkDeckPopulation $population): array
    {
        return [
            self::STREET_CRED_BY_TURN => $this->streetCredByTurn(),
            self::STREET_CRED_CONDITIONS => $this->streetCredConditions($population),
            self::GIG_CHANGES => $this->gigChanges($population),
            self::GIG_CONDITIONS => $this->gigConditions($population),
        ];
    }

    /** @return array<string, mixed> */
    public function streetCredByTurn(): array
    {
        $orders = $this->dice->byOrder(fn (array $entered): float => array_sum(array_map(
            static fn (int $faces): float => ($faces + 1) / 2,
            $entered,
        )));
        foreach (array_keys($orders) as $order) {
            $orders[$order] = ['dice' => CyberpunkGigDice::names($order)] + $orders[$order];
        }

        return self::head(CyberpunkGigDice::RULES) + ['seat_independent' => true, 'by_order' => $orders];
    }

    /** @return array<string, mixed> */
    public function streetCredConditions(CyberpunkDeckPopulation $population): array
    {
        return self::head(['11.2.1', '11.2.2', '8.6.5', '8.6.5.1.1'])
            + ['population' => $population->mainSize()]
            + ['readings' => $this->readings($population, CyberpunkGigReading::STREET_CRED)]
            + ['unread' => CyberpunkTextKpi::unread($population)];
    }

    /** @return array<string, mixed> */
    public function gigChanges(CyberpunkDeckPopulation $population): array
    {
        $byGenre = [];
        foreach (CyberpunkGigChanges::GENRES as $genre) {
            $byGenre[$genre] = $this->genre($population, $genre);
        }

        return self::head(['6.4', '6.4.1', '6.4.2', '6.4.3', '6.5', '6.5.1', '6.7', '6.7.1'])
            + ['population' => $population->mainSize(), 'applied' => false]
            + ['any' => $this->rows->row(
                $population,
                fn (CyberpunkPopulationCard $card): bool => [] !== $this->changes->of($card->ast),
            )]
            + ['by_genre' => $byGenre, 'unread' => CyberpunkTextKpi::unread($population)];
    }

    /** @return array<string, mixed> */
    public function gigConditions(CyberpunkDeckPopulation $population): array
    {
        return self::head(['6.3', '6.3.1', '6.3.2', '6.3.3', '6.6', '6.6.1', '8.6.5', '8.6.5.1.1'])
            + ['population' => $population->mainSize(), 'changes_applied' => false]
            + ['readings' => $this->readings($population, CyberpunkGigReading::GIG)]
            + ['unread' => CyberpunkTextKpi::unread($population)];
    }

    /** @return array<string, mixed> */
    private function genre(CyberpunkDeckPopulation $population, string $genre): array
    {
        $amounts = [];
        foreach ([...$population->legends, ...$population->main] as $card) {
            $change = $this->changes->of($card->ast)[$genre] ?? null;
            if (null !== $change) {
                $amounts[$card->cardId] = $change;
            }
        }
        $row = $this->rows->row(
            $population,
            static fn (CyberpunkPopulationCard $card): bool => isset($amounts[$card->cardId]),
        );
        $total = null;
        foreach (['cards', 'legends'] as $list) {
            foreach ($row[$list] as $index => $card) {
                $row[$list][$index] += $amounts[$card['card_id']];
                $amount = $amounts[$card['card_id']]['amount'];
                $total = 'cards' === $list && null !== $amount ? ($total ?? 0) + $amount * $card['copies'] : $total;
            }
        }
        $maximum = [] !== array_filter($amounts, static fn (array $change): bool => $change['up_to']);

        return $row + ['amount_total' => $total, 'amount_is_maximum' => $maximum];
    }

    /** @return list<array<string, mixed>> */
    private function readings(CyberpunkDeckPopulation $population, string $family): array
    {
        $first = [];
        $cards = [];
        foreach ([...$population->legends, ...$population->main] as $card) {
            foreach ($this->reader->read($card->ast) as $reading) {
                if ($family !== $reading->family) {
                    continue;
                }
                $first[$reading->key()] ??= $reading;
                $cards[$reading->key()][$card->cardId] = true;
            }
        }
        uksort(
            $first,
            static fn (string $a, string $b): int => [self::rank($first[$a]), $a] <=> [self::rank($first[$b]), $b],
        );
        $rows = [];
        foreach ($first as $key => $reading) {
            $ids = $cards[$key];
            $rows[] = ['form' => $reading->form, 'params' => $reading->params, 'printed' => $reading->printed]
                + $this->rows->row(
                    $population,
                    static fn (CyberpunkPopulationCard $card): bool => isset($ids[$card->cardId]),
                )
                + $this->dice($reading);
        }

        return $rows;
    }

    /** @return array<string, mixed> the probability on the dice alone, per order and turn, or null and its reason */
    private function dice(CyberpunkGigReading $reading): array
    {
        $law = $reading->law;
        if (null === $law) {
            return ['dice_probability' => null, 'reason' => $reading->reason];
        }
        $probability = ['dice_probability' => $this->dice->byOrder(
            static fn (array $entered, ?int $rolledIn): float => CyberpunkKpiTable::round($law($entered, $rolledIn)),
        )];
        if ('threshold' === $reading->form && \is_int($reading->params['value'] ?? null)) {
            $atLeast = (new CyberpunkGigLaws())->streetCred('ge', $reading->params['value']);
            $probability['at_least'] = $this->dice->byOrder(
                static fn (array $entered): float => CyberpunkKpiTable::round($atLeast($entered)),
            );
        }

        return $probability + ['reason' => null];
    }

    private static function rank(CyberpunkGigReading $reading): int
    {
        $rank = array_search($reading->form, self::FORMS, true);

        return false === $rank ? \count(self::FORMS) : $rank;
    }

    /**
     * @param list<string> $rules
     *
     * @return array<string, mixed>
     */
    private static function head(array $rules): array
    {
        return [
            'rules' => $rules,
            'assumptions' => self::ASSUMPTIONS,
            'dice_only' => true,
            'steals' => 'not_modelled',
        ];
    }
}
