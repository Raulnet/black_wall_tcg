<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Index;

use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Reservation;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayReference;

/**
 * **Un usage d'une carte** (guideline §5.3) — `$defs.Usage` de `DeckIndex.schema.json` (task E2/1.13) : la référence
 * épinglée au Play ({@see PlayReference}, task 1.12), l'étape qu'il sert, ses préconditions résolues et validées
 * contre les cases d'information, et sa réservation ({@see Reservation}, task 1.7).
 *
 * Il NOMME ce que la compilation a retenu ; l'évaluer contre ce qu'un siège voit est E3.
 */
final readonly class CardUsage
{
    public string $step;

    /**
     * @param list<ResolvedPrecondition> $preconditions vide : l'étape n'en a aucune
     */
    public function __construct(
        public PlayReference $play,
        string $step,
        public array $preconditions,
        public Reservation $reservation,
    ) {
        $this->step = DeckIndexGuard::slug($step, 'step id');
    }

    /** Vrai ssi cet usage sert l'étape `$stepId` du Play `$playId`. */
    public function serves(string $playId, string $stepId): bool
    {
        return $this->play->id === $playId && $this->step === $stepId;
    }
}
