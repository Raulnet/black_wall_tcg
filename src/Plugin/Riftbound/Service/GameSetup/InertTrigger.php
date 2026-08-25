<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Trigger\EventProducer;
use App\Plugin\Riftbound\Game\Trigger\UnemittedEvent;

/**
 * **Une capacité déclenchée qui ne peut pas partir dans ce moteur** — le contraire exact d'un
 * `TriggerListener`, et la contrepartie visible de la décision du 2026-08-16.
 *
 * <a id="pourquoi-visible"></a>
 * ## Pourquoi elle est rendue plutôt que tue
 *
 * Une capacité inerte ne bloque plus la carte (`EventProducer` `#grain`), et une carte qui redevient
 * jouable **sans que rien ne le compte** serait exactement la disparition silencieuse que ce dépôt
 * refuse partout ailleurs : `report-gaps` tarife ce que la grammaire jette, `riftbound:kpi:coverage`
 * nomme les mécaniques écartées, et le motif `unemitted_event` existait pour ne pas taire une
 * capacité qui ne partirait jamais.
 *
 * L'inertie **change donc de colonne, elle ne s'efface pas** : `riftbound:effects:coverage` compte
 * ces capacités à part, avec leur événement et leur verdict, et le nombre doit être relu à chaque
 * chantier d'émetteurs — un `NoProducer` d'aujourd'hui est un refus de demain (`UnemittedEvent`
 * `#date`).
 *
 * <a id="deux-verdicts"></a>
 * ## UN SEUL verdict depuis le 2026-08-25, et le second est parti avec ce qu'il payait
 *
 * `EventProducer::NoProducer` — l'inertie est **gratuite** : rien ne produit le fait, donc il n'y a
 * rien à retenir. C'est la seule valeur que `$producer` puisse porter aujourd'hui.
 *
 * `EventProducer::EngineFact` n'arrive jamais ici : il fait refuser la carte, donc il n'y a pas de
 * capacité inerte à décrire.
 *
 * **Le second verdict disait ceci, et il est gardé plutôt qu'effacé** (task-37) :
 *
 * > `EventProducer::OwnStandardMove` — l'inertie est **payée par une retenue** : la carte est
 * > jouable *parce que* le moteur refusera son Standard Move
 * > (`RefusalCode::ListenerEventUnemitted`). Sans cette retenue, l'inertie serait un mensonge.
 *
 * Il n'avait qu'un porteur, `move_completed`, et cet événement a gagné son émetteur
 * (`GameEvent::MoveCompleted` `#le-cas-2`) : il n'y a donc plus d'inertie à payer, et
 * `withholdsStandardMove()` est partie avec le `case`. **Le champ `$producer` reste**, parce que
 * l'inertie a toujours un verdict à nommer et que `riftbound:effects:coverage` la groupe par lui —
 * un verdict unique ne se déduit pas, il se lit.
 */
final readonly class InertTrigger
{
    /**
     * @param int             $abilityIndex le rang de la capacité dans `abilities[]` de l'artefact,
     *                                      la même coordonnée que `TriggerListener::$abilityIndex`
     * @param UnemittedEvent  $event        l'événement qui n'arrive pas — celui que le rapport groupe
     * @param EventProducer   $producer     le verdict de la table, jamais `EngineFact` (`#deux-verdicts`)
     */
    public function __construct(
        public int $abilityIndex,
        public UnemittedEvent $event,
        public EventProducer $producer,
    ) {
    }
}
