<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkTurnModel;

/**
 * What a hand and a redraw are worth from the weights of ONE position, and the ultimate hand of a plan (cyberpunk
 * E18/2.3, `document/playbook/README.md#main-repioche`). It derives no weight, it reads them.
 *
 * **A missing weight is `null`, never zero**: what needs it has no value.
 */
final readonly class HandWeights
{
    /** @var array<string, int|float|null> every card of the main deck, in its order */
    private array $weights;

    /** @param array<string, int|float|null> $weights by card; a card of the list that is not there has none */
    public function __construct(private DeckDraws $draws, array $weights)
    {
        $of = [];
        foreach (array_keys($draws->copies) as $card) {
            $of[$card] = $weights[$card] ?? null;
        }
        $this->weights = $of;
    }

    /** @return list<string> the cards of the list that have no weight */
    public function unweighed(): array
    {
        return array_keys($this->weights, null, true);
    }

    /** @param list<string> $hand cards of the list; a second copy counts for nothing */
    public function value(array $hand): int|float|null
    {
        $sum = 0;
        foreach (array_unique($hand) as $card) {
            if (null === $this->weights[$card]) {
                return null;
            }
            $sum += $this->weights[$card];
        }

        return DeckDraws::written($sum, DeckDraws::VALUE);
    }

    /**
     * The average of {@see self::value()} over every hand of six cards of the list, exact without listing one: the
     * average of a sum is the sum of the averages, so a card brings its weight times its chance to be there
     * (`document/playbook/README.md#calcul-main`).
     */
    public function redraw(): int|float|null
    {
        $sum = 0;
        foreach ($this->weights as $card => $weight) {
            if (null === $weight) {
                return null;
            }
            $sum += $weight * $this->draws->opening([$card]);
        }

        return DeckDraws::written($sum, DeckDraws::VALUE);
    }

    /**
     * @param array<string, mixed> $plan
     *
     * @return array{cards: list<string>|null, chance: int|float|null} the heaviest first, then in byte order;
     *                                                                 no card when all its pieces are Legends
     */
    public function ultimate(array $plan): array
    {
        $pieces = array_values(array_intersect(
            array_keys($this->weights),
            array_merge(...array_column($plan['steps'], 'pool')),
        ));
        if (\count($pieces) > CyberpunkTurnModel::OPENING_HAND && [] !== array_intersect($pieces, $this->unweighed())) {
            return ['cards' => null, 'chance' => null];
        }
        usort($pieces, fn (string $one, string $other): int
            => [$this->weights[$other] ?? -\INF, $one] <=> [$this->weights[$one] ?? -\INF, $other]);
        $cards = \array_slice($pieces, 0, CyberpunkTurnModel::OPENING_HAND);

        return ['cards' => $cards, 'chance' => DeckDraws::written($this->draws->opening($cards), DeckDraws::CHANCE)];
    }
}
