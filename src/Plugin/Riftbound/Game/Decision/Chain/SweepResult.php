<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

/**
 * **La réponse d'un balayage terminal** — portes 1 et 2 (guideline §7.1, `12-9-17` §8 (a)). Ce type porte une réponse,
 * il ne la calcule pas : le balayage est `TerminalSweep` (E3/3.5), qui joue sur des copies avec un adversaire qui passe
 * (⚖️ E3-8).
 *
 * <a id="bornes"></a>
 * ## Ce que la réponse porte, et ce qu'elle ne porte pas
 *
 * Le balayage est borné par le **but** ({@see SweepGoal}) et par le **budget du tour** — les réservations, finies par
 * règle (RFT-IA-007). La réponse dit donc ce qui a borné : `budgetSpent` nomme **en mots** la dimension du budget
 * épuisée (« runes », « cards »…), `null` quand aucune ne l'a été. Elle ne porte **aucun compteur** de positions
 * visitées ni de profondeur atteinte, et c'est voulu : un tel nombre inviterait à le plafonner, le plafond que la fiche
 * écarte. Un test lit la source de ce fichier pour le tenir.
 *
 * <a id="coherence"></a>
 * ## La cohérence se tient à la construction
 *
 * - `found` porte une séquence **non vide** (les identifiants d'action, dans l'ordre du jeu) et aucun motif ;
 * - `not_found` porte une séquence **vide** et un motif fermé ({@see self::REASONS}) : `not_active` (le balayage ne
 *   s'est pas activé, `N(s) > 1`), `budget_exhausted` (chaque branche a épuisé le budget, qui est alors nommé),
 *   `no_goal_action` (aucune action ne rapprochait du but) ;
 * - `uncertain` est la réponse de la **porte 2** quand la main adverse, inconnue, pourrait ouvrir le point (cartes à
 *   coût nul dans la plage, ⚖️ E3-8) : elle n'est **jamais** `found`, jamais `not_active`, jamais pour notre point.
 */
final readonly class SweepResult
{
    public const REASON_NOT_ACTIVE = 'not_active';
    public const REASON_BUDGET_EXHAUSTED = 'budget_exhausted';
    public const REASON_NO_GOAL_ACTION = 'no_goal_action';

    /** Le vocabulaire fermé des motifs d'un `not_found`, que `TerminalSweep` (3.5) écrira. */
    public const REASONS = [
        self::REASON_NOT_ACTIVE,
        self::REASON_BUDGET_EXHAUSTED,
        self::REASON_NO_GOAL_ACTION,
    ];

    /**
     * @param list<string> $sequence les identifiants d'action, vide si et seulement si `not_found`
     *
     * @throws \InvalidArgumentException une réponse incohérente (`#coherence`)
     */
    public function __construct(
        public SweepOutcome $outcome,
        public SweepGoal $goal,
        public array $sequence,
        public ?string $budgetSpent,
        public ?string $reason,
        public bool $uncertain,
    ) {
        $this->assertSequence();
        $this->assertReason();
        $this->assertUncertain();
    }

    /** @param list<string> $sequence non vide */
    public static function found(SweepGoal $goal, array $sequence, ?string $budgetSpent = null): self
    {
        return new self(SweepOutcome::Found, $goal, $sequence, $budgetSpent, null, false);
    }

    public static function notFound(
        SweepGoal $goal,
        string $reason,
        ?string $budgetSpent = null,
        bool $uncertain = false,
    ): self {
        return new self(SweepOutcome::NotFound, $goal, [], $budgetSpent, $reason, $uncertain);
    }

    public function isFound(): bool
    {
        return SweepOutcome::Found === $this->outcome;
    }

    /**
     * @return array{outcome: string, goal: string, sequence: list<string>, budget_spent: ?string, reason: ?string,
     *     uncertain: bool}
     */
    public function toArray(): array
    {
        return [
            'outcome' => $this->outcome->value,
            'goal' => $this->goal->value,
            'sequence' => $this->sequence,
            'budget_spent' => $this->budgetSpent,
            'reason' => $this->reason,
            'uncertain' => $this->uncertain,
        ];
    }

    private function assertSequence(): void
    {
        if ($this->isFound() && [] === $this->sequence) {
            throw new \InvalidArgumentException('A found sweep carries the sequence it found.');
        }
        if (!$this->isFound() && [] !== $this->sequence) {
            throw new \InvalidArgumentException('A sweep that found nothing carries no sequence.');
        }
        foreach ($this->sequence as $actionId) {
            if ('' === trim($actionId)) {
                throw new \InvalidArgumentException('A sweep sequence never carries an empty action id.');
            }
        }
        if (null !== $this->budgetSpent && '' === trim($this->budgetSpent)) {
            throw new \InvalidArgumentException('A spent budget is named, or null.');
        }
    }

    private function assertReason(): void
    {
        if ($this->isFound()) {
            if (null !== $this->reason) {
                throw new \InvalidArgumentException('A found sweep carries no reason.');
            }

            return;
        }
        if (!in_array($this->reason, self::REASONS, true)) {
            throw new \InvalidArgumentException(
                sprintf('Unknown reason for a sweep that found nothing: %s.', $this->reason ?? 'none'),
            );
        }
        if (self::REASON_BUDGET_EXHAUSTED === $this->reason && null === $this->budgetSpent) {
            throw new \InvalidArgumentException('An exhausted budget names the dimension it ran out of.');
        }
        if (self::REASON_NOT_ACTIVE === $this->reason && null !== $this->budgetSpent) {
            throw new \InvalidArgumentException('A sweep that was not active spent no budget.');
        }
    }

    private function assertUncertain(): void
    {
        if (!$this->uncertain) {
            return;
        }
        if ($this->isFound()) {
            throw new \InvalidArgumentException('An uncertain sweep is never found.');
        }
        if (SweepGoal::OpponentPoint !== $this->goal) {
            throw new \InvalidArgumentException('Only the opponent point sweep is uncertain: our own hand is known.');
        }
        if (self::REASON_NOT_ACTIVE === $this->reason) {
            throw new \InvalidArgumentException('A sweep that was not active cannot be uncertain.');
        }
    }
}
