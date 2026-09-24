<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\EffectStep;
use App\Plugin\Riftbound\Game\Play\EachSeatDesignation;
use App\Plugin\Riftbound\Game\Play\SuspendedResolution;

/**
 * **411.1 / 355.10.e — ce que le siège attendu peut désigner** sous « *Each player kills one of
 * their units* » (task-154), le cinquième énumérateur du genre `choice`.
 *
 * <a id="un-seul-lecteur"></a>
 * La population est celle de {@see EachSeatDesignation::candidates()}, le lecteur que la boucle de
 * résolution et la garde de la réponse consultent aussi (`#jamais-deux-listes`) ; cette classe ne
 * fait que la DÉCRIRE dans la forme de l'offre (`choice:{rang}:{instance}`).
 *
 * <a id="publique"></a>
 * **Le Board est de l'Information Publique** (107.1.d) : le `detail` voyage aux deux sièges, à
 * l'inverse d'une défausse (108.7).
 */
final readonly class RiftboundEachSeatChoice
{
    public function __construct(
        private EachSeatDesignation $designation,
        private RiftboundHandView $cards,
        private RiftboundChoiceActions $actions,
    ) {
    }

    /**
     * @return array{suspended: SuspendedResolution, actions: list<array{id: string, type: string, rule: string, stepIndex: int, instanceId: string, cardId: string, name: string}>}|null
     */
    public function outstanding(Boardgame $board, ?CompiledEffect $effect): ?array
    {
        $suspended = $board->suspendedResolution();

        if ($suspended === null || $suspended->isAnswered() || !$suspended->stage->asksEachSeatToChoose()) {
            return null;
        }

        $requirement = $this->stepOf($effect, $suspended)?->eachSeatDesignates;

        if ($requirement === null) {
            return null;
        }

        return [
            'suspended' => $suspended,
            'actions' => $this->actions->forHand(
                $suspended->stepIndex,
                $this->cards->describe($this->designation->candidates($board, $suspended->seatIndex, $requirement)),
            ),
        ];
    }

    /** Le pas qui attend, ou `null` quand l'effet recompilé n'en porte plus (le corpus a bougé). */
    public function stepOf(?CompiledEffect $effect, SuspendedResolution $suspended): ?EffectStep
    {
        return $effect?->steps[$suspended->stepIndex] ?? null;
    }
}
