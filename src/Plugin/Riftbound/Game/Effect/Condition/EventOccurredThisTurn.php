<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;

/**
 * **« *If an enemy unit has died this turn* »** (`Spoils of War`, task-151, ⚖️ n°3) — l'EXISTENCE, au
 * registre du tour (383.1.b, schéma 1.35), d'un fait dont l'OBJET satisfait un filtre.
 *
 * ```
 * 383.1.b. … Game Effects may reference events that have occurred earlier in the turn.
 * 428.1.b. [Killing] is an event that can be referenced by other Game Effects.
 * ```
 *
 * <a id="le-lecteur-de-la-144-generalise"></a>
 * ## Le lecteur de la 144, avec un filtre sur l'objet
 *
 * {@see CardDiscardedThisTurn} demande « *ce siège a-t-il fait ce fait* » ; celui-ci demande « *un
 * fait de ce genre est-il arrivé à un objet qui satisfait ce filtre* ». L'objet est l'instance que
 * le fait nomme (`sourceInstanceId`, 1.52), **retrouvée où qu'elle soit** — Trash compris, le
 * *look-back* de la 808.1.d.3 —, et le filtre est **borné à ce qui survit** au changement de zone :
 * le contrôleur (189), les types et les tags imprimés. C'est la borne que la 150 pose pour `Wraith
 * of Echoes` (`RiftboundTriggerDetector` `#le-nieme-objet-filtre`), et le compilateur refuse tout
 * autre critère par son nom (`EventOccurredConditionShape`).
 *
 * **« *enemy* » se lit relativement au siège qui pose la question** (740.1.a) : le contrôleur de
 * l'objet retrouvé, comparé à `$seatIndex`. **Un objet qu'on ne retrouve plus ne compte pas** — un
 * token a cessé d'exister (186.1) —, l'écart que la 150 nomme déjà pour le sujet filtré : la même
 * question, la même réponse.
 *
 * **Elle ne lit aucune Might**, donc la borne de la 476 ne la concerne pas.
 */
final readonly class EventOccurredThisTurn implements BoardPredicate
{
    public function __construct(
        private GameEvent $event,
        private TargetRequirement $filter,
        private PrintedCharacteristics $printed,
    ) {
    }

    public function rule(): string
    {
        return '383.1.b';
    }

    public function label(): string
    {
        return 'event_occurred:' . $this->event->value;
    }

    public function isSatisfiedBy(
        Boardgame $game,
        int $seatIndex,
        ?string $subject,
        EventFacts $facts = new EventFacts(),
    ): bool {
        foreach ($game->turnLedger()->entries() as $entry) {
            if ($entry->event !== $this->event || $entry->sourceInstanceId === null) {
                continue;
            }

            if ($this->admits($game, $seatIndex, $entry->sourceInstanceId)) {
                return true;
            }
        }

        return false;
    }

    private function admits(Boardgame $game, int $seatIndex, string $instanceId): bool
    {
        $instance = $game->findCard($instanceId);

        if ($instance === null) {
            return false;
        }

        $admitsController = match ($this->filter->controller) {
            TargetController::Friendly => $instance->controllerIndex() === $seatIndex,
            TargetController::Enemy => $instance->controllerIndex() !== $seatIndex,
            null => true,
        };

        if (!$admitsController || !$this->filter->admitsTags($this->printed->tagsOf($instance))) {
            return false;
        }

        foreach ($this->printed->cardTypesOf($instance) as $type) {
            if ($this->filter->admitsType($type)) {
                return true;
            }
        }

        return false;
    }
}
