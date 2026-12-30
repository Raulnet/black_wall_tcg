<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

/**
 * **Keep or change, and what a hand opens**, computed from the playbook of a list alone (cyberpunk E18/2.3,
 * `document/playbook/README.md#main-reponse`): no database, no campaign. Built once by playbook, then asked as often
 * as needed.
 *
 * It writes no weight and no plan. What the book also holds of them, the redraw, the ultimate and the functional hands,
 * is computed again from the weights and the plans, so there is one source of each.
 *
 * @phpstan-import-type Opened from PlanReach
 * @phpstan-import-type Belief from PlanReach
 *
 * @phpstan-type Answer array{
 *     weights: string, plans: string, decision: string, value: int|float|null, redraw: int|float|null,
 *     unweighed: list<string>, functional: bool|null, opened: list<Opened>, beliefs: list<Belief>,
 * }
 */
final readonly class Mulligan
{
    public const string KEEP = 'keep';
    public const string CHANGE = 'mulligan';
    public const string UNMEASURED = 'unmeasured';

    private const string GENERALIST = 'generalist';

    private DeckDraws $draws;

    /**
     * @param array<string, mixed> $playbook one that has `plans` and `hands`
     *
     * @throws \InvalidArgumentException it has not
     */
    public function __construct(private array $playbook)
    {
        if (!isset($playbook['plans'], $playbook['hands'])) {
            throw new \InvalidArgumentException(\sprintf(
                'Le playbook de `%s` n\'a pas ses plans et ses mains : rien ne les a dérivés.',
                $playbook['deck']['list'],
            ));
        }
        $this->draws = new DeckDraws(array_column($playbook['hands']['cards'], 'copies', 'card'));
    }

    /**
     * @return Answer
     *
     * @throws \InvalidArgumentException it is no hand of this list before its first turn, each fault named
     */
    public function answer(AskedHand $asked): array
    {
        $faults = $asked->faults($this->draws->copies, $this->playbook['deck']['legends']);
        if ([] !== $faults) {
            throw new \InvalidArgumentException(\sprintf('La main est refusée : %s.', implode(' ; ', $faults)));
        }
        $weighed = $this->source('hands', $asked);
        $planned = $this->source('plans', $asked);
        $weights = $this->weights($weighed, $asked->position);
        $value = $weights->value($asked->hand);
        $redraw = $weights->redraw();
        $reach = new PlanReach($this->draws, $this->at('plans', $planned, $asked->position)['plans'] ?? []);
        // Written beside the plans; when no hand is, only the weights of the answer are left to range their pieces.
        $beside = 'weighed' === $this->at('hands', $planned, $asked->position)['answer'];

        return [
            'weights' => $weighed,
            'plans' => $planned,
            'decision' => match (true) {
                null === $value || null === $redraw => self::UNMEASURED,
                $value >= $redraw => self::KEEP,
                default => self::CHANGE,
            },
            'value' => $value,
            'redraw' => $redraw,
            'unweighed' => $weights->unweighed(),
            'functional' => $this->functional($asked),
            'opened' => $reach->opened($asked, $beside ? $this->weights($planned, $asked->position) : $weights),
            'beliefs' => $reach->beliefs($asked),
        ];
    }

    /** Whether the hand opens the first generalist plan; `null` when none is written. */
    private function functional(AskedHand $asked): ?bool
    {
        $plan = $this->at('plans', self::GENERALIST, $asked->position)['plans'][0] ?? null;

        return null === $plan ? null : [] === array_diff($plan['steps'][0]['pool'], $asked->held());
    }

    private function weights(string $source, string $position): HandWeights
    {
        $answer = $this->at('hands', $source, $position);

        return new HandWeights($this->draws, array_column($answer['cards'] ?? [], 'weight', 'card'));
    }

    /** The signature, or all the opponents when this position against it is not written. */
    private function source(string $part, AskedHand $asked): string
    {
        $signature = $asked->signature ?? self::GENERALIST;

        return 'weighed' === $this->at($part, $signature, $asked->position)['answer'] ? $signature : self::GENERALIST;
    }

    /** @return array<string, mixed> what `plans` or `hands` says there, `unwritten` for a signature it has no row of */
    private function at(string $part, string $source, string $position): array
    {
        if (self::GENERALIST === $source) {
            return $this->playbook[$part][self::GENERALIST][$position];
        }
        foreach ($this->playbook[$part]['matchups'] as $matchup) {
            if ($source === $matchup['signature']) {
                return $matchup[$position];
            }
        }

        return PlayWeight::UNWRITTEN;
    }
}
